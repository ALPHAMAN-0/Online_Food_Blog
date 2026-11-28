<?php

namespace Tests\Unit\Models;

use FoodPost;

final class FoodPostTest extends ModelTestCase
{
    public function testCreateAndFindWithAuthor(): void
    {
        $fp = new FoodPost($this->pdo);
        $id = $fp->create(3, 'Grill night', 'Smoky and great.', 'restaurant', 3);
        $p = $fp->find($id);
        $this->assertSame(['Grill night', 'Smoky and great.', 'restaurant', '3'], [$p['title'], $p['content'], $p['post_type'], (string)$p['restaurant_id']]);
        $this->assertNull($p['menu_item_id']);

        $full = $fp->find_with_author($id);
        $this->assertSame('Tariq Khan', $full['author']);
        $this->assertSame('Old Town Grill', $full['restaurant_name']);
        $this->assertNull($full['menu_item_name']);

        $this->assertFalse($fp->find(999999));
        $this->assertFalse($fp->find_with_author(999999));
    }

    public function testCreateFoodOnlyPost(): void
    {
        $fp = new FoodPost($this->pdo);
        $id = $fp->create(2, 'Just the naan', 'Buttery.', 'food', null, 9);
        $full = $fp->find_with_author($id);
        $this->assertNull($full['restaurant_name']);
        $this->assertSame('Naan with Garlic Butter', $full['menu_item_name']);
    }

    public function testPostTypeMustBeKnown(): void
    {
        $this->expectException(\PDOException::class);
        (new FoodPost($this->pdo))->create(2, 't', 'c', 'drink');
    }

    public function testUpdate(): void
    {
        $fp = new FoodPost($this->pdo);
        $fp->update(1, 'New title', 'New content', 'food', null, 2);
        $p = $fp->find_with_author(1);
        $this->assertSame(['New title', 'New content', 'food'], [$p['title'], $p['content'], $p['post_type']]);
        $this->assertNull($p['restaurant_name']);
        $this->assertSame('Hilsa Paturi', $p['menu_item_name']);
    }

    public function testAllWithAuthorNewestFirst(): void
    {
        $fp = new FoodPost($this->pdo);
        $this->pdo->exec("INSERT INTO food_experience_posts (user_id, title, content, post_type, created_at) VALUES (3, 'Later post', 'x', 'food', '2030-01-01 00:00:00')");
        $all = $fp->all_with_author();
        $this->assertCount(2, $all);
        $this->assertSame('Later post', $all[0]['title']);
        $this->assertSame('Tariq Khan', $all[0]['author']);
        $this->assertSame('Spice Route', $all[1]['restaurant_name']);
        $this->assertSame('Beef Bhuna', $all[1]['menu_item_name']);
    }

    public function testOwnedBy(): void
    {
        $fp = new FoodPost($this->pdo);
        $this->assertTrue($fp->owned_by(1, 2));
        $this->assertFalse($fp->owned_by(1, 3));
        $this->assertFalse($fp->owned_by(999999, 2));
    }

    public function testDeleteRemovesComments(): void
    {
        $fp = new FoodPost($this->pdo);
        $this->assertSame(1, $fp->count_all());
        $fp->delete(1);
        $this->assertFalse($fp->find(1));
        $this->assertSame(0, $this->rows('food_experience_comments', 'post_id = 1'));
        $this->assertSame(0, $fp->count_all());
    }
}
