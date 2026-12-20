<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Chain;

use App\Invoice\ClientPeppol\ClientPeppolRepository;
use App\Invoice\Inv\InvController;
use ReflectionClass;
use ReflectionMethod;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\ChainPeppolClient;
use Tests\Testo\Support\ChainRun;
use Tests\Testo\Support\ChainSeeds;

/**
 * The chain's client is Peppol active.
 *
 * Peppol readiness is a fully set up ClientPeppol record, as the
 * application itself decides it (Inv\Trait\Peppol::peppolClientFullySetup).
 * A chain that passes can therefore be handed straight to a Peppol test: the
 * client already has its Peppol endpoint and identification ids. Virtual
 * identifiers only.
 */
#[Test]
final class ClientIsPeppolActiveTest
{
    private const array SEEDS = [1, 2, 3];

    public function theChainClientHasOneFullySetUpClientPeppol(): void
    {
        $found = [];
        $method = new ReflectionMethod(
            InvController::class,
            'peppolClientFullySetup',
        );
        $controller = (new ReflectionClass(InvController::class))
            ->newInstanceWithoutConstructor();
        foreach (ChainSeeds::from(self::SEEDS) as $seed) {
            $run = (new ChainRun($seed))->stageQuote()->stageSalesOrder()
                ->stageInvoice()->stageCreditNote();
            $repository = $run->world()->get(ClientPeppolRepository::class);
            if ($repository->repoClientCount($run->clientId()) !== 1) {
                $found[] = sprintf('seed %d: not one ClientPeppol', $seed);
                continue;
            }
            // A missing field makes the application build a flash message,
            // which this bare controller cannot; that counts as not set up.
            try {
                $setUp = $method->invoke(
                    $controller,
                    $run->clientId(),
                    $repository,
                ) === true;
            } catch (\Throwable) {
                $setUp = false;
            }
            if (!$setUp) {
                $found[] = sprintf('seed %d: not fully set up', $seed);
            }
        }
        Assert::same([], $found);
    }

    public function theEndpointIsTheVirtualOneForTheRunsClient(): void
    {
        $run = (new ChainRun(1))->stageQuote();
        $loaded = $run->world()->get(ClientPeppolRepository::class)
            ->repoClientPeppolLoadedquery($run->clientId());

        Assert::notNull($loaded);
        Assert::same(ChainPeppolClient::ENDPOINT_ID, $loaded->getEndpointid());
        Assert::same(
            ChainPeppolClient::ENDPOINT_SCHEME,
            $loaded->getEndpointidSchemeid(),
        );
    }
}
