<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareInvitation;

use App\Auth\Form\HomeCareSignupForm;
use App\Auth\Permissions;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Infrastructure\Persistence\User\User;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Helpers\WhatsApp\WhatsAppSendResult;
use App\Invoice\HomeCareInvitation\ConfirmOutcome;
use App\Invoice\HomeCareInvitation\HomeCareInvitationController;
use App\Invoice\HomeCareInvitation\HomeCareInvitationRepository;
use App\Invoice\HomeCareInvitation\HomeCareInvitationService;
use App\Invoice\HomeCareInvitation\HomeCareInvitationSms;
use App\Invoice\HomeCareInvitation\HomeCareInvoiceNotice;
use App\Invoice\HomeCareInvitation\InvoiceNoticeResult;
use App\Invoice\HomeCareInvitation\HomeCareInvitationWhatsApp;
use App\Invoice\HomeCareInvitation\HouseState;
use App\Invoice\HomeCareInvitation\InvitationCreated;
use App\Invoice\HomeCareInvitation\InvitationRefusal;
use App\Invoice\Helpers\Sms\SmsSendResult;
use App\Invoice\Setting\SettingRepository;
use App\Service\WebControllerService;
use App\User\UserService;
use Mockery as m;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface as Response;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\User\CurrentUser;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The staff screens of the invitation route: what each action reads from the request, what it asks the service to do,
 * which view it renders and where it sends the user. The service, the repositories and the senders are mocks, tested on
 * their own; the views are only named here.
 */
#[Test]
final class HomeCareInvitationControllerTest
{
    private const int ID = 9;
    private const int DWELLING = 3;

    private Psr17Factory $http;

    /** @var \ArrayObject<int, array{string, array<array-key, mixed>}> */
    private \ArrayObject $rendered;

    /** @var \ArrayObject<int, array{string, array<array-key, mixed>}> */
    private \ArrayObject $redirects;

    /** @var \ArrayObject<int, array{string, string}> */
    private \ArrayObject $flashes;

    /** @var \ArrayObject<string, mixed> */
    private \ArrayObject $sessionData;

    private m\MockInterface $service;

    private m\MockInterface $invitations;

    private m\MockInterface $families;

    private m\MockInterface $dwellings;

    private m\MockInterface $whatsApp;

    private m\MockInterface $sms;

    private m\MockInterface $invoiceNotice;

    private Response $notFound;

    public function __construct()
    {
        $this->http = new Psr17Factory();
        $this->fresh();
    }

    /** The test class is built once, so every test starts from fresh mocks and empty records. */
    private function fresh(): HomeCareInvitationController
    {
        $this->rendered = new \ArrayObject();
        $this->redirects = new \ArrayObject();
        $this->flashes = new \ArrayObject();
        $this->sessionData = new \ArrayObject();
        $rendered = $this->rendered;
        $redirects = $this->redirects;
        $flashes = $this->flashes;
        $sessionData = $this->sessionData;

        /** @var UserService&m\MockInterface $userService */
        $userService = m::mock(UserService::class);
        $userService->shouldReceive('getUser')->andReturn(new User('admin', 'a@example.test', 'x'));
        $userService->shouldReceive('hasPermission')->with(Permissions::VIEW_INV)->andReturn(true);
        $userService->shouldReceive('hasPermission')->with(Permissions::EDIT_INV)->andReturn(true);

        /** @var SessionInterface&m\MockInterface $session */
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('getId')->andReturn('test-session-id');
        $session->shouldReceive('get')->andReturnUsing(
            static fn (string $key, mixed $default = null): mixed => 'tfa_verified' === $key ? true : ($sessionData[$key] ?? $default),
        );
        $session->shouldReceive('set')->andReturnUsing(static function (string $key, mixed $value) use ($sessionData): void {
            $sessionData->offsetSet($key, $value);
        });
        $session->shouldReceive('remove')->andReturnUsing(static function (string $key) use ($sessionData): void {
            unset($sessionData[$key]);
        });

        /** @var TranslatorInterface&m\MockInterface $translator */
        $translator = m::mock(TranslatorInterface::class);
        $translator->shouldReceive('translate')->andReturnUsing(static fn (string $id): string => $id);

        /** @var Flash&m\MockInterface $flash */
        $flash = m::mock(Flash::class);
        $flash->shouldReceive('has')->andReturn(false);
        $flash->shouldReceive('add')->andReturnUsing(static function (string $key, string $message) use ($flashes): void {
            $flashes->append([$key, $message]);
        });

        /** @var Response&m\MockInterface $page */
        $page = m::mock(Response::class);
        /** @var WebViewRenderer&m\MockInterface $views */
        $views = m::mock(WebViewRenderer::class);
        $views->shouldReceive('withControllerName')->andReturnSelf();
        $views->shouldReceive('withLayout')->andReturnSelf();
        $views->shouldReceive('renderPartialAsString')->andReturn('');
        $views->shouldReceive('render')->andReturnUsing(
            static function (string $view, array $parameters = []) use ($rendered, $page): Response {
                $rendered->append([$view, $parameters]);
                return $page;
            },
        );

        /** @var Response&m\MockInterface $redirect */
        $redirect = m::mock(Response::class);
        /** @var Response&m\MockInterface $notFound */
        $notFound = m::mock(Response::class);
        $this->notFound = $notFound;
        /** @var WebControllerService&m\MockInterface $webService */
        $webService = m::mock(WebControllerService::class);
        $webService->shouldReceive('getRedirectResponse')->andReturnUsing(
            static function (string $route, array $arguments = []) use ($redirect, $redirects): Response {
                $redirects->append([$route, $arguments]);
                return $redirect;
            },
        );
        $webService->shouldReceive('getNotFoundResponse')->andReturn($notFound);

        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);

        $this->service = m::mock(HomeCareInvitationService::class);
        $this->invitations = m::mock(HomeCareInvitationRepository::class);
        $this->families = m::mock(FamilyRepository::class);
        $this->dwellings = m::mock(DwellingRepository::class);
        $this->whatsApp = m::mock(HomeCareInvitationWhatsApp::class);
        $this->sms = m::mock(HomeCareInvitationSms::class);
        $this->invoiceNotice = m::mock(HomeCareInvoiceNotice::class);
        $this->invoiceNotice->shouldReceive('canSend')->andReturn(true)->byDefault();
        $this->invoiceNotice->shouldReceive('copyDue')->andReturn(false)->byDefault();
        /** @var CurrentUser&m\MockInterface $currentUser */
        $currentUser = m::mock(CurrentUser::class);
        $currentUser->shouldReceive('getId')->andReturn('7');
        /** @var UrlGeneratorInterface&m\MockInterface $urlGenerator */
        $urlGenerator = m::mock(UrlGeneratorInterface::class);
        $urlGenerator->shouldReceive('generateAbsolute')->andReturnUsing(
            static fn (string $name, array $arguments = []): string => 'https://example.test/' . $name . '/' . (string) ($arguments['token'] ?? ''),
        );

        /** @var HomeCareInvitationService&m\MockInterface $service */
        $service = $this->service;
        /** @var HomeCareInvitationRepository&m\MockInterface $invitations */
        $invitations = $this->invitations;
        /** @var FamilyRepository&m\MockInterface $families */
        $families = $this->families;
        /** @var DwellingRepository&m\MockInterface $dwellings */
        $dwellings = $this->dwellings;
        /** @var HomeCareInvitationWhatsApp&m\MockInterface $whatsApp */
        $whatsApp = $this->whatsApp;
        /** @var HomeCareInvitationSms&m\MockInterface $sms */
        $sms = $this->sms;
        /** @var HomeCareInvoiceNotice&m\MockInterface $invoiceNotice */
        $invoiceNotice = $this->invoiceNotice;

        return new HomeCareInvitationController(
            $service,
            $invitations,
            $families,
            $dwellings,
            $whatsApp,
            $sms,
            $invoiceNotice,
            $currentUser,
            $urlGenerator,
            $session,
            $userService,
            $views,
            $webService,
            $sR,
            $translator,
            $flash,
        );
    }

    private function invitation(?int $id = self::ID, string $relativeMobile = ''): HomeCareInvitation
    {
        $invitation = new HomeCareInvitation(
            dwelling_id: self::DWELLING,
            token_hash: 'h',
            client_name: 'Virtual',
            client_surname: 'Testerson',
            mobile: '+441632960123',
            relative_name: '' === $relativeMobile ? '' : 'Test Relative',
            relative_mobile: $relativeMobile,
            date_expires: new \DateTimeImmutable('+14 days'),
        );
        if (null !== $id) {
            $invitation->setId($id);
        }
        return $invitation;
    }

    private function found(?HomeCareInvitation $invitation): void
    {
        $this->invitations->shouldReceive('repoByIdquery')->with(self::ID)->andReturn($invitation);
    }

    /** @param array<string, mixed> $body */
    private function post(array $body = []): \Psr\Http\Message\ServerRequestInterface
    {
        return $this->http->createServerRequest('POST', '/x')->withParsedBody($body);
    }

    private function get(): \Psr\Http\Message\ServerRequestInterface
    {
        return $this->http->createServerRequest('GET', '/x');
    }

    /** @return array<array-key, mixed> */
    private function lastParameters(): array
    {
        $all = $this->rendered->getArrayCopy();
        return [] === $all ? [] : $all[array_key_last($all)][1];
    }

    public function theIndexListsTheRecentInvitationsWithTheirStatus(): void
    {
        $controller = $this->fresh();
        $this->invitations->shouldReceive('repoRecentquery')->with(50)->andReturn([$this->invitation()]);
        $this->service->shouldReceive('addressLabel')->with(self::DWELLING)->andReturn('12 Virtual Road');

        $controller->index();

        Assert::same($this->rendered[0][0], 'index');
        /** @var list<array{address: string, status: string}> $rows */
        $rows = $this->lastParameters()['rows'];
        Assert::same($rows[0]['address'], '12 Virtual Road');
        Assert::same($rows[0]['status'], 'homecare.invite.status.open');
    }

    public function theStreetsAreOfferedByName(): void
    {
        $controller = $this->fresh();
        $this->families->shouldReceive('optionsDataAllFamilyNames')->andReturn([5 => 'Virtual Road']);

        $controller->streets();

        Assert::same($this->rendered[0][0], 'streets');
        Assert::same($this->lastParameters()['streets'], [5 => 'Virtual Road']);
    }

    public function anUnknownStreetIsNotFound(): void
    {
        $controller = $this->fresh();
        $this->families->shouldReceive('repoFamilyquery')->with(99)->andReturn(null);

        Assert::same($controller->houses(99), $this->notFound);
    }

    public function theHousesOfAStreetShowTheirStateAndSkipInactiveOnes(): void
    {
        $controller = $this->fresh();
        $street = new Family();
        $street->setFamilyName('Virtual Road');
        $this->families->shouldReceive('repoFamilyquery')->with(5)->andReturn($street);
        $active = new Dwelling(family_id: 5, house_number_numeric: 12);
        $active->setId(self::DWELLING);
        $inactive = new Dwelling(family_id: 5, house_number_numeric: 14);
        $inactive->setId(4);
        $inactive->setActive(false);
        /** @var EntityReader&m\MockInterface $reader */
        $reader = m::mock(EntityReader::class);
        $reader->shouldReceive('read')->andReturn([$active, $inactive]);
        $this->dwellings->shouldReceive('repoByFamilyIdQuery')->with(5)->andReturn($reader);
        $this->service->shouldReceive('houseState')->with(self::DWELLING, m::type(\DateTimeImmutable::class))->andReturn(HouseState::Free);

        $controller->houses(5);

        Assert::same($this->rendered[0][0], 'houses');
        /** @var list<array{id: int, number: string, state: HouseState}> $houses */
        $houses = $this->lastParameters()['houses'];
        Assert::same(count($houses), 1);
        Assert::same($houses[0]['id'], self::DWELLING);
        Assert::same($houses[0]['state'], HouseState::Free);
    }

    public function aMissingHouseCannotBeInvited(): void
    {
        $controller = $this->fresh();
        $this->service->shouldReceive('addressLabel')->with(self::DWELLING)->andReturn('');

        Assert::same($controller->invite($this->get(), self::DWELLING), $this->notFound);
    }

    public function theInvitationFormOpensEmptyWithTheHouseAndTheOptions(): void
    {
        $controller = $this->fresh();
        $this->service->shouldReceive('addressLabel')->with(self::DWELLING)->andReturn('12 Virtual Road');

        $controller->invite($this->get(), self::DWELLING);

        Assert::same($this->rendered[0][0], 'invite');
        $parameters = $this->lastParameters();
        Assert::same($parameters['address'], '12 Virtual Road');
        Assert::null($parameters['refusal']);
        Assert::same($parameters['prices'], HomeCareSignupForm::ALLOWED_PRICES);
    }

    public function aValidInvitationKeepsTheLinkInTheSessionAndOpensTheInvitation(): void
    {
        $controller = $this->fresh();
        $this->service->shouldReceive('addressLabel')->andReturn('12 Virtual Road');
        $created = new InvitationCreated($this->invitation(), 'raw-token');
        $this->service->shouldReceive('create')->once()->andReturn($created);

        $controller->invite($this->post(['client_name' => ' Virtual ', 'client_surname' => 'Testerson', 'mobile' => '01632 960123', 'price' => '20']), self::DWELLING);

        Assert::same($this->sessionData['homecare_invite_token_' . self::ID], 'raw-token');
        Assert::same($this->redirects[0], ['homecareinvite/view', ['id' => self::ID]]);
    }

    public function aRefusedInvitationShowsTheFormAgainWithTheReasonAndWhatWasTyped(): void
    {
        $controller = $this->fresh();
        $this->service->shouldReceive('addressLabel')->andReturn('12 Virtual Road');
        $this->service->shouldReceive('create')->once()->andReturn(InvitationRefusal::MobileInvalid);

        $controller->invite($this->post(['client_name' => 'Virtual', 'mobile' => '123', 'ignored' => ['array']]), self::DWELLING);

        $parameters = $this->lastParameters();
        /** @var array<string, string> $values */
        $values = $parameters['values'];
        Assert::same($parameters['refusal'], InvitationRefusal::MobileInvalid);
        Assert::same($values['client_name'], 'Virtual');
        Assert::same($values['mobile'], '123');
    }

    public function anUnknownInvitationIsNotFoundOnEveryScreen(): void
    {
        $controller = $this->fresh();
        $this->found(null);

        Assert::same($controller->view(self::ID), $this->notFound);
        Assert::same($controller->inPerson($this->get(), self::ID), $this->notFound);
        Assert::same($controller->send($this->post(), self::ID), $this->notFound);
        Assert::same($controller->sendSms($this->post(), self::ID), $this->notFound);
        Assert::same($controller->retryInvoice($this->post(), self::ID), $this->notFound);
        Assert::same($controller->renew($this->post(), self::ID), $this->notFound);
        Assert::same($controller->cancel($this->post(), self::ID), $this->notFound);
    }

    public function theInvitationScreenShowsTheLinkOnlyWhileTheSessionStillHoldsIt(): void
    {
        $controller = $this->fresh();
        $this->found($this->invitation());
        $this->service->shouldReceive('addressLabel')->andReturn('12 Virtual Road');
        $this->whatsApp->shouldReceive('canSend')->andReturn(true);
        $this->sms->shouldReceive('canSend')->andReturn(false);

        $controller->view(self::ID);
        Assert::same($this->lastParameters()['link'], '');
        Assert::false($this->lastParameters()['canWhatsApp']);

        $this->sessionData['homecare_invite_token_' . self::ID] = 'raw-token';
        $controller->view(self::ID);
        Assert::same($this->lastParameters()['link'], 'https://example.test/homecareinvite/confirm/raw-token');
        Assert::true($this->lastParameters()['canWhatsApp']);
        Assert::false($this->lastParameters()['canSms']);
        Assert::true($this->lastParameters()['isOpen']);
    }

    public function theInPersonScreenAsksFirstThenConfirmsOnThePost(): void
    {
        $controller = $this->fresh();
        $this->found($this->invitation(relativeMobile: '+441632960456'));
        $this->service->shouldReceive('addressLabel')->andReturn('12 Virtual Road');
        $this->sessionData['homecare_invite_token_' . self::ID] = 'raw-token';
        $this->service->shouldReceive('confirmInvitation')->once()
            ->with(m::type(HomeCareInvitation::class), HomeCareInvitation::CONFIRMED_IN_PERSON, m::type(\DateTimeImmutable::class), 7, true)
            ->andReturn(ConfirmOutcome::Confirmed);

        $controller->inPerson($this->get(), self::ID);
        Assert::null($this->lastParameters()['outcome']);
        Assert::same($this->lastParameters()['relativeName'], 'Test Relative');

        $controller->inPerson($this->post(['share_with_relative' => '1']), self::ID);
        Assert::same($this->lastParameters()['outcome'], ConfirmOutcome::Confirmed);
        Assert::false(isset($this->sessionData['homecare_invite_token_' . self::ID]));
    }

    public function anInPersonConfirmationThatFailsKeepsTheLinkAndSaysNoToTheRelativeByDefault(): void
    {
        $controller = $this->fresh();
        $this->found($this->invitation());
        $this->service->shouldReceive('addressLabel')->andReturn('12 Virtual Road');
        $this->sessionData['homecare_invite_token_' . self::ID] = 'raw-token';
        $this->service->shouldReceive('confirmInvitation')->once()
            ->with(m::type(HomeCareInvitation::class), HomeCareInvitation::CONFIRMED_IN_PERSON, m::type(\DateTimeImmutable::class), 7, false)
            ->andReturn(ConfirmOutcome::HouseTaken);

        $controller->inPerson($this->post(['share_with_relative' => '0']), self::ID);

        Assert::same($this->lastParameters()['outcome'], ConfirmOutcome::HouseTaken);
        Assert::same($this->lastParameters()['relativeName'], '');
        Assert::true(isset($this->sessionData['homecare_invite_token_' . self::ID]));
    }

    public function sendingByWhatsAppNeedsTheLinkFromTheSession(): void
    {
        $controller = $this->fresh();
        $this->found($this->invitation());

        $controller->send($this->post(), self::ID);

        Assert::same($this->flashes[0][0], 'warning');
        Assert::same($this->redirects[0][0], 'homecareinvite/view');
    }

    public function sendingByWhatsAppReportsTheOutcome(): void
    {
        $controller = $this->fresh();
        $this->found($this->invitation());
        $this->sessionData['homecare_invite_token_' . self::ID] = 'raw-token';
        $this->whatsApp->shouldReceive('send')->andReturn(new WhatsAppSendResult(true, 'wamid.1', null), new WhatsAppSendResult(false, null, 'HTTP 401'));

        $controller->send($this->post(), self::ID);
        $controller->send($this->post(), self::ID);
        $controller->send($this->get(), self::ID);

        Assert::same($this->flashes[0], ['success', 'homecare.invite.whatsapp.sent']);
        Assert::same($this->flashes[1][0], 'danger');
        Assert::true(str_contains($this->flashes[1][1], 'HTTP 401'));
        Assert::same(count($this->flashes), 2);
    }

    public function sendingByTextMessageNeedsTheLinkAndReportsTheOutcome(): void
    {
        $controller = $this->fresh();
        $this->found($this->invitation());
        $this->sms->shouldReceive('send')->andReturn(new SmsSendResult(true, 'SM1', null), new SmsSendResult(false, null, 'HTTP 401'));

        $controller->sendSms($this->post(), self::ID);
        Assert::same($this->flashes[0][0], 'warning');

        $this->sessionData['homecare_invite_token_' . self::ID] = 'raw-token';
        $controller->sendSms($this->post(), self::ID);
        $controller->sendSms($this->post(), self::ID);
        $controller->sendSms($this->get(), self::ID);

        Assert::same($this->flashes[1], ['success', 'homecare.invite.sms.sent']);
        Assert::same($this->flashes[2][0], 'danger');
        Assert::same(count($this->flashes), 3);
    }

    public function sendingTheInvoiceReportsWhoWasTold(): void
    {
        $controller = $this->fresh();
        $this->found($this->invitation());
        $this->invoiceNotice->shouldReceive('send')->andReturn(
            new InvoiceNoticeResult(true, true, null),
            new InvoiceNoticeResult(true, null, null),
            new InvoiceNoticeResult(false, null, 'HTTP 401'),
        );

        $controller->sendInvoice($this->post(), self::ID);
        $controller->sendInvoice($this->post(), self::ID);
        $controller->sendInvoice($this->post(), self::ID);
        $controller->sendInvoice($this->get(), self::ID);

        Assert::same($this->flashes[0], ['success', 'homecare.invite.invoice.send.both']);
        Assert::same($this->flashes[1], ['success', 'homecare.invite.invoice.send.customer']);
        Assert::same($this->flashes[2][0], 'danger');
        Assert::true(str_contains($this->flashes[2][1], 'HTTP 401'));
        Assert::same(count($this->flashes), 3);
    }

    public function sendingTheInvoiceForAnUnknownInvitationIsNotFound(): void
    {
        $controller = $this->fresh();
        $this->invitations->shouldReceive('repoByIdquery')->andReturn(null);

        Assert::same($controller->sendInvoice($this->post(), self::ID), $this->notFound);
    }

    public function renewingKeepsTheNewLinkAndCancellingDropsIt(): void
    {
        $controller = $this->fresh();
        $invitation = $this->invitation();
        $this->found($invitation);
        $this->service->shouldReceive('renew')->once()->andReturn(new InvitationCreated($invitation, 'new-token'));
        $this->service->shouldReceive('cancel')->once();

        $controller->renew($this->post(), self::ID);
        Assert::same($this->sessionData['homecare_invite_token_' . self::ID], 'new-token');

        $controller->cancel($this->post(), self::ID);
        Assert::false(isset($this->sessionData['homecare_invite_token_' . self::ID]));
        Assert::same($this->redirects[1], ['homecareinvite/view', ['id' => self::ID]]);
    }

    public function renewingAConfirmedInvitationChangesNothing(): void
    {
        $controller = $this->fresh();
        $this->found($this->invitation());
        $this->service->shouldReceive('renew')->once()->andReturn(null);

        $controller->renew($this->post(), self::ID);
        $controller->renew($this->get(), self::ID);

        Assert::false(isset($this->sessionData['homecare_invite_token_' . self::ID]));
        Assert::same(count($this->redirects), 2);
    }

    public function retryingTheInvoiceTellsStaffWhetherItWasMade(): void
    {
        $controller = $this->fresh();
        $this->found($this->invitation());
        $this->service->shouldReceive('retryInvoice')->andReturn(true, false);

        $controller->retryInvoice($this->post(), self::ID);
        $controller->retryInvoice($this->post(), self::ID);
        $controller->retryInvoice($this->get(), self::ID);

        Assert::same($this->flashes[0], ['success', 'homecare.invite.invoice.raised']);
        Assert::same($this->flashes[1], ['danger', 'homecare.invite.invoice.not.raised']);
        Assert::same(count($this->flashes), 2);
    }
}
