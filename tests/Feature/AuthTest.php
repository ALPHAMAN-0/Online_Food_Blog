<?php

namespace Tests\Feature;

use Tests\Support\TestDatabase;

// register, login, remember me, logout, CSRF on the forms
final class AuthTest extends FeatureTestCase
{
    private function register(array $fields): \Tests\Support\Response
    {
        $b = $this->guest();
        $b->get('/register');
        return $b->post('/register', $fields + ['name' => '', 'email' => '', 'password' => '', 'password_confirm' => '']);
    }

    public function testRegisterPage(): void
    {
        $res = $this->guest()->get('/register');
        $this->assertOk($res);
        $this->assertSame('Register - Foodly', $res->title());
        $this->assertNotNull($res->csrfToken());
    }

    public function testRegisterValidation(): void
    {
        $res = $this->register([]);
        $this->assertOk($res);
        $this->assertStringContainsString('Name is required.', $res->body);
        $this->assertStringContainsString('Email is required.', $res->body);
        $this->assertStringContainsString('Password must be at least 8 characters.', $res->body);

        $res = $this->register(['name' => 'X', 'email' => 'not-an-email', 'password' => 'password123', 'password_confirm' => 'password124']);
        $this->assertStringContainsString('Invalid email format.', $res->body);
        $this->assertStringContainsString('Passwords do not match.', $res->body);
        $this->assertStringContainsString('value="X"', $res->body, 'typed values are kept');

        $res = $this->register(['name' => 'Copy', 'email' => 'sara@foodly.com', 'password' => 'password123', 'password_confirm' => 'password123']);
        $this->assertStringContainsString('That email is already registered.', $res->body);
    }

    public function testRegisterRejectsTooLongValuesInsteadOfCrashing(): void
    {
        $res = $this->register(['name' => str_repeat('n', 101), 'email' => 'long@example.com', 'password' => 'password123', 'password_confirm' => 'password123']);
        $this->assertOk($res);
        $this->assertStringContainsString('Name is too long', $res->body);

        // a *valid* address over 150 characters (local part max 64, labels max 63)
        $email = str_repeat('e', 60) . '@' . str_repeat('d', 60) . '.' . str_repeat('d', 60) . '.com';
        $this->assertNotFalse(filter_var($email, FILTER_VALIDATE_EMAIL));
        $res = $this->register(['name' => 'Long Email', 'email' => $email, 'password' => 'password123', 'password_confirm' => 'password123']);
        $this->assertOk($res);
        $this->assertStringContainsString('Email is too long', $res->body);
    }

    public function testRegisterCreatesAMember(): void
    {
        $b = $this->guest();
        $b->get('/register');
        $res = $b->post('/register', [
            'name' => 'Nadia Rahman', 'email' => 'nadia@example.com',
            'password' => 'password123', 'password_confirm' => 'password123',
            'role' => 'admin', // ignored: everyone registers as a member
        ]);
        $this->assertRedirect($res, '/login');
        $this->assertFlash($b, 'Account created. Please log in.', '/login');

        $u = TestDatabase::row("SELECT * FROM users WHERE email = 'nadia@example.com'");
        $this->assertSame('Nadia Rahman', $u['name']);
        $this->assertSame('member', $u['role']);
        $this->assertTrue(password_verify('password123', $u['password_hash']));
    }

    public function testRegisterNeedsCsrfToken(): void
    {
        $b = $this->guest();
        $res = $b->post('/register', ['name' => 'No Token', 'email' => 'nt@example.com', 'password' => 'password123', 'password_confirm' => 'password123'], false);
        $this->assertSame(403, $res->status);
        $this->assertFalse(TestDatabase::row("SELECT id FROM users WHERE email = 'nt@example.com'"));
    }

    public function testLoginPage(): void
    {
        $res = $this->guest()->get('/login');
        $this->assertOk($res);
        $this->assertSame('Login - Foodly', $res->title());
    }

    public function testLoginErrors(): void
    {
        $b = $this->guest();
        $b->get('/login');
        $res = $b->post('/login', ['email' => '', 'password' => '']);
        $this->assertStringContainsString('Please enter your email and password.', $res->body);

        $res = $b->post('/login', ['email' => 'sara@foodly.com', 'password' => 'wrong-password']);
        $this->assertOk($res);
        $this->assertStringContainsString('Invalid email or password.', $res->body);
        $this->assertStringContainsString('value="sara@foodly.com"', $res->body);

        $res = $b->post('/login', ['email' => 'ghost@foodly.com', 'password' => 'member123']);
        $this->assertStringContainsString('Invalid email or password.', $res->body);
    }

    public function testMemberLogin(): void
    {
        $b = $this->guest();
        $before = $b->cookie('PHPSESSID');
        $res = $b->login('sara@foodly.com', 'member123');
        $this->assertRedirect($res, '/');
        $this->assertNotSame($before, $b->cookie('PHPSESSID'), 'session id changes at login');

        $home = $b->get('/');
        $this->assertStringContainsString('Welcome back, Sara Ahmed!', $home->body);
        $this->assertStringContainsString('href="/logout"', $home->body);
        $this->assertStringContainsString('>Sara Ahmed</a>', $home->body);
        $this->assertStringNotContainsString('href="/admin/dashboard"', $home->body);
    }

    public function testAdminLoginGoesToDashboard(): void
    {
        $b = $this->guest();
        $res = $b->login('admin@foodly.com', 'admin123');
        $this->assertRedirect($res, '/admin/dashboard');
        $this->assertStringContainsString('href="/admin/dashboard"', $b->get('/')->body);
    }

    public function testLoginNeedsCsrfToken(): void
    {
        $b = $this->guest();
        $res = $b->post('/login', ['email' => 'sara@foodly.com', 'password' => 'member123', 'csrf_token' => 'forged']);
        $this->assertSame(403, $res->status);
        $this->assertStringContainsString('CSRF token mismatch', $res->body);
    }

    public function testSessionCookieFlags(): void
    {
        $res = $this->browser()->get('/');
        $cookie = implode("\n", $res->headers['set-cookie'] ?? []);
        $this->assertStringContainsString('PHPSESSID=', $cookie);
        $this->assertStringContainsStringIgnoringCase('HttpOnly', $cookie);
        $this->assertStringContainsStringIgnoringCase('SameSite=Lax', $cookie);
    }

    public function testRememberMeLogsYouBackIn(): void
    {
        $b = $this->guest();
        $b->login('tariq@foodly.com', 'member123', true);
        $token = $b->cookie('remember_token');
        $this->assertNotNull($token);
        $this->assertSame(hash('sha256', $token), TestDatabase::scalar("SELECT remember_token FROM users WHERE email = 'tariq@foodly.com'"),
            'only a hash of the cookie is stored');

        // a new browser session that only has the remember-me cookie
        $later = $this->browser();
        $later->setCookie('remember_token', $token);
        $res = $later->get('/profile');
        $this->assertOk($res);
        $this->assertStringContainsString('tariq@foodly.com', $res->body);
    }

    public function testInvalidRememberCookieDoesNothing(): void
    {
        $b = $this->browser();
        $b->setCookie('remember_token', 'made-up-value');
        $this->assertRedirect($b->get('/profile'), '/login');
    }

    public function testLogout(): void
    {
        [, $id, $email] = $this->newMember();
        $b = $this->browser();
        $b->login($email, 'password123', true);
        $this->assertNotNull(TestDatabase::scalar('SELECT remember_token FROM users WHERE id = ?', [$id]));

        $res = $b->get('/logout');
        $this->assertRedirect($res, '/');
        $this->assertStringContainsString('You have been logged out.', $b->get('/')->body);
        $this->assertNull(TestDatabase::scalar('SELECT remember_token FROM users WHERE id = ?', [$id]));
        $this->assertNull($b->cookie('remember_token'));
        $this->assertRedirect($b->get('/profile'), '/login');
    }

    public function testSessionsAreStoredInTheDatabase(): void
    {
        if (\Tests\Support\AppServer::usingExternalServer() && getenv('SESSION_DRIVER_UNDER_TEST') === 'file') {
            $this->markTestSkipped('server under test uses file sessions');
        }
        $b = $this->sara();
        $sid = $b->cookie('PHPSESSID');
        $data = TestDatabase::scalar('SELECT data FROM app_sessions WHERE id = ?', [$sid]);
        $this->assertNotFalse($data, 'SESSION_DRIVER=db keeps the login in MySQL');
        $this->assertStringContainsString('Sara Ahmed', $data);
    }
}
