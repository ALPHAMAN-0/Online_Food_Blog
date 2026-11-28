<?php

namespace Tests\Unit\Models;

use MenuItem;

final class MenuItemTest extends ModelTestCase
{
    public function testCreateAndFind(): void
    {
        $mm = new MenuItem($this->pdo);
        $id = $mm->create(1, 'Morog Polao', 'Festive rice', 450.5, '/media/3');
        $it = $mm->find($id);
        $this->assertSame(['1', 'Morog Polao', 'Festive rice', '450.50', '/media/3'],
            [(string)$it['restaurant_id'], $it['name'], $it['description'], (string)$it['price'], $it['image_path']]);
        $this->assertFalse($mm->find(999999));
    }

    public function testCreateWithoutImage(): void
    {
        $mm = new MenuItem($this->pdo);
        $id = $mm->create(2, 'Lemonade', '', 90, null);
        $this->assertNull($mm->find($id)['image_path']);
    }

    public function testItemMustBelongToARestaurant(): void
    {
        $this->expectException(\PDOException::class);
        (new MenuItem($this->pdo))->create(999999, 'Orphan', '', 10, null);
    }

    public function testUpdateKeepsImageUnlessGiven(): void
    {
        $mm = new MenuItem($this->pdo);
        $old_image = $mm->find(1)['image_path'];
        $mm->update(1, 'Beef Bhuna XL', 'bigger', 420);
        $it = $mm->find(1);
        $this->assertSame(['Beef Bhuna XL', 'bigger', '420.00', $old_image],
            [$it['name'], $it['description'], (string)$it['price'], $it['image_path']]);

        $mm->update(1, 'Beef Bhuna XL', 'bigger', 420, '/media/9');
        $this->assertSame('/media/9', $mm->find(1)['image_path']);
    }

    public function testDeleteRemovesItsReviews(): void
    {
        $mm = new MenuItem($this->pdo);
        $this->assertSame(1, $this->rows('reviews', 'menu_item_id = 1'));
        $mm->delete(1);
        $this->assertFalse($mm->find(1));
        $this->assertSame(0, $this->rows('reviews', 'menu_item_id = 1'));
        $this->assertNull($this->pdo->query('SELECT menu_item_id FROM food_experience_posts WHERE id = 1')->fetchColumn());
    }

    public function testFindWithRestaurant(): void
    {
        $it = (new MenuItem($this->pdo))->find_with_restaurant(4);
        $this->assertSame('Prawn Coconut Curry', $it['name']);
        $this->assertSame('Sunset Cafe', $it['restaurant_name']);
        $this->assertSame('Dhaka', $it['location']);
        $this->assertSame('Gulshan', $it['area']);
        $this->assertFalse((new MenuItem($this->pdo))->find_with_restaurant(999999));
    }

    public function testByRestaurant(): void
    {
        $mm = new MenuItem($this->pdo);
        $names = array_column($mm->by_restaurant(3), 'name');
        sort($names);
        $this->assertSame(['Chicken Tikka', 'Mutton Sheekh', 'Naan with Garlic Butter'], $names);
        $this->assertSame([], $mm->by_restaurant(999999));
    }

    public function testSearchMatchesNameOrDescription(): void
    {
        $mm = new MenuItem($this->pdo);
        $this->assertSame([], $mm->search(''), 'empty query returns nothing');
        $hits = $mm->search('chicken');
        $names = array_column($hits, 'name');
        sort($names);
        $this->assertSame(['Chicken Rezala', 'Chicken Tikka'], $names);
        $this->assertArrayHasKey('restaurant_name', $hits[0]);

        $this->assertSame(['Hilsa Paturi'], array_column($mm->search('banana leaf'), 'name'), 'matches description');
    }

    public function testSearchIsCappedAt30(): void
    {
        $mm = new MenuItem($this->pdo);
        for ($i = 0; $i < 35; $i++) {
            $mm->create(1, "Test dish $i", 'zzz', 10, null);
        }
        $this->assertCount(30, $mm->search('Test dish'));
    }

    public function testCountAll(): void
    {
        $mm = new MenuItem($this->pdo);
        $this->assertSame(9, $mm->count_all());
        $mm->create(1, 'Extra', '', 1, null);
        $this->assertSame(10, $mm->count_all());
    }

    public function testEverySeededDishHasItsOwnPhoto(): void
    {
        $rows = $this->pdo->query('SELECT name, image_path FROM menu_items ORDER BY id')->fetchAll();
        $this->assertCount(9, $rows);
        foreach ($rows as $r) {
            $this->assertMatchesRegularExpression('#^https://images\.unsplash\.com/photo-[0-9a-f-]+\?#', (string)$r['image_path'], $r['name']);
        }
        $paths = array_column($rows, 'image_path');
        $this->assertSame($paths, array_values(array_unique($paths)), 'no two dishes share a photo');
    }
}
