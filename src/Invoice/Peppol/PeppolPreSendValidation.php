<?php

declare(strict_types=1);

namespace App\Invoice\Peppol;

use App\Invoice\Helpers\Peppol\PeppolValidator;
use Yiisoft\Html\Html;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The gate in front of a Peppol send: the generated UBL goes through the same PeppolValidator the XML preview uses
 * (the EN 16931 Schematron when resources/peppol/PEPPOL-EN16931-UBL.sch is present, plus the arithmetic checks),
 * and a document with errors is not sent.
 *
 * Before this, inv/peppolSend generated the UBL and handed it straight to the access point: the validator only ran
 * in the preview, so an invoice the Schematron rejects could still be sent.
 *
 * Only errors block. Warnings never do, but they are shown to the user (for
 * example a rule the validator could not check), so a pass is not read as a
 * full pass.
 *
 * It is on unless the peppol_validate_before_send setting is exactly '0', so an install that has never saved the
 * setting is protected, and an operator can still switch it off if the validator ever wrongly rejects a valid
 * invoice.
 */
final readonly class PeppolPreSendValidation
{
    public const string SETTING_KEY = 'peppol_validate_before_send';

    /** Where the Peppol rules of the current release (3.1.0) are explained. */
    public const string RULES_URL =
        'https://docs.peppol.eu/poacc/billing/3.0/2026-Q4/rules/ubl-peppol/';

    /** How many errors are listed in the message; the rest are only counted. */
    public const int LISTED_ERRORS = 10;

    public function __construct(private TranslatorInterface $translator)
    {
    }

    /** The page explaining a Peppol rule; none for a national or EN 16931 rule. */
    public static function ruleUrl(string $rule): ?string
    {
        return str_starts_with($rule, 'PEPPOL-')
            ? self::RULES_URL . rawurlencode($rule) . '/'
            : null;
    }

    public static function isEnabled(?string $setting): bool
    {
        return $setting !== '0';
    }

    /**
     * @return list<array{rule: string, text: string}> empty when the document is valid
     */
    public function errors(string $ublXml): array
    {
        return $this->check($ublXml)['errors'];
    }

    /**
     * Errors block a send; warnings (including rules that could not be
     * checked) are shown to the user but never block.
     *
     * @return array{
     *     errors: list<array{rule: string, text: string}>,
     *     warnings: list<string>,
     * }
     */
    public function check(string $ublXml): array
    {
        $validator = new PeppolValidator($this->translator);
        if (!$validator->loadXML($ublXml)) {
            return [
                'errors' => $this->normalised($validator->getErrors()),
                'warnings' => [],
            ];
        }
        $validator->validate();
        $warnings = [];
        foreach ($validator->getWarnings() as $warning) {
            $warnings[] = $warning['message'];
        }
        return [
            'errors' => $this->normalised($validator->getErrors()),
            'warnings' => $warnings,
        ];
    }

    /**
     * The skipped rules as an HTML list for a flash message, every message
     * encoded so a document cannot inject markup.
     *
     * @param list<string> $warnings
     */
    public function warningsHtml(array $warnings): string
    {
        $items = '';
        foreach (array_slice($warnings, 0, self::LISTED_ERRORS) as $message) {
            $items .= '<li>' . Html::encode($message) . '</li>';
        }
        return '<ul>' . $items . '</ul>';
    }

    /**
     * The errors as an HTML list for a flash message: the first LISTED_ERRORS, each with its rule id, then a count of
     * the rest. Everything from the document is encoded, so the message cannot inject markup.
     *
     * @param list<array{rule: string, text: string}> $errors
     */
    public function listHtml(array $errors): string
    {
        $items = '';
        foreach (array_slice($errors, 0, self::LISTED_ERRORS) as $error) {
            $items .= '<li>'
                . $this->ruleHtml($error['rule'])
                . Html::encode($error['text'])
                . '</li>';
        }
        $more = count($errors) - self::LISTED_ERRORS;
        if ($more > 0) {
            $items .= '<li>' . Html::encode($this->translator->translate('peppol.send.blocked.more', ['count' => $more])) . '</li>';
        }
        return '<ul>' . $items . '</ul>';
    }

    private function ruleHtml(string $rule): string
    {
        if ($rule === '') {
            return '';
        }
        $code = '<code>' . Html::encode($rule) . '</code>';
        $url = self::ruleUrl($rule);
        return ($url === null
            ? $code
            : '<a href="' . Html::encode($url)
                . '" target="_blank" rel="noopener">' . $code . '</a>') . ' ';
    }

    /**
     * @param array<array-key, mixed> $errors
     * @return list<array{rule: string, text: string}>
     */
    private function normalised(array $errors): array
    {
        $result = [];
        /** @var mixed $error */
        foreach ($errors as $error) {
            $error = (array) $error;
            $result[] = [
                // The validator pads the rule id and adds a colon ("BR-CO-14          :"); show just the id.
                'rule' => trim((string) ($error['rule'] ?? ''), ' :'),
                'text' => (string) ($error['text'] ?? ''),
            ];
        }
        return $result;
    }
}
