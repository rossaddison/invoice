<?php

declare(strict_types=1);

namespace App\Invoice;

use App\Auth\Permissions;
use App\Invoice\Traits\FlashMessage;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\CustomField\CustomFieldRepository;
use App\Invoice\CustomValue\CustomValueRepository;
use App\Invoice\CustomFieldProcessor;
use App\Invoice\DeliveryLocation\DeliveryLocationRepository;
use App\Invoice\Enum\BusinessType;
use App\Service\WebControllerService;
use App\User\UserService;
use Psr\Http\Message\ResponseInterface as Response;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

abstract class BaseController
{
    use FlashMessage;

    // New property for controller name
    protected string $controllerName = 'base';

    private string $spinner = '@views/invoice/layout/fullpage-loader.php';

    private string $created = 'record.successfully.created';

    private string $createdNot = 'record.successfully.created.not';

    public function __construct(
        protected WebControllerService $webService,
        protected UserService $userService,
        protected TranslatorInterface $translator,
        protected WebViewRenderer $webViewRenderer,
        protected SessionInterface $session,
        protected SettingRepository $sR,
        protected Flash $flash,
    ) {
        $this->initializeViewRenderer();
    }

    /**
     * Whether the install is set up for a window-cleaning business (the business_type setting).
     * The front page, the staff menu and the dashboard each leave out what such a business does not
     * use; see WindowCleaningPreset.
     */
    protected function isWindowCleaning(): bool
    {
        return BusinessType::WindowCleaning->value === $this->sR->getSetting(BusinessType::SETTING_KEY);
    }

    protected function m(string $m): ?Flash
    {
        $rs = 'record.successfully';
        $rsc = $rs . '.created';
        $rsd = $rs . '.deleted';
        $array = match ($m) {
            // created successfully
            'CS' => [
                'level' => 'info',
                'message' => $this->translator->translate($rsc)
            ],
            // created successfully not
            'CN' => [
                'level' => 'warning',
                'message' => $this->translator->translate($rsc. '.not')
            ],
            // deleted successfully
            'DS' => [
                'level' => 'info',
                'message' => $this->translator->translate($rsd)
            ],
            // deleted successfully not
            'DN' => [
                'level' => 'warning',
                'message' => $this->translator->translate($rsd. '.not')
            ],
            default => ['level' => 'info', 'message' => ''],
        };
        return $this->flashMessage($array['level'], $array['message']);
    }

    /**
     * Initialize the view renderer based on user permissions.
     *
     * Only an explicit tfa_verified = false (password accepted, one-time code still to be entered)
     * keeps the layout unset. A session that never went through the code step, such as one restored
     * from the remember-me cookie, has no such value and must still get its controller name: without
     * it the bare view name resolves to resources/views/index.php, which does not exist.
     */
    protected function initializeViewRenderer(): void
    {
        error_log('BaseController — session id: '
        . ($this->session->getId() ?? ' null')
        . ' tfa_verified: '
        . var_export($this->session->get('tfa_verified'), true));
        if (!$this->userService->hasPermission(Permissions::VIEW_INV)
                && !$this->userService->hasPermission(Permissions::EDIT_INV)) {
            $this->webViewRenderer =
            $this->webViewRenderer->withControllerName($this->controllerName)
                     ->withLayout($this->spinner)
                     ->withLayout('@views/layout/templates/public.php');
        } elseif ($this->userService->hasPermission(Permissions::VIEW_INV)
            && !$this->userService->hasPermission(Permissions::EDIT_INV)
            && $this->session->get('tfa_verified') !== false) {
            $this->webViewRenderer =
            $this->webViewRenderer->withControllerName($this->controllerName)
                     ->withLayout($this->spinner)
                     ->withLayout('@views/layout/guest.php');
        } elseif ($this->userService->hasPermission(Permissions::EDIT_INV)
            && $this->session->get('tfa_verified') !== false) {
            $this->webViewRenderer =
            $this->webViewRenderer->withControllerName($this->controllerName)
                     ->withLayout($this->spinner)
                     ->withLayout('@views/layout/invoice.php');
        }
    }

    /**
      * Render a view with common parameters.
      *
      * @param string $view
      * @param array<string, mixed> $parameters
      * @return Response
      */
    protected function render(string $view, array $parameters = []): Response
    {
        return $this->webViewRenderer->render($view, $parameters);
    }

    /**
     * Create a flash alert partial.
     *
     * @return string
     */
    protected function alert(): string
    {
        return $this->webViewRenderer->renderPartialAsString(
            '//invoice/layout/alert',
            [
                'flash' => $this->flash,
            ],
        );
    }

    /**
     * Fetch custom fields and attach their hard-coded values.
     *
     * This centralizes the common pattern used across multiple controllers so
     * they can reuse the same array shape without duplicating repository calls.
     *
     * @param CustomFieldRepository $cfR
          Repository for fetching custom fields
     * @param CustomValueRepository $cvR
          Repository for fetching custom values
     * @param string $tableName The custom table name (e.g. 'client_custom')
     * @return array{
     *     customFields: EntityReader<array-key, array|object>,
     *     customValues: array<array-key, mixed>
     * }
     */
    protected function fetchCustomFieldsAndValues(
        CustomFieldRepository $cfR,
        CustomValueRepository $cvR,
        string $tableName
    ): array {
        $customFields = $cfR->repoTablequery($tableName);
        $customValues =
        $cvR->fixCfValueToCf($customFields);

        return [
            'customFields' => $customFields,
            'customValues' => $customValues,
        ];
    }

    /**
     * Process and validate custom fields for any entity type.
     *
     * This centralizes the common custom field validation pattern used across
     * all controllers, eliminating code duplication while maintaining
     * entity-specific behavior through callbacks.
     *
     * @param array|object|null $requestData
     * @param \Yiisoft\FormModel\FormHydrator $formHydrator
     * @param CustomFieldProcessor $processor
     * @param int $entityId
     * @return void
     */
    protected function processCustomFields(
        array|object|null $requestData,
        \Yiisoft\FormModel\FormHydrator $formHydrator,
        CustomFieldProcessor $processor,
        int $entityId,
    ): void {
        if (!is_array($requestData)) {
            return;
        }

        /** @var array $custom */
        $custom = $requestData['custom'] ?? [];

        // Handle both direct array format and AJAX format
        $processedCustom = $this->normalizeCustomFieldData($custom);

        /**
         * @var int $cfId (PHP may auto-convert numeric strings to int)
         * @var mixed $value
         */
        foreach ($processedCustom as $cfId => $value) {
            // Check if custom field record already exists
            if ($processor->exists($entityId, $cfId)) {
                // Update existing record
                $existingRecord =
                     $processor->findExisting($entityId, $cfId);
                if ($existingRecord) {
                    $form = $processor->createForm($existingRecord);
                    $inputData =
                        $processor->prepareInputData($entityId, $cfId, $value);

                    if ($formHydrator->populateAndValidate($form, $inputData)) {
                        $processor->save($existingRecord, $inputData);
                    }
                }
            } else {
                // Create new record
                $newRecord = $processor->createEntity();
                $form = $processor->createForm($newRecord);
                $inputData =
                        $processor->prepareInputData($entityId, $cfId, $value);

                if ($formHydrator->populateAndValidate($form, $inputData)) {
                    $processor->save($newRecord, $inputData);
                }
            }
        }
    }

    /**
     * Normalize custom field data to handle both direct array format and AJAX format.
     *
     * @param array<array-key, mixed> $custom Raw custom field data
     * @return array<string, mixed> Normalized custom field data
     */
    private function normalizeCustomFieldData(array $custom): array
    {
        if (!isset($custom[0]) || !is_array($custom[0])) {
            /** @var array<string, mixed> */
            return $custom;
        }
        /** @var array<string, mixed> $values */
        $values = [];
        /** @var mixed $rawItem */
        foreach ($custom as $rawItem) {
            $this->processAjaxRawItem($rawItem, $values);
        }
        /** @var array<string, mixed> $processedCustom */
        $processedCustom = [];
        /** @var string|int|float|bool|array<mixed>|null $value */
        foreach ($values as $key => $value) {
            if (preg_match("/^custom\[(.*?)\](?:\[\]|)$/", $key, $matches)) {
                $fieldId = preg_match('/\d+/', $key, $m) ? $m[0] : '';
                if ($fieldId !== '') {
                    $processedCustom[$fieldId] = $value;
                }
            }
        }
        return $processedCustom;
    }

    /**
     * @param array<string, mixed> $values
     */
    private function processAjaxRawItem(mixed $rawItem, array &$values): void
    {
        if (!is_array($rawItem) || !isset($rawItem['name']) || !isset($rawItem['value'])) {
            return;
        }
        if (!is_string($rawItem['name']) && !is_numeric($rawItem['name'])) {
            return;
        }
        $name = (string) $rawItem['name'];
        /** @var string|int|float|bool|array<mixed>|null $itemValue */
        $itemValue = $rawItem['value'];
        if (preg_match("/^(.*)\[\]$/i", $name, $matches)) {
            $arrayKey = $matches[1];
            if (!isset($values[$arrayKey])) {
                $values[$arrayKey] = [];
            }
            if (is_array($values[$arrayKey])) {
                $values[$arrayKey][] = $itemValue;
            }
        } else {
            $values[$name] = $itemValue;
        }
    }

    /**
     * @param string $_language
     * @param DeliveryLocationRepository $dlr
     * @param int $delivery_location_id
     * @return string
     */
    protected function viewPartialDeliveryLocation(
        string $_language,
        DeliveryLocationRepository $dlr,
        ?int $delivery_location_id
    ): string {
        if ($delivery_location_id > 0) {
            $del = $dlr->repoDeliveryLocationquery($delivery_location_id);
            if (null !== $del) {
                return $this->webViewRenderer->renderPartialAsString(
                    '//invoice/inv/partial_inv_delivery_location',
                    [
                    'actionName' => 'del/view',
                    'actionArguments' => [
                        '_language' => $_language,
                        'id' => $delivery_location_id
                    ],
                    'title' => $this->translator->translate('delivery.location'),
                    'building_number' => $del->getBuildingNumber(),
                    'address_1' => $del->getAddress1(),
                    'address_2' => $del->getAddress2(),
                    'city' => $del->getCity(),
                    'state' => $del->getZip(),
                    'country' => $del->getCountry(),
                    'global_location_number' => $del->getGlobalLocationNumber(),
                ]
                );
            } //null!==$del
        } else {
            return '';
        }
        return '';
    }
}
