<?php

namespace Tests\Live;

use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\TestCase;
use Tests\Support\Browser;
use Tests\Support\Response;

// End-to-end check of the deployed site, over HTTP only (no database access).
// Walks every feature as a fresh member and as the admin, and removes
// everything it created at the end.
//
//   LIVE_URL=https://online-food-blog.vercel.app LIVE_ADMIN_PASSWORD=... vendor/bin/phpunit --testsuite live
final class LiveSiteTest extends TestCase
{
    private static string $url = '';
    private static ?Browser $member = null;
    private static ?Browser $admin = null;
    private static string $tag = '';
    private static string $email = '';
    private static array $cleanup = ['restaurants' => [], 'members' => [], 'posts' => []];

    public static function setUpBeforeClass(): void
    {
        self::$url = rtrim((string)getenv('LIVE_URL'), '/');
        self::$tag = 'livetest-' . bin2hex(random_bytes(3));
        self::$email = self::$tag . '@example.com';
    }

    protected function setUp(): void
    {
        if (self::$url === '') {
            $this->markTestSkipped('set LIVE_URL to check the deployed site');
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$url === '' || !getenv('LIVE_ADMIN_PASSWORD')) {
            return;
        }
        // remove anything a failed test may have left behind
        $admin = new Browser(self::$url);
        $admin->login('admin@foodly.com', getenv('LIVE_ADMIN_PASSWORD'));
        foreach (self::$cleanup['posts'] as $id) {
            $admin->delete("/api/admin/posts/$id");
        }
        foreach (self::$cleanup['restaurants'] as $id) {
            $admin->post("/admin/restaurants/delete/$id");
        }
        $members = $admin->get('/admin/members')->body;
        if (preg_match('#' . preg_quote(self::$email, '#') . '.*?action="/admin/members/delete/(\d+)"#s', $members, $m)) {
            $admin->post('/admin/members/delete/' . $m[1]);
        }
    }

    private function ok(Response $res, string $what): Response
    {
        $this->assertSame(200, $res->status, "$what: HTTP {$res->status} " . substr(strip_tags($res->body), 0, 200));
        return $res;
    }

    private function redirects(Response $res, string $to, string $what): void
    {
        $this->assertContains($res->status, [302, 303], "$what: HTTP {$res->status} " . substr(strip_tags($res->body), 0, 200));
        $this->assertSame($to, $res->location(), $what);
    }

    private function admin(): Browser
    {
        if (!getenv('LIVE_ADMIN_PASSWORD')) {
            $this->markTestSkipped('set LIVE_ADMIN_PASSWORD for the admin checks');
        }
        if (self::$admin === null) {
            self::$admin = new Browser(self::$url);
            $this->redirects(self::$admin->login('admin@foodly.com', getenv('LIVE_ADMIN_PASSWORD')), '/admin/dashboard', 'admin login');
        }
        return self::$admin;
    }

    // ------------------------------------------------------------ visitor

    public function testPublicPages(): void
    {
        $b = new Browser(self::$url);
        $home = $this->ok($b->get('/'), 'home');
        $this->assertSame('Home - Foodly', $home->title());
        $this->assertStringContainsString('Spice Route', $home->body);

        $list = $this->ok($b->get('/restaurants'), 'restaurant list');
        $this->assertMatchesRegularExpression('#href="/restaurants/\d+"#', $list->body);
        preg_match('#href="/restaurants/(\d+)"#', $list->body, $m);
        $rest = $this->ok($b->get('/restaurants/' . $m[1]), 'restaurant page');
        $this->assertMatchesRegularExpression('#href="/menu/\d+"#', $rest->body);
        preg_match('#href="/menu/(\d+)"#', $rest->body, $m);
        $this->ok($b->get('/menu/' . $m[1]), 'menu item page');

        $this->ok($b->get('/food-experience'), 'food experience list');
        $this->ok($b->get('/login'), 'login page');
        $this->ok($b->get('/register'), 'register page');
        $this->assertSame(404, $b->get('/restaurants/999999999')->status);
        $this->assertSame(404, $b->get('/no-such-page')->status);
    }

    public function testStaticFilesAndSecurity(): void
    {
        $b = new Browser(self::$url);
        $css = $this->ok($b->get('/public/css/style.css'), 'css');
        $this->assertStringStartsWith('text/css', $css->header('content-type'));
        $this->ok($b->get('/public/js/main.js'), 'js');

        foreach (['/config/db.php', '/database/schema.sql', '/database/install.php', '/models/User.php'] as $path) {
            $res = $b->get($path);
            $this->assertSame(404, $res->status, "$path must not be served");
            $this->assertStringNotContainsString('<?php', $res->body);
        }
        $home = (new Browser(self::$url))->get('/'); // fresh visitor, so a session cookie is set
        $this->assertSame('nosniff', $home->header('x-content-type-options'));
        $this->assertSame('SAMEORIGIN', $home->header('x-frame-options'));
        $cookie = implode("\n", $home->headers['set-cookie'] ?? []);
        $this->assertStringContainsStringIgnoringCase('secure', $cookie, 'session cookie is Secure over https');
        $this->assertStringContainsStringIgnoringCase('httponly', $cookie);
    }

    public function testSearchApi(): void
    {
        $b = new Browser(self::$url);
        $data = $b->get('/api/search?q=beef')->json();
        $this->assertContains('Beef Bhuna', array_column($data['items'], 'name'));
        $data = $b->get('/api/search?location=Chittagong')->json();
        $this->assertContains('Old Town Grill', array_column($data['restaurants'], 'name'));
    }

    // ------------------------------------------------------------ member

    public function testRegisterAndLogin(): void
    {
        $b = new Browser(self::$url);
        $b->get('/register');
        $bad = $b->post('/register', ['name' => '', 'email' => 'x', 'password' => 'short', 'password_confirm' => 'nope']);
        $this->assertStringContainsString('Name is required.', $bad->body);

        $res = $b->post('/register', ['name' => 'Live Test', 'email' => self::$email, 'password' => 'livepass123', 'password_confirm' => 'livepass123']);
        $this->redirects($res, '/login', 'register');

        $wrong = (new Browser(self::$url))->login(self::$email, 'not-the-password');
        $this->assertStringContainsString('Invalid email or password.', $wrong->body);

        $member = new Browser(self::$url);
        $this->redirects($member->login(self::$email, 'livepass123', true), '/', 'login');
        $this->assertNotNull($member->cookie('remember_token'));
        $this->assertStringContainsString('Welcome back, Live Test!', $member->get('/')->body);
        self::$member = $member;

        // the "remember me" cookie alone logs a new browser in
        $later = new Browser(self::$url);
        $later->setCookie('remember_token', $member->cookie('remember_token'));
        $this->assertStringContainsString(self::$email, $this->ok($later->get('/profile'), 'remember me')->body);
    }

    #[Depends('testRegisterAndLogin')]
    public function testSessionSurvivesManyRequests(): void
    {
        // serverless instances come and go; sessions live in the database
        for ($i = 0; $i < 5; $i++) {
            $this->ok(self::$member->get('/profile'), "profile request $i");
        }
    }

    #[Depends('testRegisterAndLogin')]
    public function testProfileAndPhotoUpload(): void
    {
        $b = self::$member;
        $png = Browser::png(12, 12);
        $res = $b->post('/profile/update', ['name' => 'Live Tester', 'email' => self::$email, 'picture' => Browser::upload($png)]);
        $this->redirects($res, '/profile', 'profile update');
        $page = $b->get('/profile');
        $this->assertStringContainsString('Profile updated.', $page->body);
        $this->assertMatchesRegularExpression('#src="(/media/\d+)"#', $page->body);
        preg_match('#src="(/media/\d+)"#', $page->body, $m);
        $img = (new Browser(self::$url))->get($m[1]);
        $this->assertSame(200, $img->status);
        $this->assertSame('image/png', $img->header('content-type'));
        $this->assertSame(file_get_contents($png), $img->body, 'stored image comes back byte for byte');
        unlink($png);

        $fake = tempnam(sys_get_temp_dir(), 'fake');
        file_put_contents($fake, 'not an image');
        $b->post('/profile/update', ['name' => 'Live Tester', 'email' => self::$email, 'picture' => Browser::upload($fake)]);
        $this->assertStringContainsString('Only JPEG/PNG allowed.', $b->get('/profile')->body);
        unlink($fake);
    }

    #[Depends('testRegisterAndLogin')]
    public function testMenuItemReviews(): void
    {
        $b = self::$member;
        preg_match('#href="/menu/(\d+)"#', $b->get('/restaurants/' . $this->firstRestaurantId())->body, $m);
        $menuId = (int)$m[1];

        $res = $b->post('/api/reviews/add', ['menu_item_id' => $menuId, 'comment' => 'Live review ' . self::$tag]);
        $data = $this->ok($res, 'add review')->json();
        $this->assertTrue($data['ok']);
        $this->assertStringContainsString('Live review ' . self::$tag, $b->get("/menu/$menuId")->body);
        $this->assertStringContainsString('class="del-review"', $b->get("/menu/$menuId")->body, 'delete button is wired to the JS');

        $this->assertSame(400, $b->post('/api/reviews/add', ['menu_item_id' => $menuId, 'comment' => ''])->status);
        $this->assertSame(403, $b->post('/api/reviews/add', ['menu_item_id' => $menuId, 'comment' => 'x', 'csrf_token' => 'forged'])->status);

        $this->assertSame(['ok' => true], $b->delete('/api/reviews/' . $data['review']['id'])->json());
        $this->assertStringNotContainsString('Live review ' . self::$tag, $b->get("/menu/$menuId")->body);
    }

    #[Depends('testRegisterAndLogin')]
    public function testRestaurantReviews(): void
    {
        $b = self::$member;
        $rid = $this->firstRestaurantId();
        $data = $this->ok($b->post('/api/restaurant-reviews/add', ['restaurant_id' => $rid, 'comment' => 'Live place review ' . self::$tag]), 'add restaurant review')->json();
        $this->assertTrue($data['ok']);
        $this->assertStringContainsString('Live place review ' . self::$tag, $b->get("/restaurants/$rid")->body);
        $this->assertSame(['ok' => true], $b->delete('/api/restaurant-reviews/' . $data['review']['id'])->json());
    }

    #[Depends('testRegisterAndLogin')]
    public function testFoodExperiencePostAndComments(): void
    {
        $b = self::$member;
        $this->ok($b->get('/food-experience/new'), 'new post form');
        $res = $b->post('/food-experience/new', ['title' => 'Live post ' . self::$tag, 'content' => 'Tasty', 'post_type' => 'food']);
        $this->assertSame(302, $res->status);
        $this->assertMatchesRegularExpression('#^/food-experience/\d+$#', $res->location());
        $id = (int)substr($res->location(), strlen('/food-experience/'));
        self::$cleanup['posts'][] = $id;

        $res = $b->post("/food-experience/edit/$id", ['title' => 'Live post edited ' . self::$tag, 'content' => 'Tastier', 'post_type' => 'food', 'restaurant_id' => '', 'menu_item_id' => '']);
        $this->redirects($res, "/food-experience/$id", 'edit post');
        $this->assertStringContainsString('Live post edited ' . self::$tag, $b->get("/food-experience/$id")->body);

        $c = $this->ok($b->post('/api/food-exp/comments/add', ['post_id' => $id, 'comment' => 'Live comment']), 'comment')->json();
        $this->assertTrue($c['ok']);
        $this->assertSame(['ok' => true], $b->delete('/api/food-exp/comments/' . $c['comment']['id'])->json());

        $this->assertSame(405, $b->get("/food-experience/delete/$id")->status, 'GET must not delete');
        $this->redirects($b->post("/food-experience/delete/$id"), '/food-experience', 'delete post');
        $this->assertSame(404, $b->get("/food-experience/$id")->status);
        self::$cleanup['posts'] = [];
    }

    #[Depends('testRegisterAndLogin')]
    public function testMemberCannotUseAdminPages(): void
    {
        $this->assertSame(403, self::$member->get('/admin/dashboard')->status);
        $this->assertSame(403, self::$member->delete('/api/admin/reviews/1')->status);
    }

    // ------------------------------------------------------------ admin

    public function testAdminDashboard(): void
    {
        $res = $this->ok($this->admin()->get('/admin/dashboard'), 'dashboard');
        preg_match_all('#<div class="value">(\d+)</div>#', $res->body, $m);
        $this->assertCount(5, $m[1]);
        $this->assertGreaterThanOrEqual(3, (int)$m[1][0], 'restaurants');
        $this->ok($this->admin()->get('/admin/members'), 'members page');
    }

    #[Depends('testRegisterAndLogin')]
    public function testAdminRestaurantAndMenuCrud(): void
    {
        $a = $this->admin();
        $name = 'Live Diner ' . self::$tag;
        $this->redirects($a->post('/admin/restaurants/new', ['name' => $name, 'location' => 'Dhaka', 'area' => 'Banani', 'short_background' => 'test', 'goals' => 'test']), '/admin/restaurants', 'create restaurant');
        $list = $a->get('/admin/restaurants')->body;
        $this->assertMatchesRegularExpression('#' . preg_quote($name, '#') . '.*?action="/admin/restaurants/delete/(\d+)"#s', $list);
        preg_match('#' . preg_quote($name, '#') . '.*?action="/admin/restaurants/delete/(\d+)"#s', $list, $m);
        $rid = (int)$m[1];
        self::$cleanup['restaurants'][] = $rid;

        $this->redirects($a->post("/admin/restaurants/edit/$rid", ['name' => $name, 'location' => 'Dhaka', 'area' => 'Gulshan', 'short_background' => 'edited', 'goals' => '']), '/admin/restaurants', 'edit restaurant');
        $this->assertStringContainsString('Gulshan', $a->get("/restaurants/$rid")->body);

        $png = Browser::png(10, 10);
        $this->redirects($a->post("/admin/menu/new/$rid", ['name' => 'Live Dish', 'description' => 'test', 'price' => '99.50', 'image' => Browser::upload($png)]), "/admin/menu/list/$rid", 'add menu item');
        $menu = $a->get("/admin/menu/list/$rid")->body;
        preg_match('#action="/admin/menu/delete/(\d+)"#', $menu, $m);
        $mid = (int)$m[1];
        $page = $a->get("/menu/$mid")->body;
        $this->assertStringContainsString('99.50', $page);
        preg_match('#src="(/media/\d+)"#', $page, $img);
        $this->assertSame(file_get_contents($png), (new Browser(self::$url))->get($img[1])->body);
        unlink($png);

        // a member reviews the new dish; the admin moderates it
        $rev = self::$member->post('/api/reviews/add', ['menu_item_id' => $mid, 'comment' => 'to be moderated'])->json();
        $this->assertTrue($rev['ok']);
        $this->assertSame(['ok' => true], $a->delete('/api/admin/reviews/' . $rev['review']['id'])->json());

        $this->redirects($a->post("/admin/menu/edit/$mid", ['name' => 'Live Dish 2', 'description' => '', 'price' => '120']), "/admin/menu/list/$rid", 'edit menu item');
        $this->redirects($a->post("/admin/menu/delete/$mid"), "/admin/menu/list/$rid", 'delete menu item');
        $this->assertSame(404, $a->get("/menu/$mid")->status);

        // deleting the restaurant also removes its remaining menu (foreign key cascade)
        $a->post("/admin/menu/new/$rid", ['name' => 'Cascade Dish', 'description' => '', 'price' => '10']);
        preg_match('#action="/admin/menu/delete/(\d+)"#', $a->get("/admin/menu/list/$rid")->body, $m);
        $this->assertSame(405, $a->get("/admin/restaurants/delete/$rid")->status, 'GET must not delete');
        $this->redirects($a->post("/admin/restaurants/delete/$rid"), '/admin/restaurants', 'delete restaurant');
        $this->assertSame(404, $a->get("/restaurants/$rid")->status);
        $this->assertSame(404, $a->get('/menu/' . $m[1])->status, 'menu item went with the restaurant');
        self::$cleanup['restaurants'] = [];
    }

    #[Depends('testRegisterAndLogin')]
    public function testPasswordChangeAndLogout(): void
    {
        $b = self::$member;
        $b->post('/profile/password', ['current' => 'livepass123', 'new' => 'livepass456', 'confirm' => 'livepass456']);
        $this->assertStringContainsString('Password changed.', $b->get('/profile')->body);
        $this->redirects($b->get('/logout'), '/', 'logout');
        $this->assertSame(302, $b->get('/profile')->status, 'logged out');
        $again = new Browser(self::$url);
        $this->redirects($again->login(self::$email, 'livepass456'), '/', 'login with new password');
        self::$member = $again;
    }

    #[Depends('testPasswordChangeAndLogout')]
    public function testAdminRemovesTheTestMember(): void
    {
        $a = $this->admin();
        $members = $a->get('/admin/members')->body;
        $this->assertMatchesRegularExpression('#' . preg_quote(self::$email, '#') . '.*?action="/admin/members/delete/(\d+)"#s', $members);
        preg_match('#' . preg_quote(self::$email, '#') . '.*?action="/admin/members/delete/(\d+)"#s', $members, $m);
        $this->redirects($a->post('/admin/members/delete/' . $m[1]), '/admin/members', 'delete member');
        $this->assertStringNotContainsString(self::$email, $a->get('/admin/members')->body);
        $gone = (new Browser(self::$url))->login(self::$email, 'livepass456');
        $this->assertStringContainsString('Invalid email or password.', $gone->body, 'the account is gone');
    }

    private function firstRestaurantId(): int
    {
        preg_match('#href="/restaurants/(\d+)"#', (new Browser(self::$url))->get('/restaurants')->body, $m);
        return (int)$m[1];
    }
}
