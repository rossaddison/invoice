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
    public function make(string $alias, array $parameters = []): mixed
    {
        if ($this->world->isRepository($alias)) {
            return $this->world->get($alias);
        }
        return (new Container())->make($alias, $parameters);
    }
}
