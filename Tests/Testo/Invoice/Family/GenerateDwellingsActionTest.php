<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Dwelling\DwellingGenerator;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Family\GenerateDwellingsAction;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The Dwelling Generator button on the family list: refused while Home Care is off or nothing is ticked, otherwise one
 * dwelling per house number of each ticked street, then on to the page that links them. Virtual data only.
 */
#[Test]
final class GenerateDwellingsActionTest
{
    /** @var list<array{string, string}> */
    private array $flashed = [];

    /**
     * @param array<int, string> $streets family id => comma list ('' for none); an id not listed is not found
     */
    private function action(bool $homeCare, array $streets): GenerateDwellingsAction
    {
        $this->flashed = [];
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')->with('homecare_auto_invoice_enabled')->andReturn($homeCare ? '1' : '0');
        $translator = TypedMock::of(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $key): string => $key);
        $flash = TypedMock::of(Flash::class);
        $flash->shouldReceive('add')->andReturnUsing(function (string $type, string $message): Flash {
            $this->flashed[] = [$type, $message];

            return new Flash(new \Yiisoft\Session\Session());
        });
        $web = TypedMock::of(WebControllerService::class);
        $web->shouldReceive('getRedirectResponse')->andReturnUsing(
            static fn (string $url, array $arguments = [], array $query = []): ResponseInterface => new HttpFactory()
                ->createResponse(302)
                ->withHeader('Location', $url . ([] === $query ? '' : '?' . http_build_query($query))),
        );
        $families = TypedMock::of(FamilyRepository::class);
        $families->shouldReceive('repoFamilyquery')->andReturnUsing(
            static function (int $id) use ($streets): ?Family {
                if (!isset($streets[$id])) {
                    return null;
                }
                $family = new Family();
                $family->setId($id);
                $family->setFamilyName('Virtual Street ' . $id);
                $family->setFamilyCommalist($streets[$id]);

                return $family;
            },
        );
        $repository = TypedMock::of(DwellingRepository::class);
        $repository->shouldReceive('repoDwellingByFamilyIdAndHouseNumberQuery')->andReturn(null);
        $repository->shouldReceive('repoDwellingByFamilyIdAndNameQuery')->andReturn(null);
        $next = 100;
        $repository->shouldReceive('save')->andReturnUsing(static function (Dwelling $dwelling) use (&$next): void {
            $dwelling->setId(++$next);
        });
        $generator = new DwellingGenerator(
            $repository,
            new DwellingService($repository, TypedMock::of(ClientDwellingRepository::class)),
        );

        return new GenerateDwellingsAction($settings, $translator, $flash, $web, $families, $generator);
    }

    /**
     * @param mixed $body
     */
    private function request(mixed $body): ServerRequestInterface
    {
        $request = TypedMock::of(ServerRequestInterface::class);
        $request->shouldReceive('getParsedBody')->andReturn($body);

        return $request;
    }

    public function whileHomeCareIsOffNothingIsGenerated(): void
    {
        $response = $this->action(false, [1 => '1, 2'])->generate($this->request(['family_ids' => ['1']]));

        Assert::same($response->getHeaderLine('Location'), 'family/index');
        Assert::same($this->flashed, [['warning', 'dwellings.generate.homecare.off']]);
    }

    public function nothingTickedSaysSoAndGoesBackToTheList(): void
    {
        foreach ([[], ['family_ids' => []], null] as $body) {
            $response = $this->action(true, [1 => '1, 2'])->generate($this->request($body));

            Assert::same($response->getHeaderLine('Location'), 'family/index');
            Assert::same($this->flashed, [['warning', 'dwellings.generate.no.family.ticked']]);
        }
    }

    public function eachTickedStreetGetsItsDwellingsAndTheLinkPageGetsTheirIds(): void
    {
        $response = $this->action(true, [1 => '1, 2', 2 => '5'])->generate($this->request(['family_ids' => ['1', '2']]));

        Assert::same($response->getHeaderLine('Location'), 'dwelling/linkClients?dwelling_ids=101%2C102%2C103');
        Assert::same($this->flashed, [['success', 'dwellings.generated.summary']]);
    }

    public function aStreetWithoutAListIsWarnedAboutAndOneThatIsGoneIsSkipped(): void
    {
        $response = $this->action(true, [1 => '  ', 2 => '7'])->generate($this->request(['family_ids' => ['1', '9', '2']]));

        Assert::same($response->getHeaderLine('Location'), 'dwelling/linkClients?dwelling_ids=101');
        Assert::same($this->flashed[0], ['warning', 'dwellings.generate.family.no.commalist']);
    }

    public function entriesThatAreNeitherHouseNumbersNorNamesAreReportedAndNothingMadeGoesBackToTheList(): void
    {
        $response = $this->action(true, [1 => '-'])->generate($this->request(['family_ids' => ['1']]));

        Assert::same($response->getHeaderLine('Location'), 'family/index');
        Assert::same($this->flashed, [['success', 'dwellings.generated.summary'], ['warning', 'dwellings.generated.invalid']]);
    }
}
