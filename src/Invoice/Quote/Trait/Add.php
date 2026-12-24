<?php

declare(strict_types=1);

namespace App\Invoice\Quote\Trait;

use App\Infrastructure\Persistence\{
    Quote\Quote, QuoteAmount\QuoteAmount, User\User
};
use App\Invoice\{
    Group\GroupRepository as GR,
    Quote\QuoteAddDeps,
    Quote\QuoteForm,
    TaxRate\TaxRateRepository as TRR,
    UserClient\UserClientRepository as UCR,
    UserInv\UserInvRepository as UIR,
};
use App\User\UserRepository as UR;
use App\Widget\Bootstrap5ModalQuote;
use Yiisoft\{
    FormModel\FormHydrator,
    Http\Method,
    Json\Json,
    Router\HydratorAttribute\RouteArgument,
};
use Psr\{
    Http\Message\ResponseInterface as Response,
    Http\Message\ServerRequestInterface as Request,
};

trait Add
{
    public function add(
        Request $request,
        #[RouteArgument('origin')]
        string $origin,
        FormHydrator $formHydrator,
        QuoteAddDeps $d,
    ): Response {
        $quote = new Quote();
        $errors = [];
        $form = new QuoteForm();
        $bootstrap5ModalQuote = new Bootstrap5ModalQuote(
            $this->translator,
            $this->webViewRenderer,
            $d->clientRepository,
            $d->gR,
            $this->sR,
            $d->ucR,
            $form,
        );

        // A quote can originate and be added from the following pages:
        // 1. Main Menu e.g /invoice
        // 2. Client Menu e.g. /invoice/client/view/25
        // 3. Quote Menu e.g. /invoice/quote
        // 4. Dashboard e.g. /invoice/dashboard
        // Use the RouteArgument's origin argument to return to correct origin
        if ($request->getMethod() === Method::POST) {
            if ($formHydrator->populateFromPostAndValidate($form, $request)) {
                $response = $this->handleAddPost(
                    $request->getParsedBody() ?? [],
                    $quote,
                    $formHydrator,
                    $d
                );
                if (null !== $response) {
                    return $response;
                }
            }
            $errors = $form->getValidationResult()
                           ->getErrorMessagesIndexedByProperty();
        } // POST
        // show the form without a modal when using the main menu or dashboard
        // LooseEqualityComparison
        if ($origin === 'main' || $origin === 'dashboard') {
            // update the errors array with latest errors
            $bootstrap5ModalQuote->renderPartialLayoutWithFormAsString(
                $origin,
                $errors
            );
            // do not use the layout just get the formParameters
            $parameters = $bootstrap5ModalQuote->getFormParameters();
            /**
             * @psalm-suppress MixedArgumentTypeCoercion $parameters
             */
            return $this->webViewRenderer->render(
                'modal_add_quote_form',
                $parameters
            );
        }
        // show the form inside a modal when engaging with a view (quote or client origin)
        // LooseEqualityComparison
        $type = ($origin === 'quote') ? 'quote' : 'client';
        // WCAG 2.4.6/4.1.2: modal_layout.php now renders $title (see its
        // own @var docblock) -- this second, outer render of modal_layout
        // (wrapping the already-complete modal_layout HTML string that
        // renderPartialLayoutWithFormAsString() itself returns) was still
        // missing it, throwing an undefined-variable warning on every
        // "Add Quote" modal opened from a quote/client detail view (the
        // 'main'/'dashboard' branch above never hits this path at all).
        // getFormParameters() must be read after
        // renderPartialLayoutWithFormAsString() populates it, so the form
        // render happens first and its result is reused rather than
        // calling the (side-effectful) method a second time.
        $formHtml = $bootstrap5ModalQuote->renderPartialLayoutWithFormAsString(
            $origin,
            $errors
        );
        return $this->webViewRenderer->render('modal_layout', [
            // use type to id the quote\modal_layout.php eg.
            // ->options(['id' => 'modal-add-'.$type,
            'type' => $type,
            'title' => $bootstrap5ModalQuote->getFormParameters()['title'],
            'form' => $formHtml,
            'return_url_action' => 'add',
        ]);
    }

    /**
     * Data fed from quote.js->$(document).on('click',
     * '#quote_create_confirm', function () {
     */
    public function createConfirm(
        Request $request,
        FormHydrator $formHydrator,
        GR $gR,
        TRR $trR,
        UR $uR,
        UCR $ucR,
        UIR $uiR
    ): Response {
        $body = $request->getQueryParams();
        $ajax_body = [
            'inv_id' => null,
            'so_id' => 0,
            'client_id' => (int) $body['client_id'],
            'group_id' => (int) $body['quote_group_id'],
            'status_id' => 1,
            // Generate a number based on the GroupRepository Next id value
            // and not on a newly generated quote_id
            // if generate_quote_number_for_draft is set to 'yes' otherwise set
            // to empty string ie. nothing.
            // Note: Clients cannot see draft quotes
            'number' => $this->sR->getSetting('generate_quote_number_for_draft')
                === '1' ? $gR->generateNumber( // LooseEqualityComparison
                    (int) $body['quote_group_id'],
                    true
                ) : '',
            'discount_amount' => (float) 0,
            'discount_percent' => (float) 0,
            'url_key' => '',
            'password' => $body['quote_password'],
            'notes' => '',
        ];
        $unsuccessful =
            $this->translator->translate('quote.creation.unsuccessful');
        $quote = new Quote();
        $ajax_content = QuoteForm::show($quote);
        $successful = false;
        if ($formHydrator->populate($ajax_content, $ajax_body)
            && $ajax_content->isValid()) {
            $client_id = $ajax_body['client_id'];
            $user_client = $ucR->repoUserquery($client_id);
            // Ensure that the client has only one (paying) user account
            // otherwise reject this quote
            // Related logic: see UserClientRepository
            // function getNotAssignedToUser which ensures that only
            // clients that have   NOT   been assigned to a user account are
            // presented in the dropdown box for available clients
            // So this line is an extra measure to ensure that the invoice is
            // being made out to the correct payer
            // ie. not more than one user is associated with the client.
            $user_client_count = $ucR->repoUserquerycount($client_id);
            // LooseEqualityComparison
            if (null !== $user_client && $user_client_count === 1) {
                // Only one user account per client
                $user_id = $user_client->reqUserId();
                $user = $uR->findById($user_id);
                $user_inv = $uiR->repoUserInvUserIdquery($user_id);
                if (null !== $user_inv && $user_inv->getActive()) {
                    $this->performCreateConfirmSave($user, $quote, $ajax_body, $gR, $trR, $formHydrator);
                    $successful = true;
                }
                // In the event of the database being manually edited
                // (highly unlikely) present this warning anyway
            } elseif ($user_client_count > 1) {
                $this->flashMessage('warning', $this->translator->translate(
                    'user.inv.more.than.one.assigned'
                ));
            }
        }
        //return response to quote.js to reload page at location
        return $this->factory->createResponse(
            $successful
                ? Json::encode(['success' => 1])
                : Json::encode(['success' => 0, 'message' => $unsuccessful])
        );
    }

    private function handleAddPost(
        mixed $body,
        Quote $quote,
        FormHydrator $formHydrator,
        QuoteAddDeps $d,
    ): ?Response {
        if (!is_array($body)) {
            return null;
        }
        $client_id = (int) $body['client_id'];
        $client_fullname = '';
        $user_client = $d->ucR->repoUserquery($client_id);
        if (null !== $user_client && null !== $user_client->getClient()) {
            $client_fullname = ($user_client->getClient()?->getClientName() ?? '')
                . ' '
                . ($user_client->getClient()?->getClientSurname() ?? '');
        } else {
            $this->flashMessage(
                'danger',
                $d->clientRepository->repoClientquery($client_id)
                    ->getClientFullName() . ': '
                    . $this->translator->translate('user.client.no.account')
            );
        }
        $user = $this->activeUser($client_id, $d->uR, $d->ucR, $d->uiR);
        if (null === $user) {
            return null;
        }
        $saved_model = $this->quote_service->saveQuote($user, $quote, $body, $this->sR, $d->gR);
        $model_id = $saved_model->hasIdentity() ? $saved_model->reqId() : 0;
        if ($model_id > 0) {
            $this->defaultTaxes($quote, $d->trR, $formHydrator);
            $this->flashMessage(
                'info',
                $this->sR->getSetting('generate_quote_number_for_draft') === '1'
                    ? $this->translator->translate('generate.quote.number.for.draft') . '=>' . $this->translator->translate('yes')
                    : $this->translator->translate('generate.quote.number.for.draft') . '=>' . $this->translator->translate('no')
            );
            $this->flashMessage(
                'success',
                $this->translator->translate('record.successfully.created') . '➡️ ' . $client_fullname
            );
        }
        return $model_id > 0
            ? $this->webService->getRedirectResponse('quote/view', ['id' => $model_id])
            : null;
    }

    /** @param array<array-key, mixed> $ajax_body */
    private function performCreateConfirmSave(
        User $user,
        Quote $quote,
        array $ajax_body,
        GR $gR,
        TRR $trR,
        FormHydrator $formHydrator,
    ): void {
        $model_id = $this->quote_service->saveQuote($user, $quote, $ajax_body, $this->sR, $gR)->reqId();
        $this->quote_amount_service->initializeQuoteAmount(new QuoteAmount(), $model_id);
        $this->defaultTaxes($quote, $trR, $formHydrator);
        $this->flashMessage(
            'info',
            $this->sR->getSetting('generate_quote_number_for_draft') === '1'
                ? $this->translator->translate('generate.quote.number.for.draft') . '=>' . $this->translator->translate('yes')
                : $this->translator->translate('generate.quote.number.for.draft') . '=>' . $this->translator->translate('no')
        );
    }
}
