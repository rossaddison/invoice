<?php

declare(strict_types=1);

namespace App\Invoice\Setting;

/**
 * A document was to be added without VAT registration to a database that
 * already holds a VAT document.
 */
final class VatDocumentExistsException extends \DomainException
{
}
