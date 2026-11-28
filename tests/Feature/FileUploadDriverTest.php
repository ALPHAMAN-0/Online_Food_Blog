<?php

namespace Tests\Feature;

use Tests\Support\AppServer;
use Tests\Support\Browser;
use Tests\Support\TestDatabase;

// The default local setup (XAMPP / php -S): files in public/uploads and
// normal file sessions. Runs on its own php -S server with those settings.
final class FileUploadDriverTest extends FeatureTestCase
{
    private static string $url = '';
    private array $created = [];

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$url = AppServer::start([]); // no SESSION_DRIVER / UPLOAD_DRIVER
    }

    protected function tearDown(): void
    {
        foreach ($this->created as $f) {
            @unlink($f);
        }
    }

    public function testMenuImageIsSavedInPublicUploads(): void
    {
        $b = new Browser(self::$url);
        $this->assertSame(302, $b->login('admin@foodly.com', 'admin123')->status);
        $png = Browser::png(6, 6);
        $res = $b->post('/admin/menu/new/1', ['name' => 'Disk Dish', 'description' => '', 'price' => '10', 'image' => Browser::upload($png)]);
        $this->assertRedirect($res, '/admin/menu/list/1');

        $path = TestDatabase::scalar("SELECT image_path FROM menu_items WHERE name = 'Disk Dish'");
        $this->assertMatchesRegularExpression('#^/public/uploads/menu/img_[0-9a-f.]+\.png$#', $path);
        $file = dirname(__DIR__, 2) . '/MVC' . $path;
        $this->created[] = $file;
        $this->assertFileEquals($png, $file);

        $img = $b->get($path);
        $this->assertSame(200, $img->status);
        $this->assertSame('image/png', $img->header('content-type'));
        $this->assertSame(0, (int)TestDatabase::scalar('SELECT COUNT(*) FROM app_uploads'), 'nothing went to the database');
        unlink($png);
    }

    public function testFileSessionsWork(): void
    {
        $b = new Browser(self::$url);
        $b->login('sara@foodly.com', 'member123');
        $this->assertSame(200, $b->get('/profile')->status);
        $this->assertFalse(TestDatabase::row('SELECT id FROM app_sessions WHERE id = ?', [$b->cookie('PHPSESSID')]));
    }
}
