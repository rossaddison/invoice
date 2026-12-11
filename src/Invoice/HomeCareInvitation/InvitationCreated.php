<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

use App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation;

/**
 * A new, or renewed, invitation with the raw token for its link. The token exists only here: the invitation keeps its hash.
 *
 * @api
 */
final readonly class InvitationCreated
{
    public function __construct(
        public HomeCareInvitation $invitation,
        public string $token,
    ) {
    }
}
