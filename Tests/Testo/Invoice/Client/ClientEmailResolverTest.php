<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Client;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\User\User;
use App\Infrastructure\Persistence\UserClient\UserClient;
use App\Invoice\Client\ClientEmailResolver;
use App\Invoice\UserClient\UserClientRepository;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

/**
 * Where an invoice for a client is emailed: the linked user's address first,
 * then the client's own, and nowhere when neither exists. Virtual data only.
 */
#[Test]
final class ClientEmailResolverTest
{
    private function resolver(?string $userEmail): ClientEmailResolver
    {
        $ucR = TypedMock::of(UserClientRepository::class);
        if (null === $userEmail) {
            $ucR->shouldReceive('repoUserquery')->andReturn(null);
        } else {
            $user = TypedMock::of(User::class);
            $user->shouldReceive('getEmail')->andReturn($userEmail);
            $userClient = TypedMock::of(UserClient::class);
            $userClient->shouldReceive('getUser')->andReturn($user);
            $ucR->shouldReceive('repoUserquery')->andReturn($userClient);
        }

        return new ClientEmailResolver($ucR);
    }

    private function client(string $email): Client
    {
        $client = TypedMock::of(Client::class);
        $client->shouldReceive('getClientEmail')->andReturn($email);

        return $client;
    }

    public function theLinkedUsersEmailComesFirst(): void
    {
        $resolver = $this->resolver('payer@example.test');

        Assert::same(
            $resolver->forClient(1, $this->client('client@example.test')),
            'payer@example.test',
        );
    }

    public function theClientsOwnEmailIsUsedWithoutALinkedUser(): void
    {
        $resolver = $this->resolver(null);

        Assert::same(
            $resolver->forClient(1, $this->client('client@example.test')),
            'client@example.test',
        );
    }

    public function aLinkedUserWithoutAnEmailFallsBackToTheClient(): void
    {
        $resolver = $this->resolver('');

        Assert::same(
            $resolver->forClient(1, $this->client('client@example.test')),
            'client@example.test',
        );
    }

    public function aClientWithoutAnEmailAndNoLinkedUserHasNowhereToSend(): void
    {
        $resolver = $this->resolver(null);

        Assert::same($resolver->forClient(1, $this->client('')), '');
        Assert::same($resolver->forClient(1, null), '');
    }

    public function theLinkedUsersEmailAloneIsEnoughWithoutAClientEmail(): void
    {
        $resolver = $this->resolver('payer@example.test');

        Assert::same(
            $resolver->forClient(1, $this->client('')),
            'payer@example.test',
        );
        Assert::same($resolver->userEmail(1), 'payer@example.test');
    }
}
