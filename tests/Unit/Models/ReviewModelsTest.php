<?php

namespace Tests\Unit\Models;

use FoodComment;
use RestaurantReview;
use Review;

// Review (menu item reviews), RestaurantReview and FoodComment share one shape:
// create / find / list-by-parent with author / owned_by / delete
final class ReviewModelsTest extends ModelTestCase
{
    public function testReviewLifecycle(): void
    {
        $rv = new Review($this->pdo);
        $id = $rv->create(3, 3, 'Creamy and mild.');
        $row = $rv->find($id);
        $this->assertSame(['3', '3', 'Creamy and mild.'], [(string)$row['menu_item_id'], (string)$row['user_id'], $row['comment']]);

        $list = $rv->by_menu_item(3);
        $this->assertCount(1, $list);
        $this->assertSame('Tariq Khan', $list[0]['author']);

        $this->assertTrue($rv->owned_by($id, 3));
        $this->assertFalse($rv->owned_by($id, 2));
        $this->assertFalse($rv->owned_by(999999, 3));

        $this->assertSame(5, $rv->count_all());
        $rv->delete($id);
        $this->assertFalse($rv->find($id));
        $this->assertSame(4, $rv->count_all());
    }

    public function testReviewsAreNewestFirst(): void
    {
        $rv = new Review($this->pdo);
        $this->pdo->exec("INSERT INTO reviews (menu_item_id, user_id, comment, created_at) VALUES (6, 2, 'older', '2026-01-01 10:00:00'), (6, 3, 'newer', '2026-02-01 10:00:00')");
        $this->assertSame(['newer', 'older'], array_column($rv->by_menu_item(6), 'comment'));
    }

    public function testReviewNeedsExistingItemAndUser(): void
    {
        $this->expectException(\PDOException::class);
        (new Review($this->pdo))->create(999999, 2, 'ghost');
    }

    public function testRestaurantReviewLifecycle(): void
    {
        $rr = new RestaurantReview($this->pdo);
        $this->assertSame(0, $rr->count_all());
        $id = $rr->create(2, 2, 'Lovely terrace.');
        $this->assertSame('Lovely terrace.', $rr->find($id)['comment']);

        $list = $rr->by_restaurant(2);
        $this->assertCount(1, $list);
        $this->assertSame('Sara Ahmed', $list[0]['author']);
        $this->assertSame([], $rr->by_restaurant(3));

        $this->assertTrue($rr->owned_by($id, 2));
        $this->assertFalse($rr->owned_by($id, 3));
        $this->assertSame(1, $rr->count_all());

        $rr->delete($id);
        $this->assertFalse($rr->find($id));
        $this->assertSame(0, $rr->count_all());
    }

    public function testRestaurantReviewNeedsExistingRestaurant(): void
    {
        $this->expectException(\PDOException::class);
        (new RestaurantReview($this->pdo))->create(999999, 2, 'ghost');
    }

    public function testFoodCommentLifecycle(): void
    {
        $fc = new FoodComment($this->pdo);
        $id = $fc->create(1, 2, 'Thanks Tariq!');
        $this->assertSame('Thanks Tariq!', $fc->find($id)['comment']);

        $list = $fc->by_post(1);
        $this->assertCount(2, $list);
        $this->assertSame(['Tariq Khan', 'Sara Ahmed'], array_column($list, 'author'), 'comments read oldest first');

        $this->assertTrue($fc->owned_by($id, 2));
        $this->assertFalse($fc->owned_by($id, 3));

        $fc->delete($id);
        $this->assertFalse($fc->find($id));
        $this->assertCount(1, $fc->by_post(1));
    }

    public function testFoodCommentNeedsExistingPost(): void
    {
        $this->expectException(\PDOException::class);
        (new FoodComment($this->pdo))->create(999999, 2, 'ghost');
    }
}
