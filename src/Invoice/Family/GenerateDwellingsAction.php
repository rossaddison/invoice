<?php

declare(strict_types=1);

namespace App\Invoice\Family;

use App\Invoice\Dwelling\DwellingGenerationRun;
use App\Invoice\Dwelling\DwellingGenerator;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The Dwelling Generator, pressed on the family list: one Dwelling for each house number of the comma list of every ticked
 * family, then on to the page where each dwelling is linked to a client. A house number that already has a dwelling is not
 * made again but is still offered for linking. Only while Home Care is switched on (the HomeCare tab, auto invoice).
 *
 * Its own class rather than a FamilyController action, which is large enough already and could not be tested apart.
 */
final readonly class GenerateDwellingsAction
{
    public function __construct(
        private SettingRepository $settings,
        private TranslatorInterface $translator,
        private Flash $flash,
        private WebControllerService $webService,
        private FamilyRepository $families,
        private DwellingGenerator $generator,
    ) {
    }

    public function generate(Request $request): Response
    {
        $ticked = $this->tickedFamilyIds($request);
        $refusal = $this->refusal($ticked);
        if (null !== $refusal) {
            $this->flash->add('warning', $this->translator->translate($refusal), true);
            return $this->webService->getRedirectResponse('family/index');
        }
        $run = $this->generateFor($ticked);
        $this->report($run);

        return [] === $run->dwellingIds
            ? $this->webService->getRedirectResponse('family/index')
            : $this->webService->getRedirectResponse(
                'dwelling/linkClients',
                [],
                ['dwelling_ids' => implode(',', array_unique($run->dwellingIds))],
            );
    }

    /**
     * The ids of the ticked families (the checkboxes post family_ids[]); anything that is not a number is dropped.
     *
     * @return list<int>
     */
    private function tickedFamilyIds(Request $request): array
    {
        $body = $request->getParsedBody();
        if (!is_array($body) || !isset($body['family_ids'])) {
            return [];
        }
        $ids = [];
        /** @var mixed $value */
        foreach ((array) $body['family_ids'] as $value) {
            $ids[] = is_scalar($value) ? (int) $value : 0;
        }

        return $ids;
    }

    /**
     * The message key that says why nothing is generated, or null when it can go ahead.
     *
     * @param list<int> $ticked
     */
    private function refusal(array $ticked): ?string
    {
        if ($this->settings->getSetting('homecare_auto_invoice_enabled') !== '1') {
            return 'dwellings.generate.homecare.off';
        }

        return [] === $ticked ? 'dwellings.generate.no.family.ticked' : null;
    }

    /**
     * @param list<int> $familyIds
     */
    private function generateFor(array $familyIds): DwellingGenerationRun
    {
        $created = 0;
        $existing = 0;
        $dwellingIds = [];
        $invalid = [];
        foreach ($familyIds as $familyId) {
            $family = $this->families->repoFamilyquery($familyId);
            if (null === $family) {
                continue;
            }
            $commalist = trim($family->getFamilyCommalist() ?? '');
            if ('' === $commalist) {
                $this->flash->add(
                    'warning',
                    sprintf($this->translator->translate('dwellings.generate.family.no.commalist'), $family->getFamilyName() ?? ''),
                    true,
                );
                continue;
            }
            $result = $this->generator->generate($family->reqId(), $commalist, $family->getPostcode());
            $created += count($result->createdIds);
            $existing += count($result->existingIds);
            $dwellingIds = [...$dwellingIds, ...$result->allIds()];
            $invalid = [...$invalid, ...$result->invalid];
        }

        return new DwellingGenerationRun($created, $existing, $dwellingIds, $invalid);
    }

    private function report(DwellingGenerationRun $run): void
    {
        $this->flash->add(
            'success',
            sprintf($this->translator->translate('dwellings.generated.summary'), $run->created, $run->existing),
            true,
        );
        if ([] !== $run->invalid) {
            $this->flash->add(
                'warning',
                sprintf($this->translator->translate('dwellings.generated.invalid'), implode(', ', $run->invalid)),
                true,
            );
        }
    }
}
