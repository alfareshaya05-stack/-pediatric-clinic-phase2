<?php
use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testPasswordHashUsesConfiguredBcryptCost(): void
    {
        $info = password_get_info(hashPassword(generateToken(16)));
        self::assertSame('bcrypt', $info['algoName']);
        self::assertSame(12, $info['options']['cost']);
    }

    public function testPasswordVerificationRejectsEmptyAndMalformedHashes(): void
    {
        $input = generateToken(16);
        self::assertFalse(verifyPassword($input, ''));
        self::assertFalse(verifyPassword($input, $input));
    }

    public function testEscapingPreservesUnicodeAndEncodesBothQuoteTypes(): void
    {
        self::assertSame('طفل &amp; &quot;A&quot; &#039;B&#039;', e("طفل & \"A\" 'B'"));
        self::assertSame('&lt;b&gt;طفل&lt;/b&gt;', sanitize(" \n<b>طفل</b>\t"));
    }

    public function testUploadTypeAndSizeChecksRunBeforeFileHandling(): void
    {
        self::assertSame(['error' => 'Invalid file type.'],
            uploadFile(['type' => 'image/svg+xml', 'size' => 100, 'name' => 'picture.png']));
        foreach (['image/jpeg', 'image/png', 'image/gif', 'image/webp'] as $type) {
            self::assertSame(['error' => 'File too large (max 5MB).'],
                uploadFile(['type' => $type, 'size' => 5 * 1024 * 1024 + 1]), $type);
        }
    }

    public function testEscapingAndWhitespace(): void
    {
        self::assertSame('&lt;&amp;&quot;&#039;&gt;', sanitize("  <&\"'> "));
        self::assertSame(' &amp; ', e(' & '));
    }

    public function testStatusLabelsAndFallback(): void
    {
        foreach (['pending'=>'Pending', 'confirmed'=>'Confirmed', 'completed'=>'Completed',
                  'cancelled'=>'Cancelled', 'no_show'=>'No Show'] as $key => $label) {
            self::assertStringContainsString(">$label</span>", statusBadge($key));
        }
        self::assertSame(statusBadge('pending'), statusBadge('unknown'));
    }

    public function testUploadRejectionsBeforeFileAccess(): void
    {
        self::assertSame(['error'=>'Invalid file type.'], uploadFile(['type'=>'text/plain', 'size'=>1]));
        self::assertSame(['error'=>'File too large (max 5MB).'],
            uploadFile(['type'=>'image/png', 'size'=>5242881]));
    }

    public function testTokenEncoding(): void
    {
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/D', generateToken());
        self::assertSame(16, strlen(generateToken(8)));
    }

    public function testPasswordRoundTrip(): void
    {
        $input = generateToken();
        $hash = hashPassword($input);
        self::assertTrue(verifyPassword($input, $hash));
        self::assertFalse(verifyPassword($input . 'x', $hash));
    }
}
