<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use Cycle\Annotated;
use Cycle\Annotated\Locator\TokenizerEmbeddingLocator;
use Cycle\Annotated\Locator\TokenizerEntityLocator;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseManager;
use Cycle\ORM\Collection\DoctrineCollectionFactory;
use Cycle\ORM\EntityManager;
use Cycle\ORM\Factory;
use Cycle\ORM\ORM;
use Cycle\ORM\Schema;
use Cycle\ORM\SchemaInterface;
use Cycle\ORM\Select;
use Cycle\Schema\Compiler;
use Cycle\Schema\Generator;
use Cycle\Schema\Registry;
use Mockery as m;
use ReflectionClass;
use ReflectionNamedType;
use Spiral\Tokenizer\ClassLocator;
use Symfony\Component\Finder\Finder;
use Yiisoft\Data\Cycle\Writer\EntityWriter;
use Yiisoft\Translator\Translator;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The real invoice schema on a throw-away in-memory SQLite database.
 *
 * The schema is compiled from the attributes of every entity under
 * src/Infrastructure/Persistence, exactly as the application does for
 * MySQL, so a column or relation that works here works in production.
 * Repositories and services are built with their real constructors by
 * type-based autowiring; only the translator is a stub.
 */
final class ChainWorld
{
    public readonly ORM $orm;

    public readonly DatabaseManager $dbal;

    /** @var array<class-string, object> */
    private array $instances = [];

    /** @var array<class-string, string> repository class => role */
    private array $roleOfRepository = [];

    private static ?self $shared = null;

    /** One schema per process: compiling it takes seconds. */
    public static function shared(): self
    {
        return self::$shared ??= new self();
    }

    public function __construct()
    {
        $this->dbal = new DatabaseManager(new DatabaseConfig([
            'default' => 'default',
            'databases' => [
                'default' => ['connection' => 'sqlite'],
                'gateway_status' => ['connection' => 'sqlite'],
                'frontaccounting' => ['connection' => 'sqlite'],
            ],
            'connections' => [
                'sqlite' => new SQLiteDriverConfig(
                    connection: new MemoryConnectionConfig(),
                    queryCache: true,
                ),
            ],
        ]));
        $this->orm = new ORM(
            new Factory(
                $this->dbal,
                null,
                new ChainCoreFactory($this),
                new DoctrineCollectionFactory(),
            ),
            new Schema($this->compileSchema()),
        );
        foreach ($this->orm->getSchema()->getRoles() as $role) {
            $repository = $this->orm->getSchema()
                ->define($role, SchemaInterface::REPOSITORY);
            if (is_string($repository)) {
                $this->roleOfRepository[$repository] = $role;
            }
        }
        $this->instances[ORM::class] = $this->orm;
        $this->instances[self::class] = $this;
    }

    public function isRepository(string $class): bool
    {
        return isset($this->roleOfRepository[$class]);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function get(string $class): object
    {
        if (!isset($this->instances[$class])) {
            $this->instances[$class] = $this->build($class);
        }
        /** @var T */
        return $this->instances[$class];
    }

    public function save(object ...$entities): void
    {
        $manager = new EntityManager($this->orm);
        foreach ($entities as $entity) {
            $manager->persist($entity);
        }
        $manager->run();
    }

    /** Like a fresh HTTP request: nothing is carried over in memory. */
    public function reset(): void
    {
        $this->orm->getHeap()->clean();
    }

    /**
     * @template T of object
     * @param class-string<T> $entity
     * @return T
     */
    public function load(string $entity, int $id): object
    {
        $found = $this->select($entity)->wherePK($id)->fetchOne();
        if (!is_object($found)) {
            throw new \LogicException("No $entity with id $id.");
        }
        /** @var T */
        return $found;
    }

    /**
     * @param class-string $entity
     * @return Select<object>
     */
    public function select(string $entity): Select
    {
        return new Select($this->orm, $entity);
    }

    /**
     * @param class-string $entity
     */
    public function count(string $entity, array $where = []): int
    {
        return $this->select($entity)->where($where)->count();
    }

    private function build(string $class): object
    {
        $constructor = (new ReflectionClass($class))->getConstructor();
        if ($constructor === null) {
            return new $class();
        }
        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();
            $name = $type instanceof ReflectionNamedType
                ? $type->getName() : '';
            $arguments[] = match (true) {
                $name === Select::class => new Select(
                    $this->orm,
                    $this->roleOfRepository[$class]
                        ?? throw new \LogicException(
                            "No entity declares $class as its repository."
                        ),
                ),
                $name === EntityWriter::class => new EntityWriter(
                    $this->entityManager(),
                ),
                $name === TranslatorInterface::class,
                $name === Translator::class => $this->translator($name),
                $name !== '' && !$type->isBuiltin() => $this->get($name),
                $parameter->isDefaultValueAvailable()
                    => $parameter->getDefaultValue(),
                default => throw new \LogicException(
                    "Cannot autowire \${$parameter->getName()} of $class."
                ),
            };
        }
        return new $class(...$arguments);
    }

    private function entityManager(): EntityManager
    {
        $manager = $this->instances[EntityManager::class] ?? null;
        if (!$manager instanceof EntityManager) {
            $manager = new EntityManager($this->orm);
            $this->instances[EntityManager::class] = $manager;
        }
        return $manager;
    }

    private function translator(string $class): object
    {
        if (!isset($this->instances['translator:' . $class])) {
            $translator = m::mock($class);
            $translator->shouldReceive('translate')
                ->andReturnUsing(static fn (string $id): string => $id);
            $this->instances['translator:' . $class] = $translator;
        }
        return $this->instances['translator:' . $class];
    }

    private function compileSchema(): array
    {
        $locator = new ClassLocator(
            (new Finder())->files()->name('*.php')->in(
                dirname(__DIR__, 3) . '/src/Infrastructure/Persistence'
            ),
        );
        $compiled = (new Compiler())->compile(new Registry($this->dbal), [
            new Generator\ResetTables(),
            new Annotated\Embeddings(new TokenizerEmbeddingLocator($locator)),
            new Annotated\Entities(
                new TokenizerEntityLocator($locator),
                null,
                Annotated\Entities::TABLE_NAMING_SINGULAR,
            ),
            new Annotated\TableInheritance(),
            new Annotated\MergeColumns(),
            new Generator\GenerateRelations(),
            new Generator\GenerateModifiers(),
            new Generator\ValidateEntities(),
            new Generator\RenderTables(),
            new Generator\RenderRelations(),
            new Generator\RenderModifiers(),
            new Annotated\MergeIndexes(),
            new Generator\SyncTables(),
            new Generator\GenerateTypecast(),
        ]);
        return $compiled;
    }
}
