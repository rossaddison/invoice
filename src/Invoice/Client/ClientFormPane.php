<?php

declare(strict_types=1);

namespace App\Invoice\Client;

/**
 * Which tab of the client form is shown. The form has three tabs and comes back from a refused save on the first, so
 * a message under a field on another tab (the age sits on Details) was behind a tab nobody was looking at. The tab
 * holding the first field with an error is the one to open.
 */
final class ClientFormPane
{
    public const string PERSONAL = 'personal';
    public const string ADDRESS = 'address';
    public const string DETAILS = 'details';

    /**
     * The fields on each tab, in the order the tabs are tried.
     *
     * @var array<string, list<string>>
     */
    private const array FIELDS = [
        self::PERSONAL => [
            'client_title', 'client_name', 'client_surname', 'client_group', 'client_mobile', 'client_email',
        ],
        self::ADDRESS => [
            'client_address_1', 'client_address_2', 'client_building_number', 'client_city', 'client_state',
            'client_zip', 'dwelling_id',
        ],
        self::DETAILS => [
            'client_age', 'client_birthdate', 'client_fax', 'client_gender', 'client_phone', 'client_tax_code',
            'client_telegram_chat_id', 'client_vat_id',
        ],
    ];

    /**
     * @param array<array-key, mixed> $errors the form's errors indexed by field name
     *
     * @return string one of the tab constants; Personal when there is no error, or none on a known field
     */
    public static function forErrors(array $errors): string
    {
        foreach (self::FIELDS as $pane => $fields) {
            foreach ($fields as $field) {
                if (isset($errors[$field])) {
                    return $pane;
                }
            }
        }
        return self::PERSONAL;
    }
}
