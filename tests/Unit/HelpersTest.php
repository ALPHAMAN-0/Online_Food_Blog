<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// MVC/config/helpers.php (BASE_URL is "/foodly" in the test bootstrap)
final class HelpersTest extends TestCase
{
    private array $serverBackup;

    protected function setUp(): void
    {
        $this->serverBackup = $_SERVER;
        $_SESSION = [];
        putenv('UPLOAD_DRIVER');
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->serverBackup;
        $_SESSION = [];
        putenv('UPLOAD_DRIVER');
    }

    public function testUrlPrefixesTheBaseUrl(): void
    {
        $this->assertSame('/foodly/', url());
        $this->assertSame('/foodly/restaurants/5', url('restaurants/5'));
        $this->assertSame('/foodly/login', url('/login'));
    }

    public function testAssetPointsIntoPublic(): void
    {
        $this->assertSame('/foodly/public/css/style.css', asset('css/style.css'));
        $this->assertSame('/foodly/public/js/main.js', asset('/js/main.js'));
    }

    public static function uploadUrls(): array
    {
        return [
            'empty'           => [null, ''],
            'empty string'    => ['', ''],
            'absolute https'  => ['https://images.unsplash.com/x.jpg', 'https://images.unsplash.com/x.jpg'],
            'absolute http'   => ['HTTP://example.com/a.png', 'HTTP://example.com/a.png'],
            'stored file'     => ['/public/uploads/menu/img_1.png', '/foodly/public/uploads/menu/img_1.png'],
            'no leading /'    => ['public/uploads/menu/img_1.png', '/foodly/public/uploads/menu/img_1.png'],
            'database image'  => ['/media/12', '/foodly/media/12'],
        ];
    }

    #[DataProvider('uploadUrls')]
    public function testUploadUrl(?string $stored, string $expected): void
    {
        $this->assertSame($expected, upload_url($stored));
    }

    public function testEscapesHtml(): void
    {
        $this->assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
        $this->assertSame('Grandma&#039;s', e("Grandma's"));
        $this->assertSame('', e(null));
    }

    public function testFlashStoresAndReadsOnce(): void
    {
        flash('flash_success', 'Saved!');
        $this->assertSame('Saved!', $_SESSION['flash_success']);
        $this->assertSame('Saved!', flash('flash_success'));
        $this->assertNull(flash('flash_success'), 'a flash message is shown only once');
        $this->assertNull(flash('never_set'));
    }

    public function testColorFromNameIsStableHsl(): void
    {
        $this->assertSame(color_from_name('Sara Ahmed'), color_from_name('Sara Ahmed'));
        $this->assertMatchesRegularExpression('/^hsl\(\d{1,3}, 55%, 60%\)$/', color_from_name('Sara Ahmed'));
        $this->assertNotSame(color_from_name('Sara Ahmed'), color_from_name('Tariq Khan'));
    }

    public function testNiceDate(): void
    {
        $this->assertSame('Nov 5, 2026 3:07 pm', nice_date('2026-11-05 15:07:00'));
        $this->assertSame('Jan 1, 2026 12:00 am', nice_date('2026-01-01 00:00:00'));
    }

    public function testIsHttpsDirectAndBehindProxy(): void
    {
        unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO']);
        $this->assertFalse(is_https());

        $_SERVER['HTTPS'] = 'on';
        $this->assertTrue(is_https());
        $_SERVER['HTTPS'] = 'off';
        $this->assertFalse(is_https());

        unset($_SERVER['HTTPS']);
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
        $this->assertTrue(is_https(), 'Vercel/Render terminate TLS and forward the scheme');
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https, http';
        $this->assertTrue(is_https());
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http';
        $this->assertFalse(is_https());
    }

    public function testUploadDriverDefaultsToFiles(): void
    {
        $this->assertSame('fs', upload_driver());
        putenv('UPLOAD_DRIVER=db');
        $this->assertSame('db', upload_driver());
        putenv('UPLOAD_DRIVER=something-else');
        $this->assertSame('fs', upload_driver());
    }

    // ---- upload_image(): every branch that does not need a real HTTP upload

    private function fileArray(string $path, int $error = UPLOAD_ERR_OK, ?int $size = null): array
    {
        return ['name' => basename($path), 'type' => 'image/png', 'tmp_name' => $path, 'error' => $error, 'size' => $size ?? filesize($path)];
    }

    public function testUploadImageWithoutFileReturnsFalse(): void
    {
        $this->assertFalse(upload_image(null, 'menu'));
        $this->assertFalse(upload_image([], 'menu'));
        $this->assertFalse(upload_image(['name' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0], 'menu'));
    }

    public function testUploadImageReportsPhpSizeLimit(): void
    {
        $file = ['name' => 'big.png', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE, 'size' => 0];
        $this->assertSame(['error' => 'File too big. Max 2MB.'], upload_image($file, 'menu'));
        $file['error'] = UPLOAD_ERR_FORM_SIZE;
        $this->assertSame(['error' => 'File too big. Max 2MB.'], upload_image($file, 'menu'));
    }

    public function testUploadImageReportsOtherUploadErrors(): void
    {
        $file = ['name' => 'x.png', 'tmp_name' => '', 'error' => UPLOAD_ERR_PARTIAL, 'size' => 0];
        $this->assertSame(['error' => 'Upload failed. Please try again.'], upload_image($file, 'menu'));
    }

    public function testUploadImageRejectsFilesOver2Mb(): void
    {
        $png = \Tests\Support\Browser::png();
        $res = upload_image($this->fileArray($png, UPLOAD_ERR_OK, 2 * 1024 * 1024 + 1), 'menu');
        $this->assertSame(['error' => 'File too big. Max 2MB.'], $res);
        unlink($png);
    }

    public function testUploadImageRejectsNonImages(): void
    {
        $txt = tempnam(sys_get_temp_dir(), 'txt');
        file_put_contents($txt, "<?php echo 'not an image';");
        $this->assertSame(['error' => 'Only JPEG/PNG allowed.'], upload_image($this->fileArray($txt), 'menu'));
        unlink($txt);
    }

    public function testUploadImageRejectsGif(): void
    {
        $gif = tempnam(sys_get_temp_dir(), 'gif');
        imagegif(imagecreatetruecolor(2, 2), $gif);
        $this->assertSame(['error' => 'Only JPEG/PNG allowed.'], upload_image($this->fileArray($gif), 'menu'));
        unlink($gif);
    }

    public function testUploadImageRefusesFilesThatWereNotUploaded(): void
    {
        // a valid PNG that did not come from an HTTP upload must not be stored
        $png = \Tests\Support\Browser::png();
        $this->assertSame(['error' => 'Failed to save upload.'], @upload_image($this->fileArray($png), 'menu'));
        putenv('UPLOAD_DRIVER=db');
        $this->assertSame(['error' => 'Failed to save upload.'], upload_image($this->fileArray($png), 'menu'));
        unlink($png);
    }

    public function testUploadImageRefusesOddFolderNames(): void
    {
        $png = \Tests\Support\Browser::png();
        $this->assertSame(['error' => 'Failed to save upload.'], upload_image($this->fileArray($png), '../../etc'));
        unlink($png);
    }
}
