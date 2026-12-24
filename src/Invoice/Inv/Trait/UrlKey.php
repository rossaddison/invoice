<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Trait;

use App\Infrastructure\Persistence\{Inv\Inv, InvItem\InvItem, UserInv\UserInv};
use App\Invoice\Helpers\PublicDocumentAssetHelper;
use App\Invoice\{
    Inv\InvUrlKeyRepoDeps,
    Inv\InvUrlKeyUserDeps,
};
use Yiisoft\{
    Router\HydratorAttribute\RouteArgument, User\CurrentUser,
};
use Psr\Http\Message\ResponseInterface as Response;

trait UrlKey
{
    public function urlKey(
        #[RouteArgument('url_key')]
        string $urlKey,
        #[RouteArgument('gateway')]
        string $clientChosenGateway,
        #[RouteArgument('_language')]
        string $_language,
        CurrentUser $currentUser,
        InvUrlKeyRepoDeps $repos,
        InvUrlKeyUserDeps $ud,
    ): Response {
        // if the current user is a guest it will return a null value
        if ($urlKey === '' || $currentUser->isGuest() || $clientChosenGateway === ''
                || ($repos->iR->repoUrlKeyGuestCount($urlKey) < 1 && !$currentUser->isGuest())) {
            return $this->webService->getNotFoundResponse();
        }
        $inv = $repos->iR->repoUrlKeyGuestLoaded($urlKey);
        if (!($inv instanceof Inv)) {
            $this->flashMessage(
                'danger',
                $this->translator->translate('not.found')
            );
            return $this->webService->getNotFoundResponse();
        }
        return $this->renderUrlKey($inv, $urlKey, $clientChosenGateway, $_language, $repos, $ud);
    }

    /**
     * The page behind an invoice link sent by WhatsApp or SMS: no login, the unguessable url_key is the
     * credential. The customer's name and phone are masked (see Invoice_Web). It never writes: a link preview
     * fetched by the messaging app opens it too, so it must not mark the invoice viewed or change the session.
     */
    public function publicUrlKey(
        #[RouteArgument('url_key')]
        string $urlKey,
        #[RouteArgument('_language')]
        string $_language,
        InvUrlKeyRepoDeps $repos,
        InvUrlKeyUserDeps $ud,
    ): Response {
        $inv = $urlKey === '' ? null : $repos->iR->repoUrlKeyGuestLoaded($urlKey);
        if (!($inv instanceof Inv)) {
            return $this->webService->getNotFoundResponse();
        }
        return $this->renderUrlKey($inv, $urlKey, '', $_language, $repos, $ud, true)
            // the key is in the address: keep it out of caches, search engines and Referer headers
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow')
            ->withHeader('Referrer-Policy', 'no-referrer');
    }
    /**
     * The details shown on the public link are the business's, i.e. the user who issued the invoice. Signed in:
     * the customer's own allocated user.
     */
    private function urlKeyUserId(Inv $inv, int $clientId, bool $public, InvUrlKeyUserDeps $ud): int
    {
        if ($public) {
            return $inv->reqUserId();
        }
        return $this->activeUser($clientId, $ud->uR, $ud->ucR, $ud->uiR)?->reqId() ?? 0;
    }

    private function openForSignedInCustomer(int $invId, InvUrlKeyRepoDeps $repos): void
    {
        $this->session->set('inv_id', $invId);
        if ($repos->itrR->repoCount($invId) === 0) { // LooseEqualityComparison
            $this->flashMessage(
                'warning',
                $this->translator->translate('tax.rate.active.not')
            );
        }
    }

    private function flashUnlessPublic(bool $public, string $type, string $translationKey): void
    {
        if (!$public) {
            $this->flashMessage($type, $this->translator->translate($translationKey));
        }
    }

    /**
     * Mark the invoice as viewed and check whether it should be marked as read only according to the
     * read only toggle setting, then save it.
     */
    private function recordCustomerView(
        Inv $inv,
        int $userId,
        UserInv $userInv,
        InvUrlKeyRepoDeps $repos,
        InvUrlKeyUserDeps $ud,
    ): void {
        if ($ud->uiR->repoUserInvUserIdcount($userId) === 1
                && $userInv->getType() !== 1 && $inv->reqStatusId() === 2) {
            $this->sR->invoiceMarkViewed($inv->reqId(), $repos->iR);
        }
        $repos->iR->save($inv);
    }

    private function renderUrlKey(
        Inv $inv,
        string $urlKey,
        string $clientChosenGateway,
        string $_language,
        InvUrlKeyRepoDeps $repos,
        InvUrlKeyUserDeps $ud,
        bool $public = false,
    ): Response {
        $inv_id = $inv->reqId();
        if (!$public) {
            $this->openForSignedInCustomer($inv_id, $repos);
        }
        $client_id = $inv->reqClientId();
        // Public link: the details shown are the business's, i.e. the user who issued the invoice. Signed in:
        // the customer's own allocated user, as before.
        $user_id = $this->urlKeyUserId($inv, $client_id, $public, $ud);
        $user_inv = $user_id > 0 ? $ud->uiR->repoUserInvUserIdquery($user_id) : null;
        if ($user_id <= 0 || $user_inv === null || !$user_inv->getActive()) {
            $this->flashUnlessPublic($public, 'danger', 'client.not.allocated.to.user');
            return $this->webService->getNotFoundResponse();
        }
        if (!$public) {
            $this->recordCustomerView($inv, $user_id, $user_inv, $repos, $ud);
        }
        $payment_method = $inv->getPaymentMethod() !== 0 ?
            $ud->pmR->repoPaymentMethodquery(
                (int) $inv->getPaymentMethod()
            ) : null;
        $custom_fields = [
            'invoice' => $repos->cfR->repoTablequery('inv_custom'),
            'client' => $repos->cfR->repoTablequery('client_custom'),
        ];
        $attachments = $this->viewPartialInvAttachments(
            $_language,
            $urlKey,
            $client_id,
            $ud->upR
        );
        $inv_amount = ((
            $repos->iaR->repoInvAmountCount($inv_id) > 0
        ) ?
                $repos->iaR->repoInvquery($inv_id) : null);
        if ($inv_amount === null) {
            $this->flashUnlessPublic($public, 'warning', 'amount.no');
            return $this->webService->getNotFoundResponse();
        }
        $is_overdue = (
            $inv_amount->getBalance() > 0
                && $inv->getDateDue()
                    < (new \DateTimeImmutable('now'))
        );
        $parameters = [
            'renderTemplate' =>
                $this->webViewRenderer->renderPartialAsString(
                    '//invoice/template/invoice/public/'
                        . ($this->sR->getSetting(
                            'public_invoice_template'
                        )
                                ?: 'Invoice_Web'),
                    array_merge([
                'alert' => $this->alert(),
                'aliases' => $this->sR->getImg(),
                'attachments' => $attachments,
                'balance' =>
                    ($inv_amount->getTotal() ?? 0.00) -
                        ($inv_amount->getPaid() ?? 0.00),
                // Gateway that the paying user has selected
                'client_chosen_gateway' =>
                    $clientChosenGateway,
                'client' => $inv->getClient(),
                'custom_fields' => $custom_fields,
                'inv' => $inv,
                'inv_amount' => $inv_amount,
                'inv_tax_rates' => ($inv_id > 0)
                    && $repos->itrR->repoCount($inv_id) > 0 ?
                        $repos->itrR->repoInvquery($inv_id) : [],
                'inv_url_key' => $urlKey,
                'iiaR' => $repos->iiaR,
                'aciiR' => $ud->aciiR,
                'is_overdue' => $is_overdue,
                // a logged-in customer sees their own details in full; the public link masks them
                'maskPersonalData' => $public,
                'items' => ($inv_id > 0) ?
                    $repos->iiR->repoInvquery($inv_id) :
                        new InvItem(),
                '_language' => $_language,
                'payment_method' => $payment_method,
                'paymentTermsArray' =>
                    $this->sR->getPaymentTermArray(
                        $this->translator
                    ),
                'userInv' =>
                    $ud->uiR->repoUserInvUserIdcount($user_id)
                        > 0 ? $ud->uiR->repoUserInvUserIdquery(
                            $user_id
                        ) : null,
            ], PublicDocumentAssetHelper::resolve($ud->assetManager, $ud->aliases))
                ),
        ];
        return $this->webViewRenderer->render('url_key',
            $parameters);
    }
}
