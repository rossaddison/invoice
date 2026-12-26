<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Client;

use App\Invoice\Client\ClientForm;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Validator\Validator;

/**
 * The messages in the client form's error summary name the field by its label ("Age"), not by its property name
 * ("Client_age"). Virtual data only.
 */
#[Test]
final class ClientFormMessagesTest
{
    /**
     * @return array<string, list<string>>
     */
    private function errors(string $name, string $email, ?int $age, string $mobile = ''): array
    {
        $form = new ClientForm();
        $form->client_name = $name;
        $form->client_email = $email;
        $form->client_age = $age;
        $form->client_mobile = $mobile;

        return (new Validator())->validate($form)->getErrorMessagesIndexedByProperty();
    }

    public function anAgeUnderSixteenIsNamedAge(): void
    {
        $errors = $this->errors('Virtual Test', 'virtual@example.test', 15);

        Assert::same($errors['client_age'] ?? null, ['Age must be no less than 16.']);
    }

    public function anAgeOverOneHundredIsNamedAge(): void
    {
        $errors = $this->errors('Virtual Test', 'virtual@example.test', 101);

        Assert::same($errors['client_age'] ?? null, ['Age must be no greater than 100.']);
    }

    public function aBlankNameIsNamedByItsLabel(): void
    {
        $errors = $this->errors('', 'virtual@example.test', null);

        Assert::same($errors['client_name'] ?? null, ['Name cannot be blank.']);
    }

    public function aBlankEmailIsAccepted(): void
    {
        $errors = $this->errors('Virtual Test', '', null);

        Assert::same($errors['client_email'] ?? null, null);
    }

    public function anEmailThatIsNotAnAddressIsStillRefused(): void
    {
        $errors = $this->errors('Virtual Test', 'not-an-address', null);

        Assert::same(
            $errors['client_email'] ?? null,
            ['Email is not a valid email address.'],
        );
    }

    public function aMobileInTheLocalFormatIsNamedMobile(): void
    {
        $errors = $this->errors('Virtual Test', 'virtual@example.test', 21, '01632960000');

        Assert::same($errors['client_mobile'] ?? null, ['Mobile is invalid.']);
    }

    public function aValidFormHasNoErrors(): void
    {
        Assert::same($this->errors('Virtual Test', 'virtual@example.test', 21, '+441632960000'), []);
    }
}
