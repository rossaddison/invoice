<?php

declare(strict_types=1);

namespace App\Invoice\Inv;

use App\Invoice\Setting\SettingRepository;
use Yiisoft\Session\SessionInterface;

/**
 * Whether the invoice index shows HomeCare cards instead of the grid.
 *
 * Only with HomeCare on. The choice is `?view=cards` or `?view=table` on the URL and is kept in the session, so
 * paging, sorting and coming back to the index stay on the view the admin chose. Any other value of `view` is ignored.
 */
final readonly class InvIndexViewChoice
{
    public const string SESSION_KEY = 'inv_index_view';

    public const string CARDS = 'cards';

    public const string TABLE = 'table';

    public function __construct(
        private SessionInterface $session,
        private SettingRepository $sR,
    ) {
    }

    public function cardsRequested(?string $view): bool
    {
        if ('1' !== $this->sR->getSetting('homecare_auto_invoice_enabled')) {
            return false;
        }
        if (self::CARDS === $view || self::TABLE === $view) {
            $this->session->set(self::SESSION_KEY, $view);
            return self::CARDS === $view;
        }
        return self::CARDS === $this->session->get(self::SESSION_KEY);
    }
}
