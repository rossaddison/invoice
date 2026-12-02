<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Inv;

use App\Invoice\Inv\InvIndexViewChoice;
use App\Invoice\Setting\SettingRepository;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Session\SessionInterface;

/**
 * The cards-or-grid choice on the invoice index: only with HomeCare on, from ?view= and then from the session.
 */
#[Test]
final class InvIndexViewChoiceTest
{
    private function choice(bool $homeCare, ?string $inSession, ?string $expectSaved = null): InvIndexViewChoice
    {
        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);
        $sR->shouldReceive('getSetting')->with('homecare_auto_invoice_enabled')->andReturn($homeCare ? '1' : '0');
        /** @var SessionInterface&m\MockInterface $session */
        $session = m::mock(SessionInterface::class);
        $session->shouldReceive('get')->with(InvIndexViewChoice::SESSION_KEY)->andReturn($inSession);
        if (null === $expectSaved) {
            $session->shouldReceive('set')->never();
        } else {
            $session->shouldReceive('set')->once()->with(InvIndexViewChoice::SESSION_KEY, $expectSaved);
        }
        return new InvIndexViewChoice($session, $sR);
    }

    public function withoutHomeCareTheGridIsAlwaysShownEvenIfCardsWereAsked(): void
    {
        Assert::false($this->choice(false, 'cards')->cardsRequested('cards'));
        Assert::false($this->choice(false, 'cards')->cardsRequested(null));
    }

    public function askingForCardsShowsThemAndRemembersIt(): void
    {
        Assert::true($this->choice(true, null, 'cards')->cardsRequested('cards'));
    }

    public function askingForTheTableShowsItAndRemembersIt(): void
    {
        Assert::false($this->choice(true, 'cards', 'table')->cardsRequested('table'));
    }

    public function withNoViewInTheUrlTheSessionDecides(): void
    {
        Assert::true($this->choice(true, 'cards')->cardsRequested(null));
        Assert::false($this->choice(true, 'table')->cardsRequested(null));
        Assert::false($this->choice(true, null)->cardsRequested(null));
    }

    public function anyOtherViewValueIsIgnoredAndTheSessionStillDecides(): void
    {
        Assert::true($this->choice(true, 'cards')->cardsRequested('bogus'));
        Assert::false($this->choice(true, null)->cardsRequested('bogus'));
    }
}
