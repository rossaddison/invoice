<?php

declare(strict_types=1);

use App\Contact\ContactMailer;

/**
 * @var array{mailer: array{senderEmail: string, adminEmail: string}} $params
 */

return [
    ContactMailer::class => [
        'class' => ContactMailer::class,
        '__construct()' => [
            'sender' => $params['mailer']['senderEmail'],
            'to' => $params['mailer']['adminEmail'],
        ],
    ],
];
