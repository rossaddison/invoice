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

    /** @var array<string, object> */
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
        $schema = $this->orm->getSchema();
        foreach (array_filter($schema->getRoles(), 'is_string') as $role) {
            $repository = (string) $schema
                ->define($role, SchemaInterface::REPOSITORY);
            if (class_exists($repository)) {
                $this->roleOfRepository[$repository] = $role;
            }
        }
        $this->instances[ORM::class] = $this->orm;
        $this->instances[DatabaseManager::class] = $this->dbal;
        $this->instances[self::class] = $this;
    }

    /**
     * @param non-empty-string $sql
     * @return list<array<array-key, mixed>>
     */
    public function rows(string $sql): array
    {
        return array_values(array_filter(
            $this->dbal->database()->query($sql)->fetchAll(),
            'is_array',
        ));
    }

    /**
     * Run a statement that changes rows, to set a scene a test needs.
     *
     * @param non-empty-string $sql
     */
    public function execute(string $sql): void
    {
        $this->dbal->database()->execute($sql);
    }

    /**
     * @param non-empty-string $sql
     * @return array<array-key, mixed>
     */
    public function row(string $sql): array
    {
        return $this->rows($sql)[0] ?? [];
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

    /**
     * Store one application setting (null removes it), and build every
     * service afresh so none keeps the old value: the settings repository
     * reads its rows once.
     */
    public function useSetting(string $key, ?string $value): void
    {
        $table = (string) $this->orm->getSchema()
            ->define('setting', SchemaInterface::TABLE);
        $db = $this->dbal->database();
        $db->execute(
            "DELETE FROM $table WHERE setting_key = '" . $key . "'",
        );
        if ($value !== null) {
            $db->execute(
                "INSERT INTO $table (setting_key, setting_value) VALUES ('"
                . $key . "', '" . $value . "')",
            );
        }
        $this->instances = array_intersect_key(
            $this->instances,
            [ORM::class => 1, DatabaseManager::class => 1, self::class => 1],
        );
        $this->reset();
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

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function build(string $class): object
    {
        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return $reflection->newInstance();
        }
        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();
            $named = $type instanceof ReflectionNamedType ? $type : null;
            $name = $named?->getName() ?? '';
            if (
                $parameter->isDefaultValueAvailable()
                && ($named === null || $named->isBuiltin())
            ) {
                continue;
            }
            $arguments[$parameter->getName()] = match (true) {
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
                $named !== null
                    && (class_exists($name) || interface_exists($name))
                    => $this->get($name),
                default => throw new \LogicException(
                    "Cannot autowire \${$parameter->getName()} of $class."
                ),
            };
        }
        return $reflection->newInstanceArgs($arguments);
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
