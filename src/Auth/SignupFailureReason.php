<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * Why a sign up ended on site/signupfailed. The page used to say "The email
 * was NOT sent" whatever had gone wrong, which sent people to the mail
 * settings when the real cause was the Turnstile check. The reason travels
 * in the query string as one of these fixed values, never as free text.
 */
enum SignupFailureReason: string
{
    case Turnstile = 'turnstile';
    case Role = 'role';
    case Mail = 'mail';

    public const string QUERY_PARAMETER = 'reason';

    /**
     * @return array<string, string> the query parameters of the redirect
     */
    public function queryParameters(): array
    {
        return [self::QUERY_PARAMETER => $this->value];
    }

    /**
     * An unknown or missing value is no reason: the page then shows its
     * general message.
     */
    public static function fromQuery(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }

    /**
     * The translation key of the explanation shown to the visitor.
     */
    public function messageKey(): string
    {
        return 'signup.failed.' . $this->value;
    }

    /**
     * Only the Turnstile failure leaves no account behind.
     */
    public function createdAnAccount(): bool
    {
        return $this !== self::Turnstile;
    }
}
