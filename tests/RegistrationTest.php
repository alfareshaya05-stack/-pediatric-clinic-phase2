<?php
use PHPUnit\Framework\TestCase;

final class RegistrationTest extends TestCase
{
    public function testMissingRequiredFieldsTakePrecedence(): void
    {
        $required = 'Please fill in all required fields.';
        self::assertSame($required, parentRegistrationError(sanitize('   '), 'invalid', 'a', 'b'));
        self::assertSame($required, parentRegistrationError('Test', '', 'a', 'b'));
        self::assertSame($required, parentRegistrationError('Test', 'parent@example.test', '', ''));
    }

    public function testInvalidEmailStopsRegistrationBeforePasswordChecks(): void
    {
        self::assertSame('Please enter a valid email address.',
            parentRegistrationError('Test', 'parent@', 'a', 'b'));
    }

    public function testMinimumLengthAndExactConfirmation(): void
    {
        $email = sanitize(' parent@example.test ');
        $input = str_repeat('a', 6);
        $short = substr($input, 1);
        self::assertSame('Password must be at least 6 characters.',
            parentRegistrationError('Test', $email, $short, $short));
        self::assertSame('Passwords do not match.',
            parentRegistrationError('Test', $email, $input, strtoupper($input)));
        self::assertSame('', parentRegistrationError('Test', $email, $input, $input));
    }
}
