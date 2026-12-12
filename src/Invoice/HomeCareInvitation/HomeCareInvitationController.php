<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

use App\Auth\Form\HomeCareSignupForm;
use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\BaseController;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Setting\SettingRepository as sR;
use App\Invoice\Dwelling\DwellingRepository as dR;
use App\Service\WebControllerService;
use App\User\UserService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Http\Method;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\User\CurrentUser;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The staff side of the invitation route, for admin and for the cleaner's phone (Permissions::INVITE_CUSTOMER): pick
 * a street and a house staff have already entered, type the customer's name and WhatsApp number, and either send the
 * link or let the customer tap the confirm button on the cleaner's own phone. The customer's side is
 * HomeCareInviteConfirmController.
 *
 * @api
 */
final class HomeCareInvitationController extends BaseController
{
    protected string $controllerName = 'invoice/homecareinvite';

    private const string TOKEN_SESSION_KEY = 'homecare_invite_token_';

    public function __construct(
        private readonly HomeCareInvitationService $service,
        private readonly HomeCareInvitationRepository $invitations,
        private readonly FamilyRepository $families,
        private readonly dR $dwellings,
        private readonly HomeCareInvitationWhatsApp $whatsApp,
        private readonly HomeCareInvitationSms $sms,
        private readonly HomeCareInvoiceNotice $invoiceNotice,
        private readonly CurrentUser $currentUser,
        private readonly UrlGeneratorInterface $urlGenerator,
        SessionInterface $session,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        sR $sR,
        TranslatorInterface $translator,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
    }

    public function index(): Response
    {
        $now = new \DateTimeImmutable();
        $rows = [];
        foreach ($this->invitations->repoRecentquery(50) as $invitation) {
            $rows[] = [
                'invitation' => $invitation,
                'address' => $this->service->addressLabel($invitation->getDwellingId()),
                'status' => self::statusKey($invitation, $now),
            ];
        }
        return $this->webViewRenderer->render('index', [
            'title' => $this->translator->translate('homecare.invite.title'),
            'rows' => $rows,
        ]);
    }

    public function streets(): Response
    {
        return $this->webViewRenderer->render('streets', [
            'title' => $this->translator->translate('homecare.invite.choose.street'),
            'streets' => $this->families->optionsDataAllFamilyNames(),
        ]);
    }

    public function houses(#[RouteArgument('family_id')] int $familyId): Response
    {
        $street = $this->families->repoFamilyquery($familyId);
        if (null === $street) {
            return $this->webService->getNotFoundResponse();
        }
        $now = new \DateTimeImmutable();
        $houses = [];
        foreach ($this->dwellings->repoByFamilyIdQuery($familyId)->read() as $dwelling) {
            if (!$dwelling instanceof Dwelling || !$dwelling->isActive()) {
                continue;
            }
            $houses[] = [
                'id' => $dwelling->reqId(),
                'number' => $dwelling->getHouseNumberDisplay(),
                'state' => $this->service->houseState($dwelling->reqId(), $now),
            ];
        }
        return $this->webViewRenderer->render('houses', [
            'title' => $this->translator->translate('homecare.invite.choose.house') . ': ' . (string) $street->getFamilyName(),
            'houses' => $houses,
        ]);
    }

    public function invite(Request $request, #[RouteArgument('dwelling_id')] int $dwellingId): Response
    {
        $now = new \DateTimeImmutable();
        $address = $this->service->addressLabel($dwellingId);
        if ('' === $address) {
            return $this->webService->getNotFoundResponse();
        }
        $values = ['client_name' => '', 'client_surname' => '', 'mobile' => '', 'relative_name' => '', 'relative_mobile' => '',
            'price' => '', 'payment_option' => HomeCareSignupForm::PAYMENT_WILL_PAY_TODAY];
        $refusal = null;
        if (Method::POST === $request->getMethod()) {
            $body = $request->getParsedBody();
            $body = is_array($body) ? $body : [];
            foreach (array_keys($values) as $key) {
                $values[$key] = is_scalar($body[$key] ?? null) ? trim((string) $body[$key]) : '';
            }
            $result = $this->service->create(
                new InvitationRequest(
                    $dwellingId,
                    $values['client_name'],
                    $values['client_surname'],
                    $values['mobile'],
                    $values['relative_name'],
                    $values['relative_mobile'],
                    (int) $values['price'],
                    $values['payment_option'],
                    '',
                ),
                (int) $this->currentUser->getId(),
                $now,
            );
            if ($result instanceof InvitationCreated) {
                $this->session->set(self::TOKEN_SESSION_KEY . $result->invitation->reqId(), $result->token);
                return $this->webService->getRedirectResponse('homecareinvite/view', ['id' => $result->invitation->reqId()]);
            }
            $refusal = $result;
        }
        return $this->webViewRenderer->render('invite', [
            'title' => $this->translator->translate('homecare.invite.new') . ': ' . $address,
            'address' => $address,
            'dwellingId' => $dwellingId,
            'values' => $values,
            'prices' => HomeCareSignupForm::ALLOWED_PRICES,
            'paymentOptions' => [
                HomeCareSignupForm::PAYMENT_WILL_PAY_TODAY => 'homecare.invite.payment.will.pay.today',
                HomeCareSignupForm::PAYMENT_HAVE_PAID_CASH => 'homecare.invite.payment.have.paid.cash',
            ],
            'refusal' => $refusal,
        ]);
    }

    public function view(#[RouteArgument('id')] int $id): Response
    {
        $invitation = $this->invitations->repoByIdquery($id);
        if (null === $invitation) {
            return $this->webService->getNotFoundResponse();
        }
        $now = new \DateTimeImmutable();
        $key = self::TOKEN_SESSION_KEY . $id;
        /** @var mixed $token */
        $token = $this->session->get($key);
        $link = is_string($token) && '' !== $token
            ? $this->urlGenerator->generateAbsolute('homecareinvite/confirm', ['token' => $token])
            : '';
        return $this->webViewRenderer->render('view', [
            'alert' => $this->alert(),
            'canWhatsApp' => '' !== $link && $this->whatsApp->canSend(),
            'canSms' => '' !== $link && $this->sms->canSend(),
            'canSendInvoice' => $invitation->isConfirmed() && null !== $invitation->getInvId() && $this->invoiceNotice->canSend(),
            'copyDue' => $this->invoiceNotice->copyDue($invitation),
            'title' => $this->translator->translate('homecare.invite.title'),
            'invitation' => $invitation,
            'address' => $this->service->addressLabel($invitation->getDwellingId()),
            'status' => self::statusKey($invitation, $now),
            'isOpen' => $invitation->isOpen($now),
            'link' => $link,
        ]);
    }

    /** The customer taps "Yes, this is my house" on the cleaner's phone. */
    public function inPerson(Request $request, #[RouteArgument('id')] int $id): Response
    {
        $invitation = $this->invitations->repoByIdquery($id);
        if (null === $invitation) {
            return $this->webService->getNotFoundResponse();
        }
        $now = new \DateTimeImmutable();
        $address = $this->service->addressLabel($invitation->getDwellingId());
        $outcome = null;
        if (Method::POST === $request->getMethod()) {
            $outcome = $this->service->confirmInvitation(
                $invitation,
                HomeCareInvitation::CONFIRMED_IN_PERSON,
                $now,
                (int) $this->currentUser->getId(),
                $this->saidYes($request),
            );
            if (ConfirmOutcome::Confirmed === $outcome) {
                $this->session->remove(self::TOKEN_SESSION_KEY . $id);
            }
        }
        return $this->webViewRenderer->render('in_person', [
            'title' => $this->translator->translate('homecare.invite.in.person'),
            'invitation' => $invitation,
            'address' => $address,
            'outcome' => $outcome,
            'relativeName' => $invitation->hasRelative() ? $invitation->getRelativeName() : '',
        ]);
    }

    /** Sends the link by WhatsApp; the raw token is only in the session of whoever made or renewed the invitation. */
    public function send(Request $request, #[RouteArgument('id')] int $id): Response
    {
        $invitation = $this->invitations->repoByIdquery($id);
        if (null === $invitation) {
            return $this->webService->getNotFoundResponse();
        }
        if (Method::POST === $request->getMethod()) {
            /** @var mixed $token */
            $token = $this->session->get(self::TOKEN_SESSION_KEY . $id);
            if (!is_string($token) || '' === $token) {
                $this->flash->add('warning', $this->translator->translate('homecare.invite.whatsapp.no.link'));
            } else {
                $result = $this->whatsApp->send(
                    $invitation,
                    $this->urlGenerator->generateAbsolute('homecareinvite/confirm', ['token' => $token]),
                    new \DateTimeImmutable(),
                );
                $this->flash->add(
                    $result->sent ? 'success' : 'danger',
                    $result->sent
                        ? $this->translator->translate('homecare.invite.whatsapp.sent')
                        : $this->translator->translate('homecare.invite.whatsapp.failed') . ' ' . (string) $result->error,
                );
            }
        }
        return $this->webService->getRedirectResponse('homecareinvite/view', ['id' => $id]);
    }

    /** The fallback for a customer without WhatsApp: the same link as a text message. */
    public function sendSms(Request $request, #[RouteArgument('id')] int $id): Response
    {
        $invitation = $this->invitations->repoByIdquery($id);
        if (null === $invitation) {
            return $this->webService->getNotFoundResponse();
        }
        if (Method::POST === $request->getMethod()) {
            /** @var mixed $token */
            $token = $this->session->get(self::TOKEN_SESSION_KEY . $id);
            if (!is_string($token) || '' === $token) {
                $this->flash->add('warning', $this->translator->translate('homecare.invite.whatsapp.no.link'));
            } else {
                $result = $this->sms->send(
                    $invitation,
                    $this->urlGenerator->generateAbsolute('homecareinvite/confirm', ['token' => $token]),
                    new \DateTimeImmutable(),
                );
                $this->flash->add(
                    $result->sent ? 'success' : 'danger',
                    $result->sent
                        ? $this->translator->translate('homecare.invite.sms.sent')
                        : $this->translator->translate('homecare.invite.sms.failed') . ' ' . (string) $result->error,
                );
            }
        }
        return $this->webService->getRedirectResponse('homecareinvite/view', ['id' => $id]);
    }

    /** Raises the first invoice again for a confirmed invitation that has none. */
    public function retryInvoice(Request $request, #[RouteArgument('id')] int $id): Response
    {
        $invitation = $this->invitations->repoByIdquery($id);
        if (null === $invitation) {
            return $this->webService->getNotFoundResponse();
        }
        if (Method::POST === $request->getMethod()) {
            $ok = $this->service->retryInvoice($invitation, new \DateTimeImmutable());
            $this->flash->add(
                $ok ? 'success' : 'danger',
                $this->translator->translate($ok ? 'homecare.invite.invoice.raised' : 'homecare.invite.invoice.not.raised'),
            );
        }
        return $this->webService->getRedirectResponse('homecareinvite/view', ['id' => $id]);
    }

    /** Sends the customer's first invoice link on WhatsApp, and a copy to the relative if the customer agreed. */
    public function sendInvoice(Request $request, #[RouteArgument('id')] int $id): Response
    {
        $invitation = $this->invitations->repoByIdquery($id);
        if (null === $invitation) {
            return $this->webService->getNotFoundResponse();
        }
        if (Method::POST === $request->getMethod()) {
            $result = $this->invoiceNotice->send($invitation, new \DateTimeImmutable());
            if ($result->failed()) {
                $this->flash->add('danger', $this->translator->translate('homecare.invite.invoice.send.failed') . ' ' . (string) $result->error);
            } else {
                $key = true === $result->relativeSent ? 'homecare.invite.invoice.send.both' : 'homecare.invite.invoice.send.customer';
                $this->flash->add('success', $this->translator->translate($key));
            }
        }
        return $this->webService->getRedirectResponse('homecareinvite/view', ['id' => $id]);
    }

    public function renew(Request $request, #[RouteArgument('id')] int $id): Response
    {
        $invitation = $this->invitations->repoByIdquery($id);
        if (null === $invitation) {
            return $this->webService->getNotFoundResponse();
        }
        if (Method::POST === $request->getMethod()) {
            $created = $this->service->renew($invitation, new \DateTimeImmutable());
            if (null !== $created) {
                $this->session->set(self::TOKEN_SESSION_KEY . $id, $created->token);
            }
        }
        return $this->webService->getRedirectResponse('homecareinvite/view', ['id' => $id]);
    }

    public function cancel(Request $request, #[RouteArgument('id')] int $id): Response
    {
        $invitation = $this->invitations->repoByIdquery($id);
        if (null === $invitation) {
            return $this->webService->getNotFoundResponse();
        }
        if (Method::POST === $request->getMethod()) {
            $this->service->cancel($invitation, new \DateTimeImmutable());
            $this->session->remove(self::TOKEN_SESSION_KEY . $id);
        }
        return $this->webService->getRedirectResponse('homecareinvite/view', ['id' => $id]);
    }

    private function saidYes(Request $request): bool
    {
        $body = $request->getParsedBody();
        return is_array($body) && '1' === ($body['share_with_relative'] ?? '');
    }

    private static function statusKey(HomeCareInvitation $invitation, \DateTimeImmutable $now): string
    {
        return match (true) {
            $invitation->isConfirmed() => 'homecare.invite.status.confirmed',
            $invitation->isCancelled() => 'homecare.invite.status.cancelled',
            $invitation->isExpired($now) => 'homecare.invite.status.expired',
            default => 'homecare.invite.status.open',
        };
    }
}
