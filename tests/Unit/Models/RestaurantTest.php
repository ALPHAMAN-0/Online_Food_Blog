<?php

namespace Tests\Unit\Models;

use Restaurant;

final class RestaurantTest extends ModelTestCase
{
    public function testCreateAndFind(): void
    {
        $rm = new Restaurant($this->pdo);
        $id = $rm->create('Kacchi House', 'Dhaka', 'Mirpur', 'Since 1990', 'Best kacchi');
        $r = $rm->find($id);
        $this->assertSame(['Kacchi House', 'Dhaka', 'Mirpur', 'Since 1990', 'Best kacchi'],
            [$r['name'], $r['location'], $r['area'], $r['short_background'], $r['goals']]);
        $this->assertFalse($rm->find(999999));
    }

    public function testUpdate(): void
    {
        $rm = new Restaurant($this->pdo);
        $rm->update(1, 'Spice Route 2', 'Sylhet', 'Zindabazar', 'bg', 'goals');
        $r = $rm->find(1);
        $this->assertSame(['Spice Route 2', 'Sylhet', 'Zindabazar', 'bg', 'goals'],
            [$r['name'], $r['location'], $r['area'], $r['short_background'], $r['goals']]);
    }

    public function testDeleteCascadesToMenuItemsAndReviews(): void
    {
        $rm = new Restaurant($this->pdo);
        $this->pdo->exec("INSERT INTO restaurant_reviews (restaurant_id, user_id, comment) VALUES (1, 2, 'nice place')");
        $this->assertSame(3, $this->rows('menu_items', 'restaurant_id = 1'));

        $rm->delete(1);

        $this->assertFalse($rm->find(1));
        $this->assertSame(0, $this->rows('menu_items', 'restaurant_id = 1'));
        $this->assertSame(0, $this->rows('reviews', 'menu_item_id IN (1,2,3)'), 'reviews of its dishes are gone');
        $this->assertSame(0, $this->rows('restaurant_reviews', 'restaurant_id = 1'));
        // the food post about it stays, just without the restaurant/dish link
        $post = $this->pdo->query('SELECT restaurant_id, menu_item_id FROM food_experience_posts WHERE id = 1')->fetch();
        $this->assertSame(['restaurant_id' => null, 'menu_item_id' => null], $post);
    }

    public function testAllAndCount(): void
    {
        $rm = new Restaurant($this->pdo);
        $names = array_column($rm->all(), 'name');
        sort($names);
        $this->assertSame(['Old Town Grill', 'Spice Route', 'Sunset Cafe'], $names);
        $this->assertSame(3, $rm->count_all());
        $rm->create('Fourth', 'Dhaka', 'Uttara', '', '');
        $this->assertSame(4, $rm->count_all());
        $this->assertSame('Fourth', $rm->all()[0]['name'], 'newest first');
    }

    public function testCoverImageIsTheNewestMenuPhoto(): void
    {
        $rm = new Restaurant($this->pdo);
        $id = $rm->create('Photo Test', 'Dhaka', 'Banani', '', '');
        $cover = function () use ($rm, $id) {
            foreach ($rm->all() as $r) {
                if ((int)$r['id'] === (int)$id) return $r['cover_image'];
            }
            $this->fail('restaurant missing from all()');
        };
        $add = fn($img) => $this->pdo->prepare(
            "INSERT INTO menu_items (restaurant_id, name, price, image_path) VALUES (?, 'Dish', 100, ?)"
        )->execute([$id, $img]);

        $this->assertNull($cover(), 'no menu items: no cover');
        $add(null);
        $add('');
        $this->assertNull($cover(), 'items without photos: no cover');
        $add('public/uploads/menu/a.jpg');
        $this->assertSame('public/uploads/menu/a.jpg', $cover());
        $add('/media/7');
        $this->assertSame('/media/7', $cover(), 'newest photo wins');
        $add(null);
        $this->assertSame('/media/7', $cover(), 'a newer item without a photo does not hide it');
    }

    public function testCoverImageMatchesTheRestaurantPageHero(): void
    {
        $rm = new Restaurant($this->pdo);
        $mm = new \MenuItem($this->pdo);
        $rows = array_merge($rm->all(), $rm->search('', 'Dhaka'));
        $this->assertNotEmpty($rows);
        foreach ($rows as $r) {
            // the restaurant page uses the first item with a photo from by_restaurant()
            $hero = null;
            foreach ($mm->by_restaurant($r['id']) as $it) {
                if (!empty($it['image_path'])) { $hero = $it['image_path']; break; }
            }
            $this->assertNotNull($hero, "seed menu of {$r['name']} has photos");
            $this->assertSame($hero, $r['cover_image'], $r['name']);
        }
    }

    public function testSearchByNameLocationAndArea(): void
    {
        $rm = new Restaurant($this->pdo);
        $names = fn(array $rows) => array_column($rows, 'name');

        $this->assertCount(3, $rm->search());
        $this->assertSame(['Spice Route'], $names($rm->search('spice')));
        $this->assertSame(['Old Town Grill'], $names($rm->search('', 'Chittagong')));
        $this->assertSame(['Sunset Cafe'], $names($rm->search('', '', 'gulsh')));
        $this->assertCount(2, $rm->search('', 'Dhaka'));
        $this->assertSame([], $rm->search('Spice', 'Chittagong'), 'filters are combined with AND');
        $this->assertSame([], $rm->search("' OR 1=1 -- "), 'input is a parameter, not SQL');
    }
}
