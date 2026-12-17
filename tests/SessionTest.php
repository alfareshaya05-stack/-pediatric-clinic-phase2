<?php
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
final class SessionTest extends TestCase
{
    protected function setUp(): void
    {
        session_save_path(sys_get_temp_dir());
        startSession();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        session_destroy();
    }

    public function testRoleChecks(): void
    {
        self::assertFalse(isLoggedIn());
        foreach (['parent', 'doctor', 'admin'] as $role) {
            $_SESSION = [$role . '_id' => 1];
            self::assertTrue(isLoggedIn());
            foreach (['parent', 'doctor', 'admin'] as $requested) {
                self::assertSame($requested === $role, isLoggedIn($requested));
            }
        }
    }

    public function testDisplayNameAndNullIdentifiersDoNotAuthenticate(): void
    {
        $_SESSION = ['parent_name' => 'Example', 'parent_id' => null, 'admin_id' => null];
        self::assertFalse(isLoggedIn());
        self::assertFalse(isLoggedIn('parent'));
        self::assertFalse(isLoggedIn('admin'));
        self::assertFalse(isLoggedIn('doctor'));
    }

    public function testAuthorizedLoginGuardPreservesSession(): void
    {
        $_SESSION = ['doctor_id' => 42];
        requireLogin('doctor');
        self::assertSame(['doctor_id' => 42], $_SESSION);
        self::assertFalse(isLoggedIn('admin'));
    }

    public function testFlashReplacementAndConsumptionPreserveAuthentication(): void
    {
        $_SESSION = ['parent_id' => 7];
        setFlash('success', 'First');
        setFlash('error', 'Second');
        self::assertSame(['type' => 'error', 'msg' => 'Second'], getFlash());
        self::assertNull(getFlash());
        self::assertTrue(isLoggedIn('parent'));
    }

    public function testFlashIsEscapedAndConsumedOnce(): void
    {
        setFlash('success', '<example>');
        self::assertStringContainsString('&lt;example&gt;', showFlash());
        self::assertSame('', showFlash());
    }
}
