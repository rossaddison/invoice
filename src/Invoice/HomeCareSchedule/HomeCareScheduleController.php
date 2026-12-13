<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareSchedule;

use App\Infrastructure\Persistence\CategorySecondary\CategorySecondary;
use App\Infrastructure\Persistence\Worker\Worker;
use App\Invoice\BaseController;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository as CPR;
use App\Invoice\CategorySecondary\CategorySecondaryRepository as CSR;
use App\Invoice\Setting\SettingRepository as sR;
use App\Invoice\Worker\WorkerRepository as WR;
use App\Service\WebControllerService;
use App\User\UserService;
use DateTimeImmutable;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Http\Method;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The run calendar page: paste the monthly schedule as it was sent round (WhatsApp text), check how
 * each run and worker name was read, then save it. Nothing is written until the second step.
 *
 * A posted value is a string, or an array when the form is tampered with
 * (worker[0][]=x), so the posted body is typed as such.
 *
 * @psalm-type Field = string|array<array-key, string>
 * @psalm-type Posted = array<string, Field|array<array-key, Field>>
 */
final class HomeCareScheduleController extends BaseController
{
    private const string ROUTE_INDEX = 'homecareschedule/index';

    private const string YEAR = 'year';

    private const string MONTH = 'month';

    /** The years the calendar shows; the one-day form accepts the same. */
    private const int FIRST_YEAR = 2000;

    private const int LAST_YEAR = 2100;

    private const int MAX_CREW = 3;

    private const string BAD_CHOICE = 'invalid';

    protected string $controllerName = 'invoice/homecareschedule';

    public function __construct(
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
        private readonly RunScheduleParser $parser,
        private readonly ScheduleImporter $importer,
        private readonly RunCalendarService $calendar,
        private readonly CSR $csR,
        private readonly CPR $cpR,
        private readonly WR $wR,
    ) {
        parent::__construct(
            $webService,
            $userService,
            $translator,
            $webViewRenderer,
            $session,
            $sR,
            $flash
        );
    }

    /**
     * The month's saved calendar, with the paste box.
     */
    public function index(Request $request): Response
    {
        $now = new DateTimeImmutable('now');
        $query = $request->getQueryParams();
        $year = (int) ($query[self::YEAR] ?? $now->format('Y'));
        $month = (int) ($query[self::MONTH] ?? $now->format('n'));
        $outOfRange = $year < self::FIRST_YEAR || $year > self::LAST_YEAR;
        if ($month < 1 || $month > 12 || $outOfRange) {
            $year = (int) $now->format('Y');
            $month = (int) $now->format('n');
        }
        $names = $this->workerNames();
        $days = [];
        foreach ($this->calendar->forMonth($year, $month) as $day) {
            $days[] = [
                'date' => $day->getRunDate(),
                'run' => $this->csR->repoCategorySecondaryQuery($day->getCategorySecondaryId()),
                'crew' => array_map(static fn (int $id): string => $names[$id] ?? '?', $day->getCrewWorkerIds()),
            ];
        }
        return $this->webViewRenderer->render('index', [
            self::YEAR => $year,
            self::MONTH => $month,
            'days' => $days,
            'alert' => $this->alert(),
        ]);
    }

    /**
     * Reads the pasted text and shows how each run and worker name was understood.
     */
    public function preview(Request $request): Response
    {
        $body = $this->body($request);
        $text = $this->field($body, 'schedule');
        $year = (int) $this->field($body, self::YEAR, date('Y'));
        $month = (int) $this->field($body, self::MONTH, date('n'));
        $schedule = $this->parser->parse($text, $year, $month);
        if ([] === $schedule->entries) {
            $this->flashMessage('danger', $this->translator->translate('homecare.schedule.nothing.read'));
            return $this->webService->getRedirectResponse(self::ROUTE_INDEX, [], [self::YEAR => (string) $year, self::MONTH => (string) $month]);
        }
        $runs = [];
        $startless = [];
        foreach ($this->csR->findAllPreloaded() as $run) {
            if (!$run instanceof CategorySecondary) {
                continue;
            }
            $runs[$run->reqId()] = $run->getName() ?? '';
            $startless[$run->reqId()] = in_array($run->getStartPostcode(), [null, ''], true);
        }
        $workers = $this->workerNames();
        $existing = [];
        foreach ($schedule->entries as $entry) {
            $existing[$entry->date] = null !== $this->calendar->forDate($entry->date);
        }
        return $this->webViewRenderer->render('preview', [
            'schedule' => $schedule,
            'text' => $text,
            'suggested' => $this->importer->suggest($schedule, $runs, $workers),
            'runs' => $runs,
            'workers' => $workers,
            'existing' => $existing,
            'startless' => $startless,
            'primaries' => $this->cpR->optionsDataCategoryPrimaries(),
            'alert' => $this->alert(),
        ]);
    }

    /**
     * Saves the schedule with the run and worker choices made in the preview.
     */
    public function save(Request $request): Response
    {
        $body = $this->body($request);
        $year = (int) $this->field($body, self::YEAR, date('Y'));
        $month = (int) $this->field($body, self::MONTH, date('n'));
        $schedule = $this->parser->parse($this->field($body, 'schedule'), $year, $month);
        $primaryId = (int) $this->field($body, 'new_run_category_primary_id', '0');

        $runIds = [];
        $choices = $this->choices($body, 'run');
        foreach ($schedule->runNames() as $i => $name) {
            $choice = $choices[$i] ?? '';
            if ('new' === $choice && $primaryId > 0) {
                $created = new CategorySecondary(null, $primaryId, $name);
                $this->csR->save($created);
                $runIds[$name] = $created->reqId();
            } elseif (ctype_digit($choice) && (int) $choice > 0) {
                $runIds[$name] = (int) $choice;
            }
        }
        $workerIds = [];
        $choices = $this->choices($body, 'worker');
        foreach ($schedule->crewNames() as $i => $name) {
            $choice = $choices[$i] ?? '';
            if ('new' === $choice) {
                $created = new Worker($name);
                $this->wR->save($created);
                $workerIds[$name] = $created->reqId();
            } elseif (ctype_digit($choice) && (int) $choice > 0) {
                $workerIds[$name] = (int) $choice;
            }
        }

        $result = $this->importer->save($schedule, $runIds, $workerIds);
        $this->flashMessage('success', sprintf(
            $this->translator->translate('homecare.schedule.saved'),
            $result->created,
            $result->changed
        ));
        if ([] !== $result->skippedDates) {
            $this->flashMessage('warning', $this->translator->translate('homecare.schedule.skipped') . ' ' . implode(', ', $result->skippedDates));
        }
        if ([] !== $result->droppedCrewNames) {
            $this->flashMessage('warning', $this->translator->translate('homecare.schedule.dropped') . ' ' . implode(', ', $result->droppedCrewNames));
        }
        return $this->webService->getRedirectResponse(self::ROUTE_INDEX, [], [self::YEAR => (string) $schedule->year, self::MONTH => (string) $schedule->month]);
    }

    /**
     * Adds or edits one day: pick the run area, then a sub-area inside it
     * (the sub-area list follows the area), the crew and any notes. Saving a
     * date that already has a run replaces it, as the paste does.
     */
    public function day(Request $request): Response
    {
        $posted = Method::POST === $request->getMethod();
        /** @var Posted $source */
        $source = $posted ? $this->body($request) : $request->getQueryParams();
        // a form that posts no date is refused, not taken to mean today
        $date = $this->field($source, 'date', $posted ? '' : date('Y-m-d'));
        // a NUL byte makes createFromFormat() throw instead of failing
        $when = str_contains($date, "\0")
            ? false
            : DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $validDate = false !== $when
            && $when->format('Y-m-d') === $date
            && (int) $when->format('Y') >= self::FIRST_YEAR
            && (int) $when->format('Y') <= self::LAST_YEAR;
        if (!$validDate && !$posted) {
            $date = date('Y-m-d');
            $validDate = true;
        }
        $workers = $this->workerNames();
        $existing = $validDate ? $this->calendar->forDate($date) : null;
        $runId = $existing?->getCategorySecondaryId() ?? 0;
        $areaId = $existing?->getCategoryPrimaryId() ?? 0;
        $crewIds = $existing?->getCrewWorkerIds() ?? [];
        $notes = $existing?->getNotes() ?? '';
        $error = null;
        if (!$posted && $runId > 0) {
            // the run's own area now: it may have moved since the day was saved
            $runNow = $this->csR->repoCategorySecondaryQuery($runId);
            $areaId = $runNow?->getCategoryPrimaryId() ?? $areaId;
        }
        // a saved crew member who is no longer active stays on the form, so an
        // edit that does not touch the crew does not drop them
        foreach ($crewIds as $savedId) {
            $gone = isset($workers[$savedId])
                ? null
                : $this->wR->repoWorkerquery($savedId);
            if (null !== $gone) {
                $workers[$savedId] = $gone->getFirstname() . ' '
                    . $this->translator->translate(
                        'homecare.schedule.day.worker.inactive'
                    );
            }
        }

        if ($posted) {
            $areaId = (int) $this->field($source, 'area', '0');
            $runId = (int) $this->field($source, 'run', '0');
            $notes = mb_substr(trim($this->field($source, 'notes')), 0, 255);
            $crewIds = [];
            $unknownWorker = false;
            foreach ($this->choices($source, 'worker') as $choice) {
                if ('' === $choice) {
                    continue;
                }
                $workerId = (int) $choice;
                if (isset($workers[$workerId])) {
                    $crewIds[] = $workerId;
                } else {
                    $unknownWorker = true;
                }
            }
            $crewIds = array_values(array_unique($crewIds));
            $run = $runId > 0
                ? $this->csR->repoCategorySecondaryQuery($runId)
                : null;
            if (!$validDate || false === $when || null === $run) {
                $error = 'homecare.schedule.day.invalid';
            } elseif ($areaId !== $run->getCategoryPrimaryId()) {
                $error = 'homecare.schedule.day.run.not.in.area';
            } elseif ($unknownWorker) {
                $error = 'homecare.schedule.day.crew.invalid';
            } elseif (count($crewIds) > self::MAX_CREW) {
                $error = 'homecare.schedule.day.crew.too.many';
            } else {
                $this->calendar->schedule(
                    $date,
                    $runId,
                    $crewIds,
                    '' === $notes ? null : $notes
                );
                $this->flashMessage(
                    'success',
                    $this->translator->translate('homecare.schedule.day.saved')
                );
                return $this->webService->getRedirectResponse(
                    self::ROUTE_INDEX,
                    [],
                    [
                        self::YEAR => $when->format('Y'),
                        self::MONTH => $when->format('n'),
                    ]
                );
            }
        }

        return $this->webViewRenderer->render('day', [
            'date' => $date,
            'areaId' => $areaId,
            'runId' => $runId,
            'crewIds' => $crewIds,
            'notes' => $notes,
            'areas' => $this->cpR->optionsDataCategoryPrimaries(),
            'runs' => $areaId > 0
                ? $this->csR->optionsDataCategorySecondariesWithCategoryPrimaryId(
                    $areaId
                )
                : [],
            'workers' => $workers,
            'replaces' => null !== $existing,
            'error' => null === $error ? null : $this->translator->translate($error),
            'maxCrew' => self::MAX_CREW,
            'minDate' => self::FIRST_YEAR . '-01-01',
            'maxDate' => self::LAST_YEAR . '-12-31',
            'alert' => $this->alert(),
        ]);
    }

    /**
     * Clears one day back to an open day.
     */
    public function clear(Request $request): Response
    {
        $date = $this->field($this->body($request), 'date');
        $when = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if (false === $when) {
            return $this->webService->getNotFoundResponse();
        }
        $this->calendar->clear($date);
        return $this->webService->getRedirectResponse(self::ROUTE_INDEX, [], [self::YEAR => $when->format('Y'), self::MONTH => $when->format('n')]);
    }

    /**
     * @return Posted
     */
    private function body(Request $request): array
    {
        /** @var Posted|null|object $body */
        $body = $request->getParsedBody();
        return is_array($body) ? $body : [];
    }

    /**
     * @param Posted $body
     */
    private function field(array $body, string $key, string $default = ''): string
    {
        $value = $body[$key] ?? $default;
        return is_string($value) ? $value : $default;
    }

    /**
     * The select values posted as "key[i]", by position.
     *
     * A choice that is not a plain string is kept as a marker no worker or run
     * can match, so the caller refuses it.
     *
     * @param Posted $body
     * @return array<int, string>
     */
    private function choices(array $body, string $key): array
    {
        $posted = $body[$key] ?? [];
        $out = [];
        if (is_array($posted)) {
            foreach ($posted as $i => $value) {
                $out[(int) $i] = is_string($value) ? $value : self::BAD_CHOICE;
            }
        }
        return $out;
    }

    /**
     * @return array<int, string> worker id => first name
     */
    private function workerNames(): array
    {
        $names = [];
        foreach ($this->wR->findAllActive() as $worker) {
            $names[$worker->reqId()] = $worker->getFirstname();
        }
        return $names;
    }
}
