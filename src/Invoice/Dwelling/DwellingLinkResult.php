<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

/**
 * What linking dwellings to clients did: the pairs saved, and the pairs refused with the reason.
 */
final readonly class DwellingLinkResult
{
    /** The client already holds a dwelling: a client has one. */
    public const string CLIENT_HAS_DWELLING = 'client_has_dwelling';

    /** Another client already holds the dwelling: a dwelling has one client. */
    public const string DWELLING_TAKEN = 'dwelling_taken';

    /** The same client was chosen for more than one dwelling in the one submit. */
    public const string CLIENT_TWICE = 'client_twice';

    /** The dwelling or the client does not exist. */
    public const string NOT_FOUND = 'not_found';

    /**
     * @param array<int, int> $linked dwelling id => client id
     * @param array<int, string> $refused dwelling id => one of the reason constants
     */
    public function __construct(
        public array $linked = [],
        public array $refused = [],
    ) {
    }
}
