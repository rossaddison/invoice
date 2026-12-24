<?php

declare(strict_types=1);

namespace Tests\Support;

use Codeception\Actor;

/**
 * Inherited Methods.
 *
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method $this execute($callable)
 * @method $this expectTo($prediction)
 * @method $this expect($prediction)
 * @method $this amGoingTo($argumentation)
 * @method $this am($role)
 * @method $this lookForwardTo($achieveValue)
 * @method $this comment($description)
 * @method void pause($vars = [])
 *
 * @SuppressWarnings(PHPMD)
 */
class FunctionalTester extends Actor
{
    use _generated\FunctionalTesterActions;

    /**
     * Define custom actions here.
     */
}
