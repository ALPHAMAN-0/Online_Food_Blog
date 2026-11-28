<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

// the auth + CSRF helpers in MVC/config/session.php
// (the ones that redirect or exit are covered by the feature tests)
final class SessionHelpersTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testGuest(): void
    {
        $this->assertFalse(is_logged_in());
        $this->assertFalse(is_admin());
        $this->assertFalse(is_member());
        $this->assertNull(current_user_id());
    }

    public function testMember(): void
    {
        $_SESSION = ['user_id' => 2, 'name' => 'Sara Ahmed', 'role' => 'member'];
        $this->assertTrue(is_logged_in());
        $this->assertTrue(is_member());
        $this->assertFalse(is_admin());
        $this->assertSame(2, current_user_id());
    }

    public function testAdmin(): void
    {
        $_SESSION = ['user_id' => 1, 'name' => 'Admin User', 'role' => 'admin'];
        $this->assertTrue(is_logged_in());
        $this->assertTrue(is_admin());
        $this->assertFalse(is_member());
        $this->assertSame(1, current_user_id());
    }

    public function testRoleAloneDoesNotMeanLoggedIn(): void
    {
        $_SESSION = ['role' => 'admin'];
        $this->assertFalse(is_logged_in());
    }

    public function testCsrfTokenIsRandomAndStablePerSession(): void
    {
        $token = csrf_token();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertSame($token, csrf_token(), 'same token for the whole session');
        $this->assertSame($token, $_SESSION['csrf_token']);

        $_SESSION = [];
        $this->assertNotSame($token, csrf_token(), 'a new session gets a new token');
    }

    public function testCsrfFieldIsAHiddenInputWithTheToken(): void
    {
        $field = csrf_field();
        $this->assertSame('<input type="hidden" name="csrf_token" value="' . csrf_token() . '">', $field);
    }
}
