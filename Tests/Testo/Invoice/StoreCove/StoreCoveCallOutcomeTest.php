<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\StoreCove;

use App\Invoice\Helpers\StoreCove\StoreCoveCallOutcome;
use Testo\Assert;
use Testo\Test;

/**
 * cURL reports a refused request (HTTP 4xx or 5xx) as a normal answer, not as
 * an error, so the result page must look at the HTTP status as well.
 */
#[Test]
final class StoreCoveCallOutcomeTest
{
    public function anAnswerBelow400WithoutACurlErrorWorked(): void
    {
        foreach ([200, 201, 204, 302, 399] as $status) {
            Assert::false(StoreCoveCallOutcome::failed('', $status));
            Assert::same(StoreCoveCallOutcome::badge('', $status), 'success');
        }
    }

    public function anHttpErrorStatusIsAFailureEvenWithoutACurlError(): void
    {
        foreach ([400, 401, 404, 422, 500, 503] as $status) {
            Assert::true(StoreCoveCallOutcome::failed('', $status));
            Assert::same(StoreCoveCallOutcome::badge('', $status), 'warning');
        }
    }

    public function aCurlErrorIsAFailureWhateverTheStatus(): void
    {
        Assert::true(StoreCoveCallOutcome::failed('timeout', 0));
        Assert::true(StoreCoveCallOutcome::failed('timeout', 200));
        Assert::same(StoreCoveCallOutcome::badge('timeout', 0), 'warning');
    }

    public function theReasonIsTheCurlErrorWhenThereIsOne(): void
    {
        Assert::same(
            StoreCoveCallOutcome::reason('Could not resolve host', 0, 'Refused'),
            'Could not resolve host',
        );
        Assert::same(
            StoreCoveCallOutcome::reason('timeout', 503, 'Refused'),
            'timeout',
        );
    }

    public function theReasonNamesTheHttpStatusWhenThereIsNoCurlError(): void
    {
        Assert::same(
            StoreCoveCallOutcome::reason('', 401, 'Storecove refused it'),
            'Storecove refused it 401',
        );
    }

    public function theFirstErrorStatusIs400(): void
    {
        Assert::same(StoreCoveCallOutcome::FIRST_ERROR_STATUS, 400);
        Assert::false(StoreCoveCallOutcome::failed('', 399));
        Assert::true(StoreCoveCallOutcome::failed('', 400));
    }
}
