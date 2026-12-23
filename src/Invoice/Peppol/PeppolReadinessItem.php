<?php

declare(strict_types=1);

namespace App\Invoice\Peppol;

/**
 * One line of the Peppol readiness checklist: something the Peppol document
 * of an invoice needs, whether the invoice has it, and where to fix it.
 */
final readonly class PeppolReadinessItem
{
    /**
     * @param string $labelKey message key of what is needed
     * @param bool $ok whether the invoice has it
     * @param string|null $detail which item or field, when it is one of many
     * @param string|null $route route of the page that fixes it
     * @param array<string, int|string> $routeParams that route's arguments
     * @param string|null $fragment the field on that page
     */
    public function __construct(
        public string $labelKey,
        public bool $ok,
        public ?string $detail = null,
        public ?string $route = null,
        public array $routeParams = [],
        public ?string $fragment = null,
    ) {
    }
}
