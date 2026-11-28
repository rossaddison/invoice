<?php

declare(strict_types=1);

namespace Tests\Testo\Translation;

use Testo\Assert;
use Testo\Test;
use Yiisoft\Translator\Message\Php\MessageSource;

/**
 * A message with a placeholder (%s, %1$d ...) is fed to sprintf() by the code that shows it. A translation that loses,
 * adds or garbles a placeholder (machine translation does: "Refund via %s" came back as "Refund via % è") shows the wrong
 * text, or in PHP 8 throws, in that language only, where nobody tests. The Google Translate sweeps (single locale and all
 * locales) send text with no protection for placeholders, so this reads every language file against English.
 *
 * It is a ratchet. Seven mismatches existed when this was written (Italian, Dutch, Slovenian and Scottish Gaelic) and were fixed
 * the same day, so the list below is empty and any mismatch fails. If one ever has to be excused, list it as "locale|key" with the
 * reason; a listed mismatch that has since been fixed fails the test too, so the list only ever shrinks.
 */
#[Test]
final class MessagePlaceholdersTest
{
    /**
     * Known mismatches, as "locale|key". Fix the translation and remove the line. None at present.
     *
     * @var list<string>
     */
    private const array KNOWN = [];

    /** @return list<string> the mismatches excused for now: none, but the list is kept so one can be excused with a reason */
    private static function known(): array
    {
        return self::KNOWN;
    }

    /** @return list<string> the printf placeholders of a message, sorted */
    public static function placeholders(string $message): array
    {
        preg_match_all('/%(?:\d+\$)?[-+ 0\']*\d*(?:\.\d+)?[sdfuxXbcoeEgG]/', $message, $found);
        $list = $found[0];
        sort($list);

        return $list;
    }

    /**
     * @param array<string, string> $english
     * @param array<string, string> $translated
     *
     * @return list<string> the keys whose translation does not have the placeholders of the English message
     */
    public static function mismatches(array $english, array $translated): array
    {
        $keys = [];
        foreach ($translated as $key => $message) {
            if (isset($english[$key]) && self::placeholders($english[$key]) !== self::placeholders($message)) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /** @return list<string> "locale|key" for every mismatch in every language file */
    private function allMismatches(): array
    {
        $root = dirname(__DIR__, 3) . '/resources/messages';
        // the files are read the way the app's translator reads them, so this sees exactly what a user gets
        $source = new MessageSource($root);
        $english = $this->texts($source, 'en');
        $found = [];
        $folders = glob($root . '/*', GLOB_ONLYDIR);
        foreach ($folders === false ? [] : $folders as $folder) {
            $locale = basename($folder);
            if ('en' === $locale || !is_file($folder . '/app.php')) {
                continue;
            }
            foreach (self::mismatches($english, $this->texts($source, $locale)) as $key) {
                $found[] = $locale . '|' . $key;
            }
        }
        sort($found);

        return $found;
    }

    /** @return array<string, string> message id => text, for one language */
    private function texts(MessageSource $source, string $locale): array
    {
        $texts = [];
        foreach ($source->getMessages('app', $locale) as $id => $entry) {
            $texts[$id] = $entry['message'];
        }

        return $texts;
    }

    public function noTranslationHasAPlaceholderTheEnglishMessageDoesNotHaveOrLostOne(): void
    {
        $new = array_values(array_diff($this->allMismatches(), self::known()));

        // a new mismatch: fix the translation (restore the placeholder), do not add it to KNOWN
        Assert::same($new, []);
    }

    public function aKnownMismatchThatHasBeenFixedIsRemovedFromTheList(): void
    {
        $stale = array_values(array_diff(self::known(), $this->allMismatches()));

        Assert::same($stale, []);
    }

    public function theDetectorSeesALostAGarbledAndAnAddedPlaceholder(): void
    {
        $english = ['refund' => 'Refund via %s was successful.', 'count' => 'Showing %1$d of %2$d', 'plain' => 'Hello'];

        Assert::same(self::mismatches($english, ['refund' => 'Rimborso tramite % è riuscito.']), ['refund']);
        Assert::same(self::mismatches($english, ['refund' => 'Rimborso riuscito.']), ['refund']);
        Assert::same(self::mismatches($english, ['plain' => 'Hallo %s']), ['plain']);
        Assert::same(self::mismatches($english, ['count' => 'Zeigt %1$d von %2$d']), []);
    }

    public function theOrderOfNumberedPlaceholdersMayChangeBetweenLanguages(): void
    {
        // a language may need the arguments the other way round: %2$s before %1$s is fine, it is not a mismatch
        $english = ['quote' => 'The client %1$s has %2$s the quote %3$s'];

        Assert::same(self::mismatches($english, ['quote' => 'Quote %3$s was %2$s by %1$s']), []);
    }

    public function aMessageWithNoPlaceholdersAndAPercentSignInTextIsNotFlaggedAsLongAsItReadsAsText(): void
    {
        // "100%" followed by a space or end of text is not a placeholder
        Assert::same(self::placeholders('Discount 100%'), []);
        Assert::same(self::placeholders('Paid 50% today'), []);
    }
}
