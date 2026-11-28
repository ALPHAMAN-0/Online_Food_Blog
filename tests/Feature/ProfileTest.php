<?php

namespace Tests\Feature;

use Tests\Support\Browser;
use Tests\Support\TestDatabase;

final class ProfileTest extends FeatureTestCase
{
    public function testGuestsAreSentToLogin(): void
    {
        $b = $this->guest();
        $this->assertRedirect($b->get('/profile'), '/login');
        $this->assertStringContainsString('Please log in first.', $b->get('/login')->body);
    }

    public function testProfilePage(): void
    {
        $res = $this->sara()->get('/profile');
        $this->assertOk($res);
        $this->assertSame('My Profile - Foodly', $res->title());
        $this->assertStringContainsString('sara@foodly.com', $res->body);
    }

    public function testGetOnUpdateJustGoesBack(): void
    {
        $this->assertRedirect($this->sara()->get('/profile/update'), '/profile');
        $this->assertRedirect($this->sara()->get('/profile/password'), '/profile');
    }

    public function testUpdateNameAndEmail(): void
    {
        [$b, $id] = $this->newMember('Old Name');
        $res = $b->post('/profile/update', ['name' => 'New Name', 'email' => "new$id@example.com"]);
        $this->assertRedirect($res, '/profile');
        $page = $b->get('/profile');
        $this->assertStringContainsString('Profile updated.', $page->body);
        $this->assertStringContainsString('>New Name</a>', $page->body, 'navbar shows the new name');

        $u = TestDatabase::row('SELECT name, email FROM users WHERE id = ?', [$id]);
        $this->assertSame(['name' => 'New Name', 'email' => "new$id@example.com"], $u);
    }

    public function testUpdateValidation(): void
    {
        [$b, $id] = $this->newMember();
        $b->post('/profile/update', ['name' => '', 'email' => 'x@example.com']);
        $this->assertFlash($b, 'Please provide a valid name and email.', '/profile');

        $b->post('/profile/update', ['name' => 'Ok', 'email' => 'broken']);
        $this->assertFlash($b, 'Please provide a valid name and email.', '/profile');

        $b->post('/profile/update', ['name' => 'Ok', 'email' => 'tariq@foodly.com']);
        $this->assertFlash($b, 'That email is already in use.', '/profile');

        $b->post('/profile/update', ['name' => str_repeat('x', 101), 'email' => "ok$id@example.com"]);
        $this->assertFlash($b, 'Name (max 100) or email (max 150) is too long.', '/profile');

        $this->assertSame('Test Member', TestDatabase::scalar('SELECT name FROM users WHERE id = ?', [$id]));
    }

    public function testKeepingYourOwnEmailIsFine(): void
    {
        [$b, $id, $email] = $this->newMember();
        $b->post('/profile/update', ['name' => 'Same Email', 'email' => $email]);
        $this->assertFlash($b, 'Profile updated.', '/profile');
    }

    public function testProfilePictureUpload(): void
    {
        [$b, $id, $email] = $this->newMember();
        $png = Browser::png(8, 8);
        $res = $b->post('/profile/update', ['name' => 'With Photo', 'email' => $email, 'picture' => Browser::upload($png)]);
        $this->assertRedirect($res, '/profile');
        $this->assertFlash($b, 'Profile updated.', '/profile');

        $path = TestDatabase::scalar('SELECT profile_picture FROM users WHERE id = ?', [$id]);
        $this->assertMatchesRegularExpression('#^/media/\d+$#', $path, 'stored in the database');
        $this->assertStringContainsString('src="' . $path . '"', $b->get('/profile')->body);

        $img = $this->guest()->get($path);
        $this->assertOk($img);
        $this->assertSame('image/png', $img->header('content-type'));
        $this->assertSame(file_get_contents($png), $img->body);
        $this->assertStringContainsString('immutable', $img->header('cache-control'));

        // saving again without a new photo keeps the old one
        $b->post('/profile/update', ['name' => 'With Photo', 'email' => $email]);
        $this->assertSame($path, TestDatabase::scalar('SELECT profile_picture FROM users WHERE id = ?', [$id]));
        unlink($png);
    }

    public function testJpegUpload(): void
    {
        [$b, $id, $email] = $this->newMember();
        $jpg = Browser::jpeg();
        $b->post('/profile/update', ['name' => 'Jpeg', 'email' => $email, 'picture' => Browser::upload($jpg, 'image/jpeg', 'me.jpg')]);
        $path = TestDatabase::scalar('SELECT profile_picture FROM users WHERE id = ?', [$id]);
        $this->assertSame('image/jpeg', $this->guest()->get($path)->header('content-type'));
        unlink($jpg);
    }

    public function testPictureMustBeAnImage(): void
    {
        [$b, $id, $email] = $this->newMember();
        $fake = tempnam(sys_get_temp_dir(), 'fake');
        file_put_contents($fake, '<?php phpinfo();');
        $b->post('/profile/update', ['name' => 'Hacker', 'email' => $email, 'picture' => Browser::upload($fake, 'image/png', 'shell.png')]);
        $this->assertFlash($b, 'Only JPEG/PNG allowed.', '/profile');
        $this->assertNull(TestDatabase::scalar('SELECT profile_picture FROM users WHERE id = ?', [$id]));
        $this->assertSame('Test Member', TestDatabase::scalar('SELECT name FROM users WHERE id = ?', [$id]), 'nothing saved');
        unlink($fake);
    }

    public function testPictureOver2MbIsRefused(): void
    {
        [$b, $id, $email] = $this->newMember();
        $big = Browser::png();
        file_put_contents($big, str_repeat("\0", (int)(2.5 * 1024 * 1024)), FILE_APPEND);
        $b->post('/profile/update', ['name' => 'Big', 'email' => $email, 'picture' => Browser::upload($big)]);
        $this->assertFlash($b, 'File too big. Max 2MB.', '/profile');
        $this->assertNull(TestDatabase::scalar('SELECT profile_picture FROM users WHERE id = ?', [$id]));
        unlink($big);
    }

    public function testChangePassword(): void
    {
        [$b, $id, $email] = $this->newMember();

        $b->post('/profile/password', ['current' => 'password123', 'new' => 'short', 'confirm' => 'short']);
        $this->assertFlash($b, 'New password must be at least 8 characters.', '/profile');

        $b->post('/profile/password', ['current' => 'password123', 'new' => 'newpassword1', 'confirm' => 'newpassword2']);
        $this->assertFlash($b, 'New passwords do not match.', '/profile');

        $b->post('/profile/password', ['current' => 'wrong-current', 'new' => 'newpassword1', 'confirm' => 'newpassword1']);
        $this->assertFlash($b, 'Current password is wrong.', '/profile');

        $res = $b->post('/profile/password', ['current' => 'password123', 'new' => 'newpassword1', 'confirm' => 'newpassword1']);
        $this->assertRedirect($res, '/profile');
        $this->assertFlash($b, 'Password changed.', '/profile');

        $this->assertSame(302, $this->browser()->login($email, 'newpassword1')->status);
        $this->assertStringContainsString('Invalid email or password.', $this->browser()->login($email, 'password123')->body);
    }

    public function testProfileFormsNeedCsrf(): void
    {
        $b = $this->sara();
        $this->assertSame(403, $b->post('/profile/update', ['name' => 'X', 'email' => 'x@example.com'], false)->status);
        $this->assertSame(403, $b->post('/profile/password', ['current' => 'member123', 'new' => 'abcdefgh', 'confirm' => 'abcdefgh'], false)->status);
        $this->assertSame('Sara Ahmed', TestDatabase::scalar('SELECT name FROM users WHERE id = 2'));
    }
}
