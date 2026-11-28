<?php

namespace Tests\Feature;

use Tests\Support\Browser;
use Tests\Support\TestDatabase;

// admin dashboard, restaurant + menu CRUD (with images), member moderation
final class AdminTest extends FeatureTestCase
{
    private function newRestaurant(string $name = 'Temp Diner'): int
    {
        TestDatabase::pdo()->prepare("INSERT INTO restaurants (name, location, area, short_background, goals) VALUES (?, 'Dhaka', 'Banani', '', '')")->execute([$name]);
        return (int)TestDatabase::pdo()->lastInsertId();
    }

    private function newMenuItem(int $restaurantId, string $name = 'Temp Dish'): int
    {
        TestDatabase::pdo()->prepare("INSERT INTO menu_items (restaurant_id, name, description, price) VALUES (?, ?, '', 100)")->execute([$restaurantId, $name]);
        return (int)TestDatabase::pdo()->lastInsertId();
    }

    // ---- access control

    public function testGuestsAreSentToLogin(): void
    {
        foreach (['/admin', '/admin/dashboard', '/admin/restaurants', '/admin/restaurants/new', '/admin/menu/list/1', '/admin/members'] as $page) {
            $this->assertRedirect($this->guest()->get($page), '/login');
        }
    }

    public function testMembersAreRefused(): void
    {
        $b = $this->sara();
        foreach (['/admin/dashboard', '/admin/restaurants', '/admin/restaurants/edit/1', '/admin/menu/new/1', '/admin/members'] as $page) {
            $res = $b->get($page);
            $this->assertSame(403, $res->status, $page);
            $this->assertStringContainsString('Access denied. Admins only.', $res->body);
        }
        $this->assertSame(403, $b->post('/admin/restaurants/new', ['name' => 'X', 'location' => 'Y', 'area' => 'Z'])->status);
        $this->assertSame(403, $b->post('/admin/members/delete/3')->status);
        $this->assertSame(3, (int)TestDatabase::scalar("SELECT id FROM users WHERE id = 3"), 'member was not deleted');
    }

    // ---- dashboard

    public function testDashboardCounts(): void
    {
        TestDatabase::reset();
        $res = $this->admin()->get('/admin/dashboard');
        $this->assertOk($res);
        $this->assertSame('Admin Dashboard - Foodly', $res->title());
        preg_match_all('#<div class="value">(\d+)</div>#', $res->body, $m);
        // restaurants, menu items, item reviews, restaurant reviews, food posts
        $this->assertSame(['3', '9', '4', '0', '1'], $m[1]);
        $this->assertStringContainsString('class="active"', $res->body, 'menu highlights the page');
        $this->assertOk($this->admin()->get('/admin'));
    }

    // ---- restaurants

    public function testRestaurantList(): void
    {
        $res = $this->admin()->get('/admin/restaurants');
        $this->assertOk($res);
        $this->assertStringContainsString('Spice Route', $res->body);
        $this->assertStringContainsString('method="post" action="/admin/restaurants/delete/1"', $res->body, 'delete is a POST form');
        $this->assertStringContainsString('href="/admin/menu/list/1"', $res->body);
    }

    public function testCreateRestaurantValidation(): void
    {
        $b = $this->admin();
        $this->assertOk($b->get('/admin/restaurants/new'));
        $res = $b->post('/admin/restaurants/new', ['name' => '', 'location' => '', 'area' => '']);
        $this->assertOk($res);
        foreach (['Name is required.', 'Location is required.', 'Area is required.'] as $msg) {
            $this->assertStringContainsString($msg, $res->body);
        }
        $res = $b->post('/admin/restaurants/new', ['name' => str_repeat('n', 151), 'location' => str_repeat('l', 151), 'area' => str_repeat('a', 151)]);
        $this->assertOk($res);
        $this->assertStringContainsString('Name too long.', $res->body);
        $this->assertStringContainsString('Location too long', $res->body);
        $this->assertStringContainsString('Area too long', $res->body);
    }

    public function testCreateRestaurant(): void
    {
        $b = $this->admin();
        $res = $b->post('/admin/restaurants/new', [
            'name' => 'Kacchi Bhai', 'location' => 'Dhaka', 'area' => 'Mirpur',
            'short_background' => 'Famous kacchi', 'goals' => 'Fair prices',
        ]);
        $this->assertRedirect($res, '/admin/restaurants');
        $this->assertFlash($b, 'Restaurant added.', '/admin/restaurants');
        $r = TestDatabase::row("SELECT * FROM restaurants WHERE name = 'Kacchi Bhai'");
        $this->assertSame(['Dhaka', 'Mirpur', 'Famous kacchi', 'Fair prices'], [$r['location'], $r['area'], $r['short_background'], $r['goals']]);
        $this->assertStringContainsString('Kacchi Bhai', $this->guest()->get('/restaurants')->body, 'visible to the public');
    }

    public function testEditRestaurant(): void
    {
        $id = $this->newRestaurant('Before Edit');
        $b = $this->admin();
        $form = $b->get("/admin/restaurants/edit/$id");
        $this->assertOk($form);
        $this->assertStringContainsString('value="Before Edit"', $form->body);

        $res = $b->post("/admin/restaurants/edit/$id", ['name' => 'After Edit', 'location' => 'Khulna', 'area' => 'Sonadanga', 'short_background' => 'b', 'goals' => 'g']);
        $this->assertRedirect($res, '/admin/restaurants');
        $this->assertFlash($b, 'Restaurant updated.', '/admin/restaurants');
        $this->assertSame('After Edit', TestDatabase::scalar('SELECT name FROM restaurants WHERE id = ?', [$id]));
        $this->assertSame('Khulna', TestDatabase::scalar('SELECT location FROM restaurants WHERE id = ?', [$id]));
    }

    public function testEditMissingRestaurantIs404(): void
    {
        $this->assertSame(404, $this->admin()->get('/admin/restaurants/edit/999999')->status);
    }

    public function testDeleteRestaurantNeedsPostAndToken(): void
    {
        $id = $this->newRestaurant();
        $b = $this->admin();
        $this->assertSame(405, $b->get("/admin/restaurants/delete/$id")->status, 'a plain link/GET must not delete');
        $this->assertSame(403, $b->post("/admin/restaurants/delete/$id", [], false)->status);
        $this->assertNotFalse(TestDatabase::row('SELECT id FROM restaurants WHERE id = ?', [$id]));
    }

    public function testDeleteRestaurantAlsoDeletesItsMenu(): void
    {
        $id = $this->newRestaurant();
        $item = $this->newMenuItem($id);
        $b = $this->admin();
        $res = $b->post("/admin/restaurants/delete/$id");
        $this->assertRedirect($res, '/admin/restaurants');
        $this->assertFlash($b, 'Restaurant deleted.', '/admin/restaurants');
        $this->assertFalse(TestDatabase::row('SELECT id FROM restaurants WHERE id = ?', [$id]));
        $this->assertFalse(TestDatabase::row('SELECT id FROM menu_items WHERE id = ?', [$item]));
    }

    // ---- menu items

    public function testMenuList(): void
    {
        $res = $this->admin()->get('/admin/menu/list/1');
        $this->assertOk($res);
        $this->assertSame('Menu - Spice Route - Foodly', $res->title());
        $this->assertStringContainsString('Beef Bhuna', $res->body);
        $this->assertStringContainsString('method="post" action="/admin/menu/delete/1"', $res->body);
        $this->assertSame(404, $this->admin()->get('/admin/menu/list/999999')->status);
    }

    public function testCreateMenuItemValidation(): void
    {
        $b = $this->admin();
        $this->assertOk($b->get('/admin/menu/new/1'));
        $this->assertSame(404, $b->get('/admin/menu/new/999999')->status);

        $res = $b->post('/admin/menu/new/1', ['name' => '', 'description' => '', 'price' => '0']);
        $this->assertStringContainsString('Name is required.', $res->body);
        $this->assertStringContainsString('Price must be greater than 0.', $res->body);

        $res = $b->post('/admin/menu/new/1', ['name' => 'X', 'description' => '', 'price' => 'abc']);
        $this->assertStringContainsString('Price must be greater than 0.', $res->body);

        $res = $b->post('/admin/menu/new/1', ['name' => str_repeat('n', 151), 'description' => '', 'price' => '1000000000']);
        $this->assertOk($res);
        $this->assertStringContainsString('Name too long', $res->body);
        $this->assertStringContainsString('Price is too large.', $res->body);
    }

    public function testCreateMenuItemWithImage(): void
    {
        $rid = $this->newRestaurant();
        $b = $this->admin();
        $png = Browser::png(16, 16);
        $res = $b->post("/admin/menu/new/$rid", ['name' => 'Fuchka', 'description' => 'Crunchy', 'price' => '60.5', 'image' => Browser::upload($png)]);
        $this->assertRedirect($res, "/admin/menu/list/$rid");
        $this->assertFlash($b, 'Menu item added.', "/admin/menu/list/$rid");

        $it = TestDatabase::row("SELECT * FROM menu_items WHERE restaurant_id = ? AND name = 'Fuchka'", [$rid]);
        $this->assertSame('60.50', (string)$it['price']);
        $this->assertMatchesRegularExpression('#^/media/\d+$#', $it['image_path']);

        $page = $this->guest()->get('/menu/' . $it['id']);
        $this->assertOk($page);
        $this->assertStringContainsString('src="' . $it['image_path'] . '"', $page->body);
        $img = $this->guest()->get($it['image_path']);
        $this->assertSame('image/png', $img->header('content-type'));
        $this->assertSame(file_get_contents($png), $img->body);
        unlink($png);
    }

    public function testCreateMenuItemWithoutImage(): void
    {
        $rid = $this->newRestaurant();
        $this->admin()->post("/admin/menu/new/$rid", ['name' => 'Plain Rice', 'description' => '', 'price' => '30']);
        $this->assertNull(TestDatabase::scalar("SELECT image_path FROM menu_items WHERE restaurant_id = ? AND name = 'Plain Rice'", [$rid]));
    }

    public function testMenuImageMustBeJpegOrPng(): void
    {
        $rid = $this->newRestaurant();
        $txt = tempnam(sys_get_temp_dir(), 'txt');
        file_put_contents($txt, 'hello');
        $res = $this->admin()->post("/admin/menu/new/$rid", ['name' => 'Bad Image', 'description' => '', 'price' => '10', 'image' => Browser::upload($txt, 'image/png', 'x.png')]);
        $this->assertOk($res);
        $this->assertStringContainsString('Only JPEG/PNG allowed.', $res->body);
        $this->assertFalse(TestDatabase::row("SELECT id FROM menu_items WHERE name = 'Bad Image'"));
        unlink($txt);
    }

    public function testEditMenuItem(): void
    {
        $rid = $this->newRestaurant();
        $id = $this->newMenuItem($rid, 'Dish v1');
        TestDatabase::pdo()->prepare("UPDATE menu_items SET image_path = 'https://example.com/a.jpg' WHERE id = ?")->execute([$id]);
        $b = $this->admin();

        $form = $b->get("/admin/menu/edit/$id");
        $this->assertOk($form);
        $this->assertStringContainsString('value="Dish v1"', $form->body);

        $res = $b->post("/admin/menu/edit/$id", ['name' => 'Dish v2', 'description' => 'better', 'price' => '150']);
        $this->assertRedirect($res, "/admin/menu/list/$rid");
        $it = TestDatabase::row('SELECT * FROM menu_items WHERE id = ?', [$id]);
        $this->assertSame(['Dish v2', 'better', '150.00', 'https://example.com/a.jpg'], [$it['name'], $it['description'], (string)$it['price'], $it['image_path']],
            'image kept when no new one is uploaded');

        $png = Browser::png();
        $b->post("/admin/menu/edit/$id", ['name' => 'Dish v3', 'description' => '', 'price' => '150', 'image' => Browser::upload($png)]);
        $this->assertMatchesRegularExpression('#^/media/\d+$#', TestDatabase::scalar('SELECT image_path FROM menu_items WHERE id = ?', [$id]));
        $this->assertSame(404, $b->get('/admin/menu/edit/999999')->status);
        unlink($png);
    }

    public function testDeleteMenuItem(): void
    {
        $rid = $this->newRestaurant();
        $id = $this->newMenuItem($rid);
        TestDatabase::pdo()->prepare("INSERT INTO reviews (menu_item_id, user_id, comment) VALUES (?, 2, 'gone soon')")->execute([$id]);
        $b = $this->admin();

        $this->assertSame(405, $b->get("/admin/menu/delete/$id")->status);
        $res = $b->post("/admin/menu/delete/$id");
        $this->assertRedirect($res, "/admin/menu/list/$rid");
        $this->assertFlash($b, 'Menu item deleted.', "/admin/menu/list/$rid");
        $this->assertFalse(TestDatabase::row('SELECT id FROM menu_items WHERE id = ?', [$id]));
        $this->assertSame(0, (int)TestDatabase::scalar('SELECT COUNT(*) FROM reviews WHERE menu_item_id = ?', [$id]));

        $res = $b->post('/admin/menu/delete/999999');
        $this->assertRedirect($res, '/admin/restaurants');
        $this->assertFlash($b, 'Item not found.', '/admin/restaurants');
    }

    // ---- members

    public function testMembersList(): void
    {
        $res = $this->admin()->get('/admin/members');
        $this->assertOk($res);
        $this->assertStringContainsString('sara@foodly.com', $res->body);
        $this->assertStringContainsString('tariq@foodly.com', $res->body);
        $this->assertStringNotContainsString('admin@foodly.com', $res->body);
    }

    public function testDeleteMemberRemovesTheirContent(): void
    {
        [$member, $id] = $this->newMember('Leaving Member');
        $member->post('/api/reviews/add', ['menu_item_id' => 2, 'comment' => 'bye']);
        $this->assertSame(1, (int)TestDatabase::scalar('SELECT COUNT(*) FROM reviews WHERE user_id = ?', [$id]));

        $b = $this->admin();
        $this->assertSame(405, $b->get("/admin/members/delete/$id")->status);
        $res = $b->post("/admin/members/delete/$id");
        $this->assertRedirect($res, '/admin/members');
        $this->assertFlash($b, 'Member removed.', '/admin/members');
        $this->assertFalse(TestDatabase::row('SELECT id FROM users WHERE id = ?', [$id]));
        $this->assertSame(0, (int)TestDatabase::scalar('SELECT COUNT(*) FROM reviews WHERE user_id = ?', [$id]));
        $this->assertRedirect($member->get('/profile'), '/logout', 'their old session no longer works');
    }

    public function testAdminsCannotBeDeletedFromTheMembersPage(): void
    {
        $b = $this->admin();
        $b->post('/admin/members/delete/1');
        $this->assertFlash($b, 'Could not delete that user (admins are not removable here).', '/admin/members');
        $this->assertSame('admin', TestDatabase::scalar('SELECT role FROM users WHERE id = 1'));
    }
}
