<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use Tests\Support\AppServer;
use Tests\Support\Browser;
use Tests\Support\Response;
use Tests\Support\TestDatabase;

// Drives the real app over HTTP (php -S, or APP_URL) like a browser would.
// The database goes back to the seed data before each test class.
abstract class FeatureTestCase extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDatabase::reset();
    }

    protected function browser(): Browser
    {
        return new Browser(AppServer::url());
    }

    protected function guest(): Browser
    {
        $b = $this->browser();
        $b->get('/');
        return $b;
    }

    protected function as(string $email, string $password): Browser
    {
        $b = $this->browser();
        $res = $b->login($email, $password);
        $this->assertSame(302, $res->status, "login as $email failed: " . substr(strip_tags($res->body), 0, 300));
        return $b;
    }

    protected function admin(): Browser
    {
        return $this->as('admin@foodly.com', 'admin123');
    }

    protected function sara(): Browser
    {
        return $this->as('sara@foodly.com', 'member123');
    }

    protected function tariq(): Browser
    {
        return $this->as('tariq@foodly.com', 'member123');
    }

    // a brand-new member, so tests that change accounts do not affect each other
    protected function newMember(string $name = 'Test Member'): array
    {
        $email = 'm' . bin2hex(random_bytes(5)) . '@example.com';
        $b = $this->browser();
        $b->get('/register');
        $res = $b->post('/register', ['name' => $name, 'email' => $email, 'password' => 'password123', 'password_confirm' => 'password123']);
        $this->assertSame(302, $res->status, 'registration failed');
        $b2 = $this->as($email, 'password123');
        $id = (int)TestDatabase::scalar('SELECT id FROM users WHERE email = ?', [$email]);
        return [$b2, $id, $email];
    }

    protected function assertRedirect(Response $res, string $to): void
    {
        $this->assertContains($res->status, [301, 302, 303], "expected a redirect, got HTTP {$res->status}: " . substr(strip_tags($res->body), 0, 300));
        $this->assertSame($to, $res->location());
    }

    // flash messages show on the next page that is loaded
    protected function assertFlash(Browser $b, string $text, string $page = '/'): void
    {
        $this->assertStringContainsString(e($text), $b->get($page)->body);
    }

    protected function assertOk(Response $res): void
    {
        $this->assertSame(200, $res->status, 'HTTP ' . $res->status . ': ' . substr(strip_tags($res->body), 0, 400));
    }
}
