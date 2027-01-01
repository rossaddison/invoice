<?php

declare(strict_types=1);

namespace App\Auth;

final class Permissions
{
    public const string ENTRY_TO_BASE_CONTROLLER = 'entry.to.base.controller';

    public const string NO_ENTRY_TO_BASE_CONTROLLER = 'no.entry.to.base.controller';

    public const string VIEW_INV = 'view.inv';

    public const string EDIT_INV = 'edit.inv';

    public const string EDIT_USER_INV = 'edit.user.inv';

    public const string VIEW_PAYMENT = 'view.payment';

    public const string EDIT_PAYMENT = 'edit.payment';

    public const string EDIT_CLIENT_PEPPOL = 'edit.client.peppol';

    /**
     * Invite a HomeCare customer (pick a house, enter their WhatsApp number) and confirm the invitation in person.
     * Given to the admin and to the field worker, who does it at the customer's door on their phone.
     */
    public const string INVITE_CUSTOMER = 'invite.customer';

    /** Admin-only: HMRC MTD VAT filing/backend endpoints (config/common/routes/routes-backend.php). */
    public const string MANAGE_HMRC = 'manage.hmrc';

    /** Admin-only: the universal change log of who changed what (config/common/routes/routes-change-log.php). */
    public const string VIEW_CHANGE_LOG = 'view.change.log';
}
