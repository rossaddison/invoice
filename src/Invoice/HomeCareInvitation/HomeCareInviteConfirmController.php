<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Http\Method;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Translator\TranslatorInterface as Translator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * The customer's side of the invitation: the link sent by WhatsApp. One page with the address and one big button;
 * tapping it (a POST, so that a link preview or a crawler fetching the page cannot confirm) is the customer's
 * confirmation and their WhatsApp opt-in. The 48-character random token in the address is the only credential, as
 * for the invoice link, and the responses keep it out of caches, search engines and Referer headers. No name or phone
 * is shown, only the house.
 *
 * @api
 */
final class HomeCareInviteConfirmController
{
    private WebViewRenderer $webViewRenderer;

    public function __construct(
        private readonly HomeCareInvitationService $service,
        private readonly Translator $translator,
        private readonly WebControllerService $webService,
        WebViewRenderer $webViewRenderer,
    ) {
        $this->webViewRenderer = $webViewRenderer
            ->withControllerName('invoice/homecareinvite')
            ->withLayout('@views/layout/templates/public.php');
    }

    public function confirm(Request $request, #[RouteArgument('token')] string $token): Response
    {
        $invitation = $this->service->find($token);
        if (!$invitation instanceof HomeCareInvitation) {
            return $this->webService->getNotFoundResponse();
        }
        $now = new \DateTimeImmutable();
        $outcome = null;
        if (Method::POST === $request->getMethod()) {
            $outcome = $this->service->confirm(
                $token,
                HomeCareInvitation::CONFIRMED_BY_SELF,
                $now,
                shareWithRelative: self::saidYes($request),
            );
        } elseif ($invitation->isConfirmed()) {
            $outcome = ConfirmOutcome::AlreadyConfirmed;
        } elseif ($invitation->isCancelled()) {
            $outcome = ConfirmOutcome::Cancelled;
        } elseif ($invitation->isExpired($now)) {
            $outcome = ConfirmOutcome::Expired;
        }
        $view = $this->webViewRenderer->render('confirm', [
            'title' => $this->translator->translate('homecare.invite.confirm.title'),
            'address' => $this->service->addressLabel($invitation->getDwellingId()),
            'outcome' => $outcome,
            'relativeName' => $invitation->hasRelative() ? $invitation->getRelativeName() : '',
        ]);
        return $view
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow')
            ->withHeader('Referrer-Policy', 'no-referrer');
    }

    /** The customer pressed the "yes, copies to my relative" button; anything else is no. */
    private static function saidYes(Request $request): bool
    {
        $body = $request->getParsedBody();
        return is_array($body) && '1' === ($body['share_with_relative'] ?? '');
    }
}
