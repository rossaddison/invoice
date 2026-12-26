<?php

declare(strict_types=1);

namespace App\Invoice\Client;

use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\UserClient\UserClientRepository;

/**
 * Where an invoice or quote for a client is emailed.
 *
 * The client's own email is optional, and a signed-up user can be responsible
 * for paying for several clients, so the address of the user linked to the
 * client (through userclient) comes first. The client's own email is used when
 * there is no linked user, or that user has no email. An empty string means
 * there is nowhere to send it.
 */
final readonly class ClientEmailResolver
{
    public function __construct(private UserClientRepository $ucR)
    {
    }

    public function forClient(int $clientId, ?Client $client): string
    {
        $userEmail = $this->userEmail($clientId);
        if ('' !== $userEmail) {
            return $userEmail;
        }
        return trim($client?->getClientEmail() ?? '');
    }

    /** The email of the user linked to the client, or '' when there is none. */
    public function userEmail(int $clientId): string
    {
        $userClient = $this->ucR->repoUserquery($clientId);
        return trim($userClient?->getUser()?->getEmail() ?? '');
    }
}
