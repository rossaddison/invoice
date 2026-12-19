<?php

declare(strict_types=1);

namespace Tests\Testo\Support;

use Spiral\Core\Container;
use Spiral\Core\FactoryInterface;

/**
 * Lets the ORM build the application's repositories (which take extra
 * constructor arguments) through the same autowiring as everything else.
 */
final readonly class ChainCoreFactory implements FactoryInterface
{
    public function __construct(private ChainWorld $world)
    {
    }

    #[\Override]
    public function make(string $alias, array $parameters = []): object
    {
        if (class_exists($alias) || interface_exists($alias)) {
            return $this->resolve($alias, $parameters);
        }
        throw new \LogicException("Unknown class $alias.");
    }

    /**
     * @param class-string $alias
     */
    private function resolve(string $alias, array $parameters): object
    {
        if ($this->world->isRepository($alias)) {
            return $this->world->get($alias);
        }
        return self::object((new Container())->make($alias, $parameters));
    }

    /**
     * Spiral's make() is untyped; whatever it builds must be an object.
     */
    private static function object(mixed $built): object
    {
        if (!is_object($built)) {
            throw new \LogicException('The container built no object.');
        }
        return $built;
    }
}
