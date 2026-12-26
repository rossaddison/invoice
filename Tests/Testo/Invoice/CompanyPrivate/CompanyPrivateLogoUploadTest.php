<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\CompanyPrivate;

use App\Auth\Permissions;
use App\Infrastructure\Persistence\CompanyPrivate\CompanyPrivate;
use App\Invoice\Company\CompanyRepository;
use App\Invoice\CompanyPrivate\CompanyPrivateController;
use App\Invoice\CompanyPrivate\CompanyPrivateForm;
use App\Invoice\CompanyPrivate\CompanyPrivateRepository;
use App\Invoice\CompanyPrivate\CompanyPrivateService;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use App\Widget\CompanyPrivateFormFields;
use GuzzleHttp\Psr7\UploadedFile;
use Mockery as m;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\Validator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * What a user sees when a company logo is uploaded or replaced: a refused
 * file says why and sends them back to the form, a good one lands in both
 * logo folders. Real folders in the temp directory, virtual content.
 */
#[Test]
final class CompanyPrivateLogoUploadTest
{
    private const string PNG_BASE64 =
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAA'
        . 'DUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private string $private = '';

    private string $public = '';

    /** @var list<string> */
    private array $uploads = [];

    /** @var array<int, array{string, string}> */
    private array $flashes = [];

    /** @var list<string> */
    private array $redirects = [];

    /** @var list<string> */
    private array $rendered = [];

    /** @var list<array<string, mixed>> */
    private array $renderedParameters = [];

    private int $alertsRendered = 0;

    /** @var list<array{CompanyPrivate, array<array-key, mixed>}> */
    private array $saved = [];

    /** @var list<CompanyPrivate> */
    private array $repositorySaves = [];

    /** @var list<array<array-key, mixed>> */
    private array $populated = [];

    private function folder(): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'logo_'
            . bin2hex(random_bytes(6));
        mkdir($path);
        return $path;
    }

    private function controller(string $privateFolder = ''): CompanyPrivateController
    {
        $this->private = '' === $privateFolder ? $this->folder() : $privateFolder;
        $this->public = $this->folder();
        $this->flashes = [];
        $this->redirects = [];
        $this->rendered = [];
        $this->renderedParameters = [];
        $this->alertsRendered = 0;
        $this->saved = [];
        $this->repositorySaves = [];
        $this->populated = [];

        /** @var UserService&m\MockInterface $userService */
        $userService = m::mock(UserService::class);
        $userService->shouldReceive('hasPermission')
            ->with(Permissions::EDIT_INV)->andReturn(true);
        $userService->shouldReceive('hasPermission')
            ->with(Permissions::VIEW_INV)->andReturn(true);

        /** @var SessionInterface&m\MockInterface $session */
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->with('tfa_verified')->andReturn(true);

        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(
            /** @param array<string, mixed> $parameters */
            static fn (string $id, array $parameters = []): string
                => [] === $parameters
                ? $id
                : $id . '|' . implode(',', array_map(
                    static fn (mixed $v): string => is_scalar($v) ? (string) $v : '',
                    $parameters,
                )),
        );

        $flashes = &$this->flashes;
        /** @var Flash&m\MockInterface $flash */
        $flash = m::mock(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $flash->shouldReceive('add')->andReturnUsing(
            static function (string $key, mixed $value) use (&$flashes): void {
                $flashes[] = [$key, is_string($value) ? $value : ''];
            },
        );

        /** @var Response&m\MockInterface $page */
        $page = m::mock(Response::class);
        $rendered = &$this->rendered;
        $renderedParameters = &$this->renderedParameters;
        $alertsRendered = &$this->alertsRendered;
        /** @var WebViewRenderer&m\MockInterface $views */
        $views = m::mock(WebViewRenderer::class);
        $views->shouldReceive('withControllerName')->andReturnSelf();
        $views->shouldReceive('withLayout')->andReturnSelf();
        $views->shouldReceive('renderPartialAsString')->andReturnUsing(
            static function () use (&$alertsRendered): string {
                $alertsRendered++;
                return 'ALERT';
            },
        );
        $views->shouldReceive('render')->andReturnUsing(
            /** @param array<string, mixed> $parameters */
            static function (
                string $view,
                array $parameters = [],
            ) use (&$rendered, &$renderedParameters, $page): Response {
                $rendered[] = $view;
                $renderedParameters[] = $parameters;
                return $page;
            },
        );

        /** @var Response&m\MockInterface $redirect */
        $redirect = m::mock(Response::class);
        $redirects = &$this->redirects;
        /** @var WebControllerService&m\MockInterface $webService */
        $webService = m::mock(WebControllerService::class);
        $webService->shouldReceive('getRedirectResponse')->andReturnUsing(
            static function (string $route) use (&$redirects, $redirect): Response {
                $redirects[] = $route;
                return $redirect;
            },
        );

        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);
        $sR->shouldReceive('getCompanyPrivateLogosFolderAliases')->andReturn(
            new Aliases([
                '@company_private_logos' => $this->private,
                '@public_logo' => $this->public,
            ]),
        );

        /** @var CompanyPrivateService&m\MockInterface $service */
        $service = m::mock(CompanyPrivateService::class);
        $saved = &$this->saved;
        $service->shouldReceive('saveCompanyPrivate')->andReturnUsing(
            /** @param array<array-key, mixed> $body */
            static function (
                CompanyPrivate $model,
                array $body,
            ) use (&$saved): void {
                $saved[] = [$model, $body];
            },
        );

        /** @var CompanyPrivateFormFields&m\MockInterface $fields */
        $fields = m::mock(CompanyPrivateFormFields::class);

        return new CompanyPrivateController(
            $service,
            $fields,
            new Validator(),
            $session,
            $sR,
            $translator,
            $userService,
            $views,
            $webService,
            $flash,
        );
    }

    private function hydrator(bool $valid): FormHydrator
    {
        /** @var FormHydrator&m\MockInterface $hydrator */
        $hydrator = m::mock(FormHydrator::class);
        $populated = &$this->populated;
        $hydrator->shouldReceive('populate')->andReturnUsing(
            static function (
                CompanyPrivateForm $form,
                mixed $data,
            ) use (&$populated): bool {
                $populated[] = is_array($data) ? $data : [];
                return true;
            },
        );
        $hydrator->shouldReceive('populateAndValidate')->andReturnUsing(
            static function (CompanyPrivateForm $form) use ($valid): bool {
                $result = new Result();
                if (!$valid) {
                    $result->addError('Invalid.', [], ['vat_id']);
                }
                $form->processValidationResult($result);
                return $valid;
            },
        );

        return $hydrator;
    }

    private function companies(): CompanyRepository
    {
        /** @var EntityReader&m\MockInterface $reader */
        $reader = m::mock(EntityReader::class);
        /** @var CompanyRepository&m\MockInterface $companies */
        $companies = m::mock(CompanyRepository::class);
        $companies->shouldReceive('findAllPreloaded')->andReturn($reader);

        return $companies;
    }

    private function companyPrivate(): CompanyPrivate
    {
        $model = new CompanyPrivate(company_id: 1, logo_filename: 'old.png');
        $model->setId(5);

        return $model;
    }

    private function repository(?CompanyPrivate $model): CompanyPrivateRepository
    {
        /** @var CompanyPrivateRepository&m\MockInterface $repository */
        $repository = m::mock(CompanyPrivateRepository::class);
        $repository->shouldReceive('repoCompanyPrivatequery')
            ->andReturn($model);
        $saves = &$this->repositorySaves;
        $repository->shouldReceive('save')->andReturnUsing(
            static function (CompanyPrivate $saved) use (&$saves): void {
                $saves[] = $saved;
            },
        );

        return $repository;
    }

    private function route(): CurrentRoute
    {
        /** @var CurrentRoute&m\MockInterface $route */
        $route = m::mock(CurrentRoute::class);
        $route->shouldReceive('getArgument')->with('id')->andReturn('5');

        return $route;
    }

    private function png(): string
    {
        return (string) base64_decode(self::PNG_BASE64, true);
    }

    private function upload(
        string $contents,
        string $name,
        int $error = UPLOAD_ERR_OK,
    ): UploadedFile {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        $this->uploads[] = $path;
        file_put_contents($path, $contents);

        return new UploadedFile(
            $path,
            strlen($contents),
            $error,
            $name,
            'application/octet-stream',
        );
    }

    /**
     * @param array<string, UploadedFileInterface> $files
     * @param array<string, string> $body
     */
    private function post(array $files, array $body = []): ServerRequestInterface
    {
        /** @var ServerRequestInterface&m\MockInterface $request */
        $request = m::mock(ServerRequestInterface::class);
        $request->shouldReceive('getMethod')->andReturn('POST');
        $request->shouldReceive('getParsedBody')->andReturn($body);
        $request->shouldReceive('getUploadedFiles')->andReturn($files);

        return $request;
    }

    private function get(): ServerRequestInterface
    {
        /** @var ServerRequestInterface&m\MockInterface $request */
        $request = m::mock(ServerRequestInterface::class);
        $request->shouldReceive('getMethod')->andReturn('GET');
        $request->shouldReceive('getParsedBody')->andReturn(null);
        $request->shouldReceive('getUploadedFiles')->andReturn([]);

        return $request;
    }

    private function shownAlert(): mixed
    {
        return $this->renderedParameters[0]['alert'] ?? null;
    }

    /** @return list<string> */
    private function warnings(): array
    {
        $messages = [];
        foreach ($this->flashes as [$level, $message]) {
            if ('warning' === $level) {
                $messages[] = $message;
            }
        }

        return $messages;
    }

    private function cleanUp(): void
    {
        foreach ([$this->private, $this->public] as $folder) {
            $found = glob($folder . DIRECTORY_SEPARATOR . '*');
            foreach (false === $found ? [] : $found as $file) {
                unlink($file);
            }
            if (is_dir($folder)) {
                rmdir($folder);
            }
        }
        foreach ($this->uploads as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->uploads = [];
    }

    public function addShowsTheFormOnAGetRequest(): void
    {
        $controller = $this->controller();

        $controller->add($this->get(), $this->hydrator(true), $this->companies());

        Assert::same($this->rendered, ['_form']);
        Assert::same($this->shownAlert(), 'ALERT');
        $this->cleanUp();
    }

    public function addRedirectsWithAWarningWhenTheFolderIsNotWritable(): void
    {
        $controller = $this->controller(
            sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'no_such_folder_zz',
        );

        $controller->add($this->get(), $this->hydrator(true), $this->companies());

        Assert::same($this->redirects, ['companyprivate/index']);
        Assert::same($this->warnings(), ['is.not.writable']);
        $this->cleanUp();
    }

    public function addWithNoFileFlashesAndReturnsToTheForm(): void
    {
        $controller = $this->controller();

        $controller->add(
            $this->post([]),
            $this->hydrator(true),
            $this->companies(),
        );

        Assert::same($this->rendered, ['_form']);
        Assert::same($this->redirects, []);
        Assert::same($this->shownAlert(), 'ALERT');
        Assert::same($this->warnings(), ['company.private.logo.no.file']);
        $this->cleanUp();
    }

    public function addWithAnUploadErrorSaysWhichErrorCode(): void
    {
        $controller = $this->controller();
        $file = $this->upload('', 'logo.png', UPLOAD_ERR_INI_SIZE);

        $controller->add(
            $this->post(['logo_filename' => $file]),
            $this->hydrator(true),
            $this->companies(),
        );

        Assert::same($this->rendered, ['_form']);
        Assert::same(
            $this->warnings(),
            ['company.private.logo.upload.error|' . UPLOAD_ERR_INI_SIZE],
        );
        $this->cleanUp();
    }

    public function addWithARefusedFileSaysWhyAndSavesNothing(): void
    {
        $controller = $this->controller();
        $file = $this->upload('<svg/>', 'logo.svg');

        $controller->add(
            $this->post(['logo_filename' => $file], ['vat_id' => 'ZZ123']),
            $this->hydrator(true),
            $this->companies(),
        );

        Assert::same($this->rendered, ['_form']);
        Assert::same($this->redirects, []);
        $warnings = $this->warnings();
        Assert::same(count($warnings), 1);
        Assert::true(
            str_starts_with($warnings[0], 'company.private.logo.refused|'),
        );
        Assert::same($this->populated, [['vat_id' => 'ZZ123']]);
        Assert::same($this->shownAlert(), 'ALERT');
        Assert::same($this->saved, []);
        Assert::same(glob($this->private . '/*'), []);
        $this->cleanUp();
    }

    public function addWithAGoodLogoStoresItInBothFoldersAndSaves(): void
    {
        $controller = $this->controller();
        $file = $this->upload($this->png(), 'my logo.png');

        $controller->add(
            $this->post(['logo_filename' => $file]),
            $this->hydrator(true),
            $this->companies(),
        );

        Assert::same($this->redirects, ['companyprivate/index']);
        Assert::same($this->alertsRendered, 0);
        Assert::same(count($this->saved), 1);
        $stored = (string) ($this->saved[0][1]['logo_filename'] ?? '');
        Assert::true(str_ends_with($stored, '_my_logo.png'));
        Assert::true(is_file($this->private . DIRECTORY_SEPARATOR . $stored));
        Assert::true(is_file($this->public . DIRECTORY_SEPARATOR . $stored));
        Assert::same($this->warnings(), []);
        $this->cleanUp();
    }

    public function addWithAGoodLogoButAnInvalidFormShowsTheFormAgain(): void
    {
        $controller = $this->controller();
        $file = $this->upload($this->png(), 'logo.png');

        $controller->add(
            $this->post(['logo_filename' => $file]),
            $this->hydrator(false),
            $this->companies(),
        );

        Assert::same($this->rendered, ['_form']);
        Assert::same($this->saved, []);
        $this->cleanUp();
    }

    public function editRedirectsWhenTheRecordIsMissing(): void
    {
        $controller = $this->controller();

        $controller->edit(
            $this->get(),
            $this->route(),
            $this->hydrator(true),
            $this->repository(null),
            $this->companies(),
        );

        Assert::same($this->redirects, ['companyprivate/index']);
        $this->cleanUp();
    }

    public function editShowsTheFormOnAGetRequest(): void
    {
        $controller = $this->controller();

        $controller->edit(
            $this->get(),
            $this->route(),
            $this->hydrator(true),
            $this->repository($this->companyPrivate()),
            $this->companies(),
        );

        Assert::same($this->rendered, ['_form']);
        $this->cleanUp();
    }

    public function editRedirectsWithAWarningWhenTheFolderIsNotWritable(): void
    {
        $controller = $this->controller(
            sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'no_such_folder_zz',
        );

        $controller->edit(
            $this->get(),
            $this->route(),
            $this->hydrator(true),
            $this->repository($this->companyPrivate()),
            $this->companies(),
        );

        Assert::same($this->redirects, ['companyprivate/index']);
        Assert::same($this->warnings(), ['is.not.writable']);
        $this->cleanUp();
    }

    public function editWithARefusedLogoKeepsTheOldOneAndSaysWhy(): void
    {
        $controller = $this->controller();
        $model = $this->companyPrivate();
        $file = $this->upload('<svg/>', 'new.svg');

        $controller->edit(
            $this->post(
                ['logo_filename' => $file],
                ['existing_logo_filename' => 'old.png', 'vat_id' => 'ZZ123'],
            ),
            $this->route(),
            $this->hydrator(true),
            $this->repository($model),
            $this->companies(),
        );

        Assert::same($this->rendered, ['_form']);
        Assert::same($this->redirects, []);
        Assert::same($this->saved, []);
        Assert::same($this->repositorySaves, []);
        Assert::same($this->shownAlert(), 'ALERT');
        Assert::same(
            $this->populated,
            [[
                'existing_logo_filename' => 'old.png',
                'vat_id' => 'ZZ123',
                'logo_filename' => 'old.png',
            ]],
        );
        $warnings = $this->warnings();
        Assert::same(count($warnings), 1);
        Assert::true(
            str_starts_with($warnings[0], 'company.private.logo.refused|'),
        );
        Assert::same($model->getLogoFilename(), 'old.png');
        Assert::same(glob($this->private . '/*'), []);
        $this->cleanUp();
    }

    public function editWithAGoodLogoReplacesTheOldOne(): void
    {
        $controller = $this->controller();
        $model = $this->companyPrivate();
        $file = $this->upload($this->png(), 'new.png');

        $controller->edit(
            $this->post(['logo_filename' => $file]),
            $this->route(),
            $this->hydrator(true),
            $this->repository($model),
            $this->companies(),
        );

        Assert::same($this->alertsRendered, 0);
        $stored = (string) $model->getLogoFilename();
        Assert::true(str_ends_with($stored, '_new.png'));
        Assert::true(is_file($this->private . DIRECTORY_SEPARATOR . $stored));
        Assert::true(is_file($this->public . DIRECTORY_SEPARATOR . $stored));
        Assert::same($this->warnings(), []);
        Assert::same(count($this->repositorySaves), 1);
        $this->cleanUp();
    }

    public function editWhenTheNewLogoCannotBeSavedKeepsTheOldOneAndSaysSo(): void
    {
        $controller = $this->controller();
        $model = $this->companyPrivate();
        $real = $this->upload($this->png(), 'new.png');
        $file = new UploadThatCannotMove($real);

        $controller->edit(
            $this->post(['logo_filename' => $file]),
            $this->route(),
            $this->hydrator(true),
            $this->repository($model),
            $this->companies(),
        );

        Assert::same($model->getLogoFilename(), 'old.png');
        Assert::same($this->warnings(), ['company.private.logo.not.saved']);
        Assert::same(glob($this->public . '/*'), []);
        $this->cleanUp();
    }

    public function editWithNoNewFileKeepsTheExistingLogo(): void
    {
        $controller = $this->controller();
        $model = $this->companyPrivate();

        $controller->edit(
            $this->post([], ['existing_logo_filename' => 'old.png']),
            $this->route(),
            $this->hydrator(true),
            $this->repository($model),
            $this->companies(),
        );

        Assert::same($model->getLogoFilename(), 'old.png');
        Assert::same($this->warnings(), []);
        $this->cleanUp();
    }

    public function editWithAnInvalidFormShowsTheFormAgain(): void
    {
        $controller = $this->controller();

        $controller->edit(
            $this->post([], ['existing_logo_filename' => 'old.png']),
            $this->route(),
            $this->hydrator(false),
            $this->repository($this->companyPrivate()),
            $this->companies(),
        );

        Assert::same($this->rendered, ['_form']);
        $this->cleanUp();
    }

    public function aLogoIsNeverMovedOverAnExistingFile(): void
    {
        $controller = $this->controller();
        $file = $this->upload($this->png(), 'logo.png');
        $target = $this->private . DIRECTORY_SEPARATOR . 'taken.png';
        file_put_contents($target, 'existing');

        $refused = $controller->fileUploadingErrors(
            $file,
            $target,
            $this->public . DIRECTORY_SEPARATOR . 'taken.png',
        );

        Assert::true($refused);
        Assert::same(file_get_contents($target), 'existing');
        $this->cleanUp();
    }
}

/**
 * A real upload whose move always fails, as when the folder refuses the file.
 */
final readonly class UploadThatCannotMove implements UploadedFileInterface
{
    public function __construct(private UploadedFileInterface $inner)
    {
    }

    #[\Override]
    public function getStream(): StreamInterface
    {
        return $this->inner->getStream();
    }

    #[\Override]
    public function moveTo(string $targetPath): void
    {
        throw new RuntimeException('The folder refused the file.');
    }

    #[\Override]
    public function getSize(): ?int
    {
        return $this->inner->getSize();
    }

    #[\Override]
    public function getError(): int
    {
        return $this->inner->getError();
    }

    #[\Override]
    public function getClientFilename(): ?string
    {
        return $this->inner->getClientFilename();
    }

    #[\Override]
    public function getClientMediaType(): ?string
    {
        return $this->inner->getClientMediaType();
    }
}
