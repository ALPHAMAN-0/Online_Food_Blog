<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabase;

// The two AJAX review APIs work the same way:
//   menu items:  /api/reviews/add, /api/reviews/{id}, /api/admin/reviews/{id}
//   restaurants: /api/restaurant-reviews/add, /api/restaurant-reviews/{id}, /api/admin/restaurant-reviews/{id}
final class ReviewsApiTest extends FeatureTestCase
{
    public static function apis(): array
    {
        return [
            'menu item reviews' => ['/api/reviews', '/api/admin/reviews', 'reviews', 'menu_item_id', 5, '/menu/5'],
            'restaurant reviews' => ['/api/restaurant-reviews', '/api/admin/restaurant-reviews', 'restaurant_reviews', 'restaurant_id', 2, '/restaurants/2'],
        ];
    }

    private function insert(string $table, string $parentCol, int $parentId, int $userId, string $text = 'temp'): int
    {
        TestDatabase::pdo()->prepare("INSERT INTO $table ($parentCol, user_id, comment) VALUES (?, ?, ?)")->execute([$parentId, $userId, $text]);
        return (int)TestDatabase::pdo()->lastInsertId();
    }

    #[DataProvider('apis')]
    public function testMemberAddsAReview(string $api, string $admin, string $table, string $col, int $parent, string $page): void
    {
        $b = $this->sara();
        $res = $b->post("$api/add", [$col => $parent, 'comment' => 'Really <i>good</i>!']);
        $this->assertOk($res);
        $data = $res->json();
        $this->assertTrue($data['ok']);
        $this->assertSame('Sara Ahmed', $data['review']['author']);
        $this->assertSame(2, $data['review']['user_id']);
        $this->assertSame('Really <i>good</i>!', $data['review']['comment']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $data['review']['created_at']);

        $row = TestDatabase::row("SELECT * FROM $table WHERE id = ?", [$data['review']['id']]);
        $this->assertSame($parent, (int)$row[$col]);

        $html = $this->guest()->get($page)->body;
        $this->assertStringContainsString('Really &lt;i&gt;good&lt;/i&gt;!', $html, 'shown on the page, escaped');
        $this->assertStringContainsString('data-review-id="' . $data['review']['id'] . '"', $html);
    }

    #[DataProvider('apis')]
    public function testOnlyMembersCanReview(string $api, string $admin, string $table, string $col, int $parent, string $page = ''): void
    {
        $res = $this->admin()->post("$api/add", [$col => $parent, 'comment' => 'admin review']);
        $this->assertSame(403, $res->status);
        $this->assertSame('Members only.', $res->json()['error']);

        $res = $this->guest()->post("$api/add", [$col => $parent, 'comment' => 'guest review']);
        $this->assertSame(403, $res->status);
        $this->assertSame(0, (int)TestDatabase::scalar("SELECT COUNT(*) FROM $table WHERE comment IN ('admin review', 'guest review')"));
    }

    #[DataProvider('apis')]
    public function testReviewValidation(string $api, string $admin, string $table, string $col, int $parent, string $page = ''): void
    {
        $b = $this->tariq();
        $res = $b->post("$api/add", [$col => $parent, 'comment' => '']);
        $this->assertSame(400, $res->status);
        $this->assertSame("Comment can't be empty.", $res->json()['error']);

        $res = $b->post("$api/add", [$col => $parent, 'comment' => str_repeat('a', 501)]);
        $this->assertSame(400, $res->status);
        $this->assertSame('Too long (max 500).', $res->json()['error']);

        $this->assertSame(200, $b->post("$api/add", [$col => $parent, 'comment' => str_repeat('a', 500)])->status);

        $res = $b->post("$api/add", [$col => 999999, 'comment' => 'nowhere']);
        $this->assertSame(404, $res->status);
        $this->assertStringContainsString('not found', $res->json()['error']);
    }

    #[DataProvider('apis')]
    public function testReviewNeedsCsrf(string $api, string $admin, string $table, string $col, int $parent, string $page = ''): void
    {
        $res = $this->sara()->post("$api/add", [$col => $parent, 'comment' => 'x', 'csrf_token' => 'forged']);
        $this->assertSame(403, $res->status);
        $this->assertSame('CSRF token mismatch.', $res->json()['error']);
    }

    #[DataProvider('apis')]
    public function testDeleteOwnReview(string $api, string $admin, string $table, string $col, int $parent, string $page = ''): void
    {
        $id = $this->insert($table, $col, $parent, 2);
        $b = $this->sara();
        $this->assertSame(403, $b->delete("$api/$id", false)->status);
        $this->assertSame(['ok' => true], $b->delete("$api/$id")->json());
        $this->assertFalse(TestDatabase::row("SELECT id FROM $table WHERE id = ?", [$id]));
    }

    #[DataProvider('apis')]
    public function testCannotDeleteOthersReview(string $api, string $admin, string $table, string $col, int $parent, string $page = ''): void
    {
        $id = $this->insert($table, $col, $parent, 3);
        $res = $this->sara()->delete("$api/$id");
        $this->assertSame(403, $res->status);
        $this->assertSame('You can only delete your own review.', $res->json()['error']);
        $this->assertSame(401, $this->guest()->delete("$api/$id")->status);
        $this->assertNotFalse(TestDatabase::row("SELECT id FROM $table WHERE id = ?", [$id]));
    }

    #[DataProvider('apis')]
    public function testAdminDeletesAnyReview(string $api, string $admin, string $table, string $col, int $parent, string $page = ''): void
    {
        $id = $this->insert($table, $col, $parent, 3);
        $this->assertSame(403, $this->tariq()->delete("$admin/$id")->status, 'members cannot use the admin endpoint');
        $b = $this->admin();
        $this->assertSame(['ok' => true], $b->delete("$admin/$id")->json());
        $this->assertFalse(TestDatabase::row("SELECT id FROM $table WHERE id = ?", [$id]));
        $this->assertSame(404, $b->delete("$admin/999999")->status);
    }

    #[DataProvider('apis')]
    public function testReviewButtonsOnThePage(string $api, string $admin, string $table, string $col, int $parent, string $page): void
    {
        $this->insert($table, $col, $parent, 3, 'tariq wrote this');
        $html = $this->tariq()->get($page)->body;
        $this->assertStringContainsString('tariq wrote this', $html);
        $this->assertMatchesRegularExpression('/class="del-(rest-)?review"/', $html, 'author can delete');
        $html = $this->admin()->get($page)->body;
        $this->assertMatchesRegularExpression('/class="del-(rest-)?review-admin"/', $html, 'admin can moderate');
    }
}
