<?php

namespace Tests\Feature;

use Tests\Support\TestDatabase;

// food experience posts (create / edit / delete) and their AJAX comments
final class FoodExperienceTest extends FeatureTestCase
{
    private function newPost(int $userId, string $title = 'Temp post'): int
    {
        TestDatabase::pdo()->prepare("INSERT INTO food_experience_posts (user_id, title, content, post_type) VALUES (?, ?, 'body', 'food')")->execute([$userId, $title]);
        return (int)TestDatabase::pdo()->lastInsertId();
    }

    private function newComment(int $postId, int $userId, string $text = 'temp comment'): int
    {
        TestDatabase::pdo()->prepare("INSERT INTO food_experience_comments (post_id, user_id, comment) VALUES (?, ?, ?)")->execute([$postId, $userId, $text]);
        return (int)TestDatabase::pdo()->lastInsertId();
    }

    // ---- posts

    public function testGuestCannotCreate(): void
    {
        $this->assertRedirect($this->guest()->get('/food-experience/new'), '/login');
    }

    public function testCreateFormListsRestaurantsAndDishes(): void
    {
        $res = $this->sara()->get('/food-experience/new');
        $this->assertOk($res);
        $this->assertSame('New Food Experience - Foodly', $res->title());
        $this->assertStringContainsString('Spice Route', $res->body);
        $this->assertStringContainsString('Mango Sticky Rice', $res->body);
    }

    public function testCreateValidation(): void
    {
        $b = $this->sara();
        $res = $b->post('/food-experience/new', ['title' => '', 'content' => '', 'post_type' => 'drink']);
        $this->assertOk($res);
        foreach (['Title is required.', 'Content is required.', 'Invalid type.'] as $msg) {
            $this->assertStringContainsString($msg, $res->body);
        }
        $res = $b->post('/food-experience/new', ['title' => 'T', 'content' => 'C', 'post_type' => 'both', 'restaurant_id' => '999999', 'menu_item_id' => '999999']);
        $this->assertStringContainsString('Restaurant not found.', $res->body);
        $this->assertStringContainsString('Menu item not found.', $res->body);

        $res = $b->post('/food-experience/new', ['title' => str_repeat('t', 201), 'content' => 'C', 'post_type' => 'food']);
        $this->assertOk($res);
        $this->assertStringContainsString('Title too long', $res->body);
    }

    public function testMemberPublishesAPost(): void
    {
        $b = $this->tariq();
        $res = $b->post('/food-experience/new', [
            'title' => 'Kebab night', 'content' => "Line one\nLine <b>two</b>", 'post_type' => 'both',
            'restaurant_id' => '3', 'menu_item_id' => '7',
        ]);
        $id = (int)TestDatabase::scalar("SELECT id FROM food_experience_posts WHERE title = 'Kebab night'");
        $this->assertRedirect($res, "/food-experience/$id");

        $page = $b->get("/food-experience/$id");
        $this->assertOk($page);
        $this->assertStringContainsString('Your experience is published.', $page->body);
        $this->assertStringContainsString('Old Town Grill', $page->body);
        $this->assertStringContainsString('Mutton Sheekh', $page->body);
        $this->assertStringContainsString('Line one<br />', $page->body);
        $this->assertStringContainsString('Line &lt;b&gt;two&lt;/b&gt;', $page->body, 'HTML is escaped');
        $this->assertStringContainsString('Kebab night', $this->guest()->get('/food-experience')->body);
    }

    public function testAdminCanPostToo(): void
    {
        $b = $this->admin();
        $res = $b->post('/food-experience/new', ['title' => 'From the admin', 'content' => 'Hello', 'post_type' => 'food']);
        $this->assertSame(302, $res->status);
        $this->assertSame(1, (int)TestDatabase::scalar("SELECT user_id FROM food_experience_posts WHERE title = 'From the admin'"));
    }

    public function testEditOwnPost(): void
    {
        $id = $this->newPost(2, 'Sara draft');
        $b = $this->sara();
        $form = $b->get("/food-experience/edit/$id");
        $this->assertOk($form);
        $this->assertStringContainsString('value="Sara draft"', $form->body);

        $res = $b->post("/food-experience/edit/$id", ['title' => 'Sara final', 'content' => 'Updated', 'post_type' => 'restaurant', 'restaurant_id' => '2', 'menu_item_id' => '']);
        $this->assertRedirect($res, "/food-experience/$id");
        $this->assertFlash($b, 'Post updated.', "/food-experience/$id");
        $p = TestDatabase::row('SELECT * FROM food_experience_posts WHERE id = ?', [$id]);
        $this->assertSame(['Sara final', 'Updated', 'restaurant', 2, null], [$p['title'], $p['content'], $p['post_type'], (int)$p['restaurant_id'], $p['menu_item_id']]);
    }

    public function testEditWithUnknownRestaurantShowsAnErrorInsteadOfCrashing(): void
    {
        $id = $this->newPost(2);
        $res = $this->sara()->post("/food-experience/edit/$id", ['title' => 'T', 'content' => 'C', 'post_type' => 'both', 'restaurant_id' => '999999', 'menu_item_id' => '999998']);
        $this->assertOk($res);
        $this->assertStringContainsString('Restaurant not found.', $res->body);
        $this->assertStringContainsString('Menu item not found.', $res->body);
        $this->assertSame('Temp post', TestDatabase::scalar('SELECT title FROM food_experience_posts WHERE id = ?', [$id]));
    }

    public function testCannotEditSomeoneElsesPost(): void
    {
        $b = $this->tariq();
        $res = $b->get('/food-experience/edit/1');
        $this->assertRedirect($res, '/food-experience');
        $this->assertFlash($b, 'You can only edit your own posts.', '/food-experience');

        $b->post('/food-experience/edit/1', ['title' => 'Hijacked', 'content' => 'x', 'post_type' => 'food']);
        $this->assertSame('A slow Friday lunch at Spice Route', TestDatabase::scalar('SELECT title FROM food_experience_posts WHERE id = 1'));
        $this->assertSame(404, $b->get('/food-experience/edit/999999')->status);
    }

    public function testDeleteOwnPost(): void
    {
        $id = $this->newPost(3);
        $this->newComment($id, 2);
        $b = $this->tariq();
        $this->assertSame(405, $b->get("/food-experience/delete/$id")->status, 'a plain link/GET must not delete');
        $this->assertSame(403, $b->post("/food-experience/delete/$id", [], false)->status);

        $res = $b->post("/food-experience/delete/$id");
        $this->assertRedirect($res, '/food-experience');
        $this->assertFlash($b, 'Post deleted.', '/food-experience');
        $this->assertFalse(TestDatabase::row('SELECT id FROM food_experience_posts WHERE id = ?', [$id]));
        $this->assertSame(0, (int)TestDatabase::scalar('SELECT COUNT(*) FROM food_experience_comments WHERE post_id = ?', [$id]));
    }

    public function testCannotDeleteSomeoneElsesPost(): void
    {
        $b = $this->tariq();
        $b->post('/food-experience/delete/1');
        $this->assertFlash($b, 'You can only delete your own posts.', '/food-experience');
        $this->assertNotFalse(TestDatabase::row('SELECT id FROM food_experience_posts WHERE id = 1'));
    }

    public function testOwnerSeesEditAndDeleteButtons(): void
    {
        $page = $this->sara()->get('/food-experience/1');
        $this->assertStringContainsString('href="/food-experience/edit/1"', $page->body);
        $this->assertStringContainsString('action="/food-experience/delete/1"', $page->body);
        $this->assertStringContainsString('id="comment-form"', $page->body);

        $other = $this->tariq()->get('/food-experience/1');
        $this->assertStringNotContainsString('href="/food-experience/edit/1"', $other->body);

        $admin = $this->admin()->get('/food-experience/1');
        $this->assertStringContainsString('data-fe-admin-delete="1"', $admin->body);
    }

    // ---- comments (AJAX, JSON)

    public function testAddComment(): void
    {
        $b = $this->tariq();
        $res = $b->post('/api/food-exp/comments/add', ['post_id' => 1, 'comment' => 'Going there tonight!']);
        $this->assertOk($res);
        $data = $res->json();
        $this->assertTrue($data['ok']);
        $this->assertSame('Tariq Khan', $data['comment']['author']);
        $this->assertSame('Going there tonight!', $data['comment']['comment']);
        $this->assertSame(3, $data['comment']['user_id']);
        $this->assertStringContainsString('Going there tonight!', $this->guest()->get('/food-experience/1')->body);
    }

    public function testAdminCanComment(): void
    {
        $res = $this->admin()->post('/api/food-exp/comments/add', ['post_id' => 1, 'comment' => 'Admin says hi']);
        $this->assertTrue($res->json()['ok']);
    }

    public function testCommentValidation(): void
    {
        $b = $this->sara();
        $this->assertSame(400, $b->post('/api/food-exp/comments/add', ['post_id' => 1, 'comment' => '   '])->status);
        $res = $b->post('/api/food-exp/comments/add', ['post_id' => 1, 'comment' => str_repeat('x', 501)]);
        $this->assertSame(400, $res->status);
        $this->assertSame('Too long (max 500).', $res->json()['error']);
        $this->assertSame(200, $b->post('/api/food-exp/comments/add', ['post_id' => 1, 'comment' => str_repeat('x', 500)])->status);
        $this->assertSame(404, $b->post('/api/food-exp/comments/add', ['post_id' => 999999, 'comment' => 'hi'])->status);
    }

    public function testGuestCannotComment(): void
    {
        $res = $this->guest()->post('/api/food-exp/comments/add', ['post_id' => 1, 'comment' => 'anon']);
        $this->assertSame(401, $res->status);
        $this->assertSame('Login required.', $res->json()['error']);
    }

    public function testCommentNeedsCsrf(): void
    {
        $res = $this->sara()->post('/api/food-exp/comments/add', ['post_id' => 1, 'comment' => 'x'], false);
        $this->assertSame(403, $res->status);
        $this->assertSame(['ok' => false, 'error' => 'CSRF token mismatch.'], $res->json());
    }

    public function testDeleteOwnComment(): void
    {
        $cid = $this->newComment(1, 2);
        $b = $this->sara();
        $this->assertSame(403, $b->delete("/api/food-exp/comments/$cid", false)->status);
        $res = $b->delete("/api/food-exp/comments/$cid");
        $this->assertSame(['ok' => true], $res->json());
        $this->assertFalse(TestDatabase::row('SELECT id FROM food_experience_comments WHERE id = ?', [$cid]));
    }

    public function testCannotDeleteOthersComment(): void
    {
        $cid = $this->newComment(1, 3);
        $res = $this->sara()->delete("/api/food-exp/comments/$cid");
        $this->assertSame(403, $res->status);
        $this->assertSame(401, $this->guest()->delete("/api/food-exp/comments/$cid")->status);
        $this->assertNotFalse(TestDatabase::row('SELECT id FROM food_experience_comments WHERE id = ?', [$cid]));
    }

    public function testAdminDeletesAnyComment(): void
    {
        $cid = $this->newComment(1, 3);
        $this->assertSame(403, $this->sara()->delete("/api/admin/comments/$cid")->status, 'members cannot use the admin endpoint');
        $b = $this->admin();
        $this->assertSame(['ok' => true], $b->delete("/api/admin/comments/$cid")->json());
        $this->assertFalse(TestDatabase::row('SELECT id FROM food_experience_comments WHERE id = ?', [$cid]));
        $this->assertSame(404, $b->delete('/api/admin/comments/999999')->status);
    }

    public function testAdminDeletesAnyPost(): void
    {
        $pid = $this->newPost(3);
        $this->newComment($pid, 2);
        $this->assertSame(403, $this->tariq()->delete("/api/admin/posts/$pid")->status);
        $b = $this->admin();
        $this->assertSame(['ok' => true], $b->delete("/api/admin/posts/$pid")->json());
        $this->assertFalse(TestDatabase::row('SELECT id FROM food_experience_posts WHERE id = ?', [$pid]));
        $this->assertSame(0, (int)TestDatabase::scalar('SELECT COUNT(*) FROM food_experience_comments WHERE post_id = ?', [$pid]));
        $this->assertSame(404, $b->delete('/api/admin/posts/999999')->status);
    }
}
