<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Php;

use App\Invoice\Php\PhpExtensions;
use App\Invoice\Php\PhpStatus;
use Testo\Assert;
use Testo\Test;

/**
 * The verdict on an installed PHP, worst first, and the extension check.
 */
#[Test]
final class PhpStatusTest
{
    private const string TODAY = '2026-12-23';

    /**
     * @return array{checked: int, branches: array<string, array{
     *     latest: string, state: string, active_end: string,
     *     security_end: string}>}
     */
    private function releases(): array
    {
        return ['checked' => 1, 'branches' => [
            '8.6' => ['latest' => '8.6.1', 'state' => 'stable',
                'active_end' => '2028-12-31', 'security_end' => '2030-12-31'],
            '8.4' => ['latest' => '8.4.29', 'state' => 'stable',
                'active_end' => '2026-12-31', 'security_end' => '2028-12-31'],
            '8.3' => ['latest' => '8.3.38', 'state' => 'security',
                'active_end' => '2025-12-31', 'security_end' => '2027-12-31'],
            '8.2' => ['latest' => '8.2.37', 'state' => 'security',
                'active_end' => '2024-12-31', 'security_end' => '2026-12-01'],
        ]];
    }

    private function verdict(string $installed): string
    {
        return PhpStatus::evaluate(
            $installed,
            $this->releases(),
            '8.4',
            self::TODAY,
        )['verdict'];
    }

    public function theNewestPatchOfASupportedBranchIsCurrent(): void
    {
        Assert::same($this->verdict('8.6.1'), PhpStatus::CURRENT);
    }

    public function anOlderPatchNeedsAnUpdate(): void
    {
        Assert::same($this->verdict('8.4.2'), PhpStatus::PATCH);
    }

    public function aBranchPastItsActiveSupportIsSecurityOnly(): void
    {
        Assert::same($this->verdict('8.4.29'), PhpStatus::CURRENT);
        $facts = PhpStatus::evaluate(
            '8.6.1',
            $this->releases(),
            '8.4',
            '2029-01-01',
        );
        Assert::same($facts['verdict'], PhpStatus::SECURITY_ONLY);
    }

    public function aBranchPastItsSecuritySupportIsEndOfLife(): void
    {
        $facts = PhpStatus::evaluate(
            '8.6.1',
            $this->releases(),
            '8.4',
            '2031-01-01',
        );
        Assert::same($facts['verdict'], PhpStatus::END_OF_LIFE);
    }

    public function aBranchBelowTheMinimumCannotRunTheApplication(): void
    {
        Assert::same($this->verdict('8.3.38'), PhpStatus::BELOW_MINIMUM);
    }

    public function noAnswerFromPhpNetLeavesOnlyTheMinimumCheck(): void
    {
        $facts = PhpStatus::evaluate('8.5.13', null, '8.4', self::TODAY);
        Assert::same($facts['verdict'], PhpStatus::UNKNOWN);
        Assert::same($facts['latest_patch'], null);
        $low = PhpStatus::evaluate('8.1.0', null, '8.4', self::TODAY);
        Assert::same($low['verdict'], PhpStatus::BELOW_MINIMUM);
    }

    public function theFactsNameTheNewestBranchAndTheDates(): void
    {
        $facts = PhpStatus::evaluate(
            '8.4.2',
            $this->releases(),
            '8.4',
            self::TODAY,
        );
        Assert::same($facts['newest_branch'], '8.6');
        Assert::same($facts['latest_patch'], '8.4.29');
        Assert::same($facts['security_end'], '2028-12-31');
        Assert::same($facts['active_end'], '2026-12-31');
    }

    public function theBranchAndTheMinimumAreReadFromVersionText(): void
    {
        Assert::same(PhpStatus::branch('8.4.29'), '8.4');
        Assert::same(PhpStatus::minimumBranch('8.4 - 9.0'), '8.4');
        Assert::same(PhpStatus::minimumBranch('>=8.3.1'), '8.3');
        Assert::same(PhpStatus::minimumBranch('nonsense'), '0.0');
    }

    public function requiredExtensionsComeFromComposerAndMissingOnesAreNamed(): void
    {
        $rows = PhpExtensions::check(
            ['php' => '8.4', 'ext-json' => '*', 'ext-gd' => '*', 'a/b' => '1'],
            static fn (string $name): bool => $name !== 'gd' && $name !== 'pcov',
        );
        Assert::same(PhpExtensions::missing($rows), ['gd']);
        $names = array_column($rows, 'name');
        Assert::same($names, ['json', 'gd', 'pcov', 'xdebug']);
        Assert::same($rows[2]['required'], false);
        Assert::same($rows[2]['loaded'], false);
    }

    public function anEndedBranchWithNoActivePatchIsStillEndOfLife(): void
    {
        $releases = $this->releases();
        // php.net's active.php no longer lists 8.1; states.php says it ended.
        $releases['branches']['8.1'] = ['latest' => '', 'state' => 'eol',
            'active_end' => '2023-11-25', 'security_end' => '2025-12-31'];
        $facts = PhpStatus::evaluate('8.1.30', $releases, '8.0', self::TODAY);

        Assert::same($facts['verdict'], PhpStatus::END_OF_LIFE);
        Assert::null($facts['latest_patch']);
        // An ended branch is never reported as the newest.
        $releases['branches']['9.9'] = ['latest' => '', 'state' => 'eol',
            'active_end' => '', 'security_end' => ''];
        Assert::same(
            PhpStatus::evaluate('8.4.29', $releases, '8.4', self::TODAY)
                ['newest_branch'],
            '8.6',
        );
    }
}
