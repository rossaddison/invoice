<?php

declare(strict_types=1);

namespace App\Auth\Controller;

use App\Auth\AuthService;
use App\Auth\Form\HomeCareSignupForm;
use App\Auth\HomeCareAreaPlaceholder;
use App\Auth\HomeCareHouseDecision;
use App\Auth\HomeCareSignupEmailService;
use App\Auth\SignupLanguage;
use App\Auth\Trait\ClassList;
use App\Auth\Trait\TurnstileVerification;
use App\Infrastructure\Persistence\CategorySecondary\CategorySecondary;
use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\HomeCarePendingSignup\HomeCarePendingSignup;
use App\Infrastructure\Persistence\Identity\Identity;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\InvItem\InvItem;
use App\Infrastructure\Persistence\Payment\Payment;
use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Infrastructure\Persistence\Unit\Unit;
use App\Infrastructure\Persistence\User\User;
use App\Infrastructure\Persistence\UserClient\UserClient;
use App\Infrastructure\Persistence\UserInv\UserInv;
use App\Invoice\AppConstants;
use App\Invoice\Enum\ServiceType;
use App\Invoice\Inv\InvForm;
use App\Invoice\InvItem\IiAddProductDeps;
use App\Invoice\Setting\SettingRepository as sR;
use App\Invoice\UserClient\UserClientRepository as UCR;
use App\Invoice\UserInv\UserInvRepository as UIR;
use App\Service\ClientIpResolver;
use App\Service\WebControllerService;
use App\User\UserRepository as UR;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Method;
use Yiisoft\Rbac\Manager;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\FastRoute\UrlGenerator;
use Yiisoft\Router\HydratorAttribute\RouteArgument;
use Yiisoft\Security\TokenMask;
use Yiisoft\Translator\TranslatorInterface as Translator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Public HomeCare-specific signup flow, separate from the generic
 * `SignupController`. Always creates and assigns a Client — unlike the
 * generic flow, it does not consult `signup_automatically_assign_client`.
 * On confirmation-link click, resolves/creates the street (Family) and
 * house (Dwelling) from the pending signup's free-text street/building-
 * number fields, links the Dwelling onto the new Client via
 * Client::setDwellingId(), raises the first invoice against the one shared
 * "HomeCare Service" catalog Product (ProductService::findOrCreateHomeCareServiceProduct()
 * — house identity no longer lives on Product), and either records it paid
 * (cash) or leaves it sent/unpaid, so the existing
 * HomeCareCleaningEligibilityService can pick it up deterministically.
 */
final class HomeCareSignupController
{
    use ClassList;
    use TurnstileVerification;

    public const string EMAIL_VERIFICATION_TOKEN = 'homecare-email-verification';

    /** How long the emailed confirmation link stays valid, counted from when the Token was created. */
    private const int TOKEN_LIFETIME_SECONDS = 3600;

    public function __construct(
        private readonly Manager $manager,
        private readonly AuthService $authService,
        private readonly WebControllerService $webService,
        private WebViewRenderer $webViewRenderer,
        private readonly HomeCareSignupEmailService $emailService,
        private readonly sR $sR,
        private readonly Translator $translator,
        private readonly UrlGenerator $urlGenerator,
        private readonly ClientIpResolver $clientIp,
    ) {
        $this->webViewRenderer = $webViewRenderer->withControllerName('homecaresignup');
    }

    public function signup(
        Request $request,
        CurrentRoute $currentRoute,
        FormHydrator $formHydrator,
        HomeCareSignupForm $signupForm,
        HomeCareSignupDeps $d,
    ): Response {
        if (!$this->authService->isGuest() || $this->sR->getSetting('stop_homecare_signing_up') === '1') {
            return $this->webService->getRedirectResponse('site/index');
        }

        if ($request->getMethod() === 'POST') {
            $body = (array) $request->getParsedBody();
            $remoteIp = $this->clientIp->resolve($request) ?? '';
            if (!$this->verifyTurnstileRequired((string) ($body['cf-turnstile-response'] ?? ''), $remoteIp)) {
                return $this->webService->getRedirectResponse('site/signupfailed');
            }
        }

        $redirect = null;
        if ($formHydrator->populateFromPostAndValidate($signupForm, $request)) {
            $user = $signupForm->signup();
            $userId = $user->reqId();
            if ($userId > 0) {
                $this->emailService->savePendingSignup($userId, $signupForm, $d);
                $redirect = $this->emailService->processSendSignupEmail($user, $currentRoute, $d);
            }
            $redirect = $redirect ?? $this->webService->getRedirectResponse('site/signupsuccess');
        }

        $errors = $signupForm->isValidated()
            ? $signupForm->getValidationResult()->getErrorMessagesIndexedByProperty()
            : [];
        $categorySecondaryOptions = [
            HomeCareSignupForm::NEW_AREA_SECONDARY_CATEGORY_ID =>
                $this->translator->translate('homecare.signup.category.new.area'),
        ] + $d->csR->optionsDataCategorySecondaries();
        return $redirect ?? $this->webViewRenderer->render('homecaresignup', [
            'class' => $this->classList(),
            'formModel' => $signupForm,
            'errors' => $errors,
            'allowedPrices' => HomeCareSignupForm::ALLOWED_PRICES,
            'categorySecondaryOptions' => $categorySecondaryOptions,
            'serviceOptions' => $signupForm->serviceOptions(),
            'turnstileSiteKey' => $this->sR->getSetting('turnstile_site_key'),
        ]);
    }

    public function confirm(
        #[RouteArgument('language')]
        string $language,
        #[RouteArgument('token')]
        string $tokenMasked,
        #[RouteArgument('tokenType')]
        string $tokenType,
        FormHydrator $formHydrator,
        HomeCareSignupConfirmDeps $d,
        Request $request,
        CurrentRoute $currentRoute,
    ): Response {
        // Opening the emailed link (GET) only shows a button. The one-time token is used up, and the
        // account provisioned, by the POST: a mail scanner that fetches the URL cannot do either.
        if ($request->getMethod() !== Method::POST) {
            return $this->webViewRenderer->withControllerName('site')->render('signupconfirm', [
                'actionPath' => $request->getUri()->getPath(),
            ]);
        }

        // the routes sit under /{_language}; the generator must be told which one when it builds the QR link
        $locale = $currentRoute->getArgument('_language') ?? 'en';

        return $this->provisionConfirmedSignup($language, $tokenMasked, $tokenType, $formHydrator, $d, $locale);
    }

    /**
     * The POST of the confirm button: spends the token, activates the account, and provisions the client,
     * the first invoice and the QR code.
     */
    private function provisionConfirmedSignup(
        string $language,
        string $tokenMasked,
        string $tokenType,
        FormHydrator $formHydrator,
        HomeCareSignupConfirmDeps $d,
        string $locale,
    ): Response {
        $resolved = $this->resolveAndActivateSignup($tokenMasked, $tokenType, $d);
        if ($resolved instanceof Response) {
            return $resolved;
        }
        ['identity' => $identity, 'userId' => $userId, 'pending' => $pending, 'userInv' => $userInv] = $resolved;
        // The link's language segment is rewritable by whoever holds the link; see SignupLanguage.
        $language = SignupLanguage::resolve($language, $userInv->getLanguage(), $this->sR->localeLanguageArray());

        $finished = $this->resolveDwellingAndProvisionInvoice(
            $identity,
            $userId,
            $language,
            $pending,
            $userInv,
            $formHydrator,
            $d,
        );
        if ($finished instanceof Response) {
            return $finished;
        }
        ['client' => $client, 'invId' => $invId] = $finished;

        $paidNow = false;
        if ($pending->getPaymentOption() === HomeCareSignupForm::PAYMENT_HAVE_PAID_CASH) {
            $paidNow = $this->recordCashPayment($invId, $d);
        }

        // Always provision the QR code, regardless of payment state — it's
        // ready to print immediately, even though scanning it won't
        // generate anything until HomeCareCleaningEligibilityService sees a
        // paid invoice with a Service-type item on file.
        $token = $d->clientService->getOrCreateQrToken($client);
        $scanUrl = $this->urlGenerator->generateAbsolute(
            'public/homecare-scan',
            ['_language' => $locale, 'token' => $token],
        );
        $qrDataUri = $d->clientService->renderQrDataUri($scanUrl);

        return $this->renderConfirmed($paidNow ? 'paid' : 'unpaid', $qrDataUri);
    }

    /**
     * Unmasks/parses the token and resolves the identity it belongs to.
     * Split out of resolveAndActivateSignup() purely to keep each method's
     * return count within SonarQube's limit (S1142) — the two failure
     * branches here both redirect to site/index and happen before any
     * pending-signup/token side effects, so merging them costs nothing.
     *
     * @return Response|array{identity: Identity, userId: int, tokenWithoutTimestamp: string, timestamp: string}
     */
    private function resolveIdentityFromToken(
        string $tokenMasked,
        string $tokenType,
        HomeCareSignupConfirmDeps $d,
    ): Response|array {
        $unMaskedToken = TokenMask::remove($tokenMasked);
        $positionFromUnderscore = strrpos($unMaskedToken, '_');
        $timestamp = $positionFromUnderscore !== false
            ? substr($unMaskedToken, $positionFromUnderscore + 1)
            : null;
        $tokenWithoutTimestamp = $timestamp !== null
            ? substr($unMaskedToken, 0, -(strlen($timestamp) + 1))
            : null;
        $identity = $tokenWithoutTimestamp !== null
            ? $d->tR->findIdentityByToken($tokenWithoutTimestamp, $tokenType)
            : null;
        $userId = $identity?->getUser()?->reqId();

        if ($timestamp === null || $tokenWithoutTimestamp === null || $identity === null || $userId === null) {
            return $this->webService->getRedirectResponse('site/index');
        }

        return [
            'identity' => $identity,
            'userId' => $userId,
            'tokenWithoutTimestamp' => $tokenWithoutTimestamp,
            'timestamp' => $timestamp,
        ];
    }

    /**
     * Reads/deletes the pending signup, invalidates the confirmation token,
     * checks expiry, and activates the UserInv — in that exact order, since
     * the pending-delete and token-invalidate side effects must happen
     * before the expiry check regardless of outcome (mirrors the original
     * unsplit method's ordering).
     *
     * @return Response|array{pending: HomeCarePendingSignup, userInv: UserInv}
     */
    private function activateSignupAccount(
        int $userId,
        string $tokenWithoutTimestamp,
        string $tokenType,
        HomeCareSignupConfirmDeps $d,
    ): Response|array {
        // Read once and delete immediately, mirroring how the token itself
        // is invalidated after use — no stale pending rows can linger.
        $pending = $d->pendingR->repoByUserIdquery($userId);
        if ($pending !== null) {
            $d->pendingR->delete($pending);
        }

        $tokenEntity = $d->tR->findTokenByTokenAndType($tokenWithoutTimestamp, $tokenType);
        if ($tokenEntity !== null) {
            $tokenEntity->setToken('already_used_token_' . (string) time());
            $d->tR->save($tokenEntity);
        }

        // Expiry comes from when the server issued the token, never from the timestamp suffix in the
        // link, which anyone holding the link can rewrite. A token that cannot be found again is
        // treated as expired.
        if ($pending === null || $tokenEntity === null
            || $tokenEntity->getCreatedAt()->getTimestamp() + self::TOKEN_LIFETIME_SECONDS < time()) {
            return $this->renderConfirmed('expired');
        }

        $userInv = $d->uiR->repoUserInvUserIdquery($userId);
        if ($userInv === null) {
            return $this->webService->getRedirectResponse('site/index');
        }
        $userInv->setActive(true);
        $d->uiR->save($userInv);

        return ['pending' => $pending, 'userInv' => $userInv];
    }

    /**
     * @return Response|array{identity: Identity, userId: int, pending: HomeCarePendingSignup, userInv: UserInv}
     */
    private function resolveAndActivateSignup(
        string $tokenMasked,
        string $tokenType,
        HomeCareSignupConfirmDeps $d,
    ): Response|array {
        $tokenResult = $this->resolveIdentityFromToken($tokenMasked, $tokenType, $d);
        if ($tokenResult instanceof Response) {
            return $tokenResult;
        }
        $accountResult = $this->activateSignupAccount(
            $tokenResult['userId'],
            $tokenResult['tokenWithoutTimestamp'],
            $tokenType,
            $d,
        );
        if ($accountResult instanceof Response) {
            return $accountResult;
        }
        return [
            'identity' => $tokenResult['identity'],
            'userId' => $tokenResult['userId'],
            'pending' => $accountResult['pending'],
            'userInv' => $accountResult['userInv'],
        ];
    }

    /**
     * Resolves (and possibly creates) the CategorySecondary, then the
     * Family, then the Dwelling (house number under that street), then the
     * TaxRate/Unit — in that exact order, since resolveSecondaryCategoryId()
     * may create a new CategorySecondary row as a side effect that must
     * happen regardless of whether TaxRate/Unit later turn out to be
     * missing (mirrors the original unsplit ordering).
     *
     * HomeCareSignupForm's street/building-number fields stay free text —
     * this resolves them against existing Family/Dwelling rows (or creates
     * new ones) rather than requiring the customer to pick from a
     * pre-populated list. Called before createClient() (unlike the old
     * single-Product flow, which ran this from inside provisionInvoice(),
     * after the Client already existed) so the resolved Dwelling can be set
     * on the Client at creation time via Client::setDwellingId().
     *
     * @return Response|array{dwelling: Dwelling, taxRate: TaxRate, unit: Unit}
     */
    private function resolveDwellingForSignup(HomeCarePendingSignup $pending, HomeCareSignupConfirmDeps $d): Response|array
    {
        $categorySecondaryId = $this->resolveSecondaryCategoryId($pending, $d);
        if ($categorySecondaryId === null) {
            return $this->renderConfirmed('setup_incomplete');
        }
        $family = $d->familyService->findOrCreateByStreetName($pending->getStreet(), $categorySecondaryId);
        $dwelling = $d->dwellingService->findOrCreateDwelling($family->reqId(), $pending->getBuildingNumber());
        $taxRate = $d->trR->repoFirstByIdQuery();
        $unit = $d->unR->repoFirstByIdQuery();
        if ($taxRate === null || $unit === null) {
            return $this->renderConfirmed('setup_incomplete');
        }
        return ['dwelling' => $dwelling, 'taxRate' => $taxRate, 'unit' => $unit];
    }

    /**
     * Resolves the Dwelling, creates and links the Client, and provisions
     * the first invoice — split out of confirm() purely to keep its own
     * return count within SonarQube's limit (S1142), following the same
     * pattern already used for resolveIdentityFromToken()/
     * resolveAndActivateSignup(): each failure branch here happens before
     * any side effect the other doesn't already account for, so merging
     * them into one guard in the caller costs nothing.
     *
     * @return Response|array{client: Client, invId: int}
     */
    private function resolveDwellingAndProvisionInvoice(
        Identity $identity,
        int $userId,
        string $language,
        HomeCarePendingSignup $pending,
        UserInv $userInv,
        FormHydrator $formHydrator,
        HomeCareSignupConfirmDeps $d,
    ): Response|array {
        $dwellingResult = $this->resolveDwellingForSignup($pending, $d);
        if ($dwellingResult instanceof Response) {
            return $dwellingResult;
        }
        ['dwelling' => $dwelling, 'taxRate' => $taxRate, 'unit' => $unit] = $dwellingResult;

        $email = $identity->getUser()?->getEmail() ?? '';
        // a house the run-sheet import already made a client for is joined, not given a second client
        $decision = $d->houseClient->decide($dwelling->reqId(), $email);
        $taken = $this->stopIfHouseTaken($decision, $userInv, $d);
        if ($taken !== null) {
            return $taken;
        }
        $existing = $decision->client;
        $client = null !== $existing
            ? $d->houseClient->adopt(
                $existing,
                $email,
                $language,
                $pending->getClientName(),
                $pending->getClientSurname(),
                $pending->getStreet(),
                $pending->getBuildingNumber(),
            )
            : $this->createClient($email, $language, $pending, $dwelling, $d);
        $clientId = $client->reqId();
        $this->linkUserClient($userId, $clientId, $d);
        $this->assignSignupRole($userId, $userInv->reqId(), $d);
        if (null !== $existing) {
            // its invoices were made for the importing user; a guest can only open an invoice that is theirs
            $d->ownerRepair->giveClientRecordsToOwner($clientId);
        }

        // The sign-up's own first invoice is made as ever, whether the client is new or joined: it is for the next clean,
        // and an "I have already paid cash" choice is recorded against it as a new cash payment.
        $provisioned = $this->provisionInvoice($clientId, $dwelling, $taxRate, $unit, $pending, $formHydrator, $d);
        return $provisioned instanceof Response ? $provisioned : ['client' => $client, 'invId' => $provisioned];
    }

    /**
     * A house that cannot be given to this account (it has several clients, or its client already has a user or a
     * different email) needs staff. The account was activated a moment ago; it is switched off again so it is not a
     * working login with no client, and the resident is told to get in touch.
     */
    private function stopIfHouseTaken(HomeCareHouseDecision $decision, UserInv $userInv, HomeCareSignupConfirmDeps $d): ?Response
    {
        if (!$decision->isTaken()) {
            return null;
        }
        $userInv->setActive(false);
        $d->uiR->save($userInv);
        return $this->renderConfirmed('house_taken');
    }

    /**
     * Every HomeCare invoice line now references the one shared "HomeCare
     * Service" catalog Product (ProductService::findOrCreateHomeCareServiceProduct())
     * instead of a Product created per house — house identity lives on
     * Dwelling, resolved earlier in resolveDwellingForSignup() and already
     * linked onto the Client by the time this runs.
     */
    private function provisionInvoice(
        int $clientId,
        Dwelling $dwelling,
        TaxRate $taxRate,
        Unit $unit,
        HomeCarePendingSignup $pending,
        FormHydrator $formHydrator,
        HomeCareSignupConfirmDeps $d,
    ): Response|int {
        $product = $d->productService->findOrCreateHomeCareServiceProduct(
            $dwelling->reqFamilyId(),
            $taxRate->reqId(),
            $unit->reqId(),
        );

        $invId = $this->createInvoice($clientId, $product->reqId(), $taxRate->reqId(), $unit->reqId(), $pending, $formHydrator, $d);
        if ($invId <= 0) {
            return $this->renderConfirmed('setup_incomplete');
        }
        $d->productClientService->syncFromInvItems($clientId, [$product->reqId()]);
        $d->invRecalculator->recalculate($invId);

        return $invId;
    }

    /**
     * Resolves the pending signup's chosen secondary category to a concrete
     * CategorySecondary id. When the customer picked
     * `NEW_AREA_SECONDARY_CATEGORY_ID` (no existing option matched their
     * area), uses the placeholder CategorySecondary that already holds a street
     * of that name (so a second resident of the same house meets the first), or
     * else auto-creates one — named `not_set_yet_<timestamp>` so it's
     * unmistakably a placeholder — under the lowest-id CategoryPrimary, for
     * staff to file and rename later.
     * Returns null only if there is no CategoryPrimary at all to file it
     * under (unconfigured install), signalling the caller to bail out.
     */
    private function resolveSecondaryCategoryId(HomeCarePendingSignup $pending, HomeCareSignupConfirmDeps $d): ?int
    {
        $categorySecondaryId = $pending->getSecondaryCategoryId();
        if ($categorySecondaryId !== HomeCareSignupForm::NEW_AREA_SECONDARY_CATEGORY_ID) {
            return $categorySecondaryId;
        }
        return $d->areaPlaceholder->existingFor($pending->getStreet()) ?? $this->createPlaceholderArea($d);
    }

    /**
     * A new "not set yet" placeholder area under the lowest-id CategoryPrimary, or null when there is no CategoryPrimary at all
     * to file it under (an unconfigured install).
     */
    private function createPlaceholderArea(HomeCareSignupConfirmDeps $d): ?int
    {
        $categoryPrimary = $d->cpR->repoFirstByIdQuery();
        if ($categoryPrimary === null) {
            return null;
        }
        $categorySecondary = new CategorySecondary();
        $d->categorySecondaryService->saveCategorySecondary($categorySecondary, [
            'category_primary_id' => (string) $categoryPrimary->reqId(),
            'name' => HomeCareAreaPlaceholder::NAME_PREFIX . time(),
        ]);
        return $categorySecondary->reqId();
    }

    /**
     * client_address_1/client_building_number stay populated from the pending signup's free text — kept
     * as a snapshot for PDF/UBL bill-to backward compatibility, same snapshot philosophy this codebase
     * already trusts for InvItem.name from Product.name — alongside the new, authoritative dwelling_id
     * link.
     */
    private function createClient(
        string $email,
        string $language,
        HomeCarePendingSignup $pending,
        Dwelling $dwelling,
        HomeCareSignupConfirmDeps $d,
    ): Client {
        $client = new Client();
        $client->setClientActive(true);
        $client->setClientEmail($email);
        $client->setClientLanguage($language);
        $client->setClientName($pending->getClientName());
        $client->setClientSurname($pending->getClientSurname());
        $client->setClientAddress1($pending->getStreet());
        $client->setClientBuildingNumber($pending->getBuildingNumber());
        $client->setDwellingId($dwelling->reqId());
        $d->cR->save($client);
        return $client;
    }

    private function linkUserClient(int $userId, int $clientId, HomeCareSignupConfirmDeps $d): void
    {
        $userClient = new UserClient();
        $userClient->setUserId($userId);
        $userClient->setClientId($clientId);
        $d->ucR->save($userClient);
    }

    private function assignSignupRole(int $userId, int $userInvId, HomeCareSignupConfirmDeps $d): void
    {
        if ($userId <= 0) {
            return;
        }
        $this->manager->revokeAll((string) $userId);
        $this->manager->assign(
            $userId > 1 ? AppConstants::ROLE_OBSERVER : AppConstants::ROLE_ADMIN,
            (string) $userId,
        );
        $d->urlR->upsert($userInvId, $userId);
    }

    private function createInvoice(
        int $clientId,
        int $productId,
        int $taxRateId,
        int $unitId,
        HomeCarePendingSignup $pending,
        FormHydrator $formHydrator,
        HomeCareSignupConfirmDeps $d,
    ): int {
        $user = $this->activeUser($clientId, $d->uR, $d->ucR, $d->uiR);
        if ($user === null) {
            return 0;
        }
        $groupId = (int) $d->sR->getSetting('default_invoice_group');
        $invoiceBody = [
            'client_id' => $clientId,
            'group_id' => $groupId,
            'status_id' => 2,
            // The sign-up supplies the service the day it is raised. Without a tax point saveInv() leaves the one
            // Inv's constructor invents (2024-01-01) when the client's VAT id is an empty string.
            'date_tax_point' => (new \DateTimeImmutable('now'))->format('Y-m-d'),
            'discount_amount' => 0.00,
            'password' => '',
            'terms' => '',
            'note' => '',
        ];
        $inv = new Inv();
        $form = new InvForm();
        $invId = 0;
        $d->invService->withTransaction(
            function () use (
                $user,
                $inv,
                $invoiceBody,
                $form,
                $formHydrator,
                $d,
                $productId,
                $taxRateId,
                $unitId,
                $pending,
                &$invId
            ): void {
                if (!$formHydrator->populateAndValidate($form, $invoiceBody)) {
                    return;
                }
                $saved = $d->invService->saveInv($user, $inv, $invoiceBody, $d->sR, $d->gR);
                if (!$saved->hasIdentity()) {
                    return;
                }
                // Fresh invoices only get status/number correctly from
                // saveInv() when 'mark_invoices_sent_copy' happens to be on;
                // this flow's invoices must always be sent, deterministically.
                $saved->setStatusId(2);
                if (strlen($saved->getNumber() ?? '') === 0) {
                    $saved->setNumber((string) $d->gR->generateNumber($invoiceBody['group_id'], true));
                }
                // Inv's constructor makes its InvAmount without the link back to the invoice. Here the invoice is
                // recalculated in the same request, so that unlinked amount is still the one the ORM holds and saving
                // it fails ("invAmount.inv can not be null"). On every other path the amount is reloaded first.
                $saved->getInvAmount()->setInv($saved);
                $d->iR->save($saved);
                $invId = $saved->reqId();

                $invItem = new InvItem();
                $iiaDeps = new IiAddProductDeps($d->pR, $d->trR, $d->iias, $d->iiaR, $d->sR, $d->unR);
                $itemBody = [
                    'tax_rate_id' => $taxRateId,
                    'product_id' => $productId,
                    'quantity' => 1.00,
                    'price' => $pending->getPrice(),
                    'discount_amount' => 0.00,
                    'product_unit_id' => $unitId,
                ];
                // the line stays on the shared HomeCare Service product; the service the customer
                // chose (if any) is what the line says it is for
                $service = ServiceType::tryFrom($pending->getService());
                if (null !== $service) {
                    $itemBody['description'] = $service->productName();
                }
                $d->invItemService->addInvItemProduct($invItem, $itemBody, (string) $invId, $iiaDeps);
            }
        );
        return $invId;
    }

    private function recordCashPayment(int $invId, HomeCareSignupConfirmDeps $d): bool
    {
        $cashMethod = $d->pmR->repoPaymentMethodByNameQuery('Cash');
        $invWithAmount = $d->iR->repoInvLoadInvAmountquery($invId);
        $total = $invWithAmount?->getInvAmount()?->getTotal();
        if ($cashMethod === null || $total === null || $total <= 0.00) {
            return false;
        }
        $payment = new Payment();
        $d->paymentService->savePayment($payment, [
            'inv_id' => $invId,
            'payment_method_id' => $cashMethod->reqId(),
            'payment_date' => (new \DateTimeImmutable('now'))->format('Y-m-d'),
            'amount' => $total,
            'note' => 'HomeCare signup — paid cash',
        ]);
        // The invoice list reads paid and balance from the invoice amount, which only a recalculation updates from the
        // payments: without this the invoice was Paid with 0.00 paid and the whole total still owing until someone opened it.
        $d->invRecalculator->recalculate($invId);
        $invEntity = $d->iR->repoInvUnLoadedquery($invId);
        if ($invEntity !== null) {
            $invEntity->setStatusId(4);
            // the invoice says how it was paid: Cash, not the default method it was raised with
            $invEntity->setPaymentMethod($cashMethod->reqId());
            $d->iR->save($invEntity);
        }
        return true;
    }

    private function renderConfirmed(string $outcome, ?string $qrDataUri = null): Response
    {
        return $this->webViewRenderer->render('homecaresignup_confirmed', [
            'outcome' => $outcome,
            'qrDataUri' => $qrDataUri,
        ]);
    }

    /**
     * Duplicated from InvController/QuoteController by design — a small,
     * self-contained "does this client have exactly one active user
     * account" check with no shared base class between the three
     * controllers to hang it off.
     */
    private function activeUser(int $client_id, UR $uR, UCR $ucR, UIR $uiR): ?User
    {
        $user_client = $ucR->repoUserquery($client_id);
        if (null !== $user_client) {
            $user_client_count = $ucR->repoUserquerycount($client_id);
            if ($user_client_count == 1) {
                $user_id = $user_client->reqUserId();
                $user = $uR->findById($user_id);
                $user_inv = $uiR->repoUserInvUserIdquery($user_id);
                if (null !== $user_inv && $user_inv->getActive()) {
                    return $user;
                }
            }
        }
        return null;
    }
}
