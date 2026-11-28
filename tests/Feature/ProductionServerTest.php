<?php

namespace Tests\Feature;

use Tests\Support\AppServer;

// Checks that only make sense against the Docker/Apache image (APP_URL set):
// source files must not be reachable, security headers are sent.
final class ProductionServerTest extends FeatureTestCase
{
    protected function setUp(): void
    {
        if (!AppServer::usingExternalServer()) {
            $this->markTestSkipped('only runs against the Docker image (set APP_URL)');
        }
    }

    public function testSourceFilesAreNotServed(): void
    {
        $b = $this->guest();
        foreach (['/config/db.php', '/config/helpers.php', '/database/schema.sql', '/database/install.php', '/models/User.php', '/views/layouts/header.php'] as $path) {
            $res = $b->get($path);
            $this->assertSame(404, $res->status, $path);
            $this->assertStringContainsString('Page not found', $res->body, $path);
        }
        // Apache itself refuses dot-files
        $res = $b->get('/.htaccess');
        $this->assertContains($res->status, [403, 404]);
        $this->assertStringNotContainsString('RewriteEngine', $res->body);
    }

    public function testSecurityHeaders(): void
    {
        $res = $this->guest()->get('/');
        $this->assertSame('nosniff', $res->header('x-content-type-options'));
        $this->assertSame('SAMEORIGIN', $res->header('x-frame-options'));
        $this->assertNull($res->header('x-powered-by'), 'PHP version is not advertised');
    }

    public function testNoDirectoryListings(): void
    {
        $res = $this->guest()->get('/public/uploads/');
        $this->assertStringNotContainsString('Index of', $res->body);
        $this->assertNotSame(200, $res->status);
    }

    public function testHttpsIsDetectedBehindTheProxy(): void
    {
        $b = $this->browser();
        $res = $b->request('GET', '/', null, ['X-Forwarded-Proto: https']);
        $cookie = implode("\n", $res->headers['set-cookie'] ?? []);
        $this->assertStringContainsStringIgnoringCase('secure', $cookie, 'session cookie is Secure on https');
    }
}
