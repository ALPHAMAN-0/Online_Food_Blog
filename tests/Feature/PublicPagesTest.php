<?php

namespace Tests\Feature;

// Everything a visitor can see without logging in, plus the AJAX search.
final class PublicPagesTest extends FeatureTestCase
{
    public function testHomePage(): void
    {
        $res = $this->guest()->get('/');
        $this->assertOk($res);
        $this->assertSame('Home - Foodly', $res->title());
        foreach (['Spice Route', 'Sunset Cafe', 'Old Town Grill'] as $name) {
            $this->assertStringContainsString($name, $res->body);
        }
        $this->assertStringContainsString('href="/login"', $res->body);
        $this->assertStringContainsString('href="/register"', $res->body);
        $this->assertRestaurantCardsHavePhotos($res->body);
    }

    public function testRestaurantList(): void
    {
        $res = $this->guest()->get('/restaurants');
        $this->assertOk($res);
        $this->assertSame('Restaurants - Foodly', $res->title());
        foreach (['Spice Route', 'Sunset Cafe', 'Old Town Grill'] as $name) {
            $this->assertStringContainsString($name, $res->body);
        }
        $this->assertRestaurantCardsHavePhotos($res->body);
    }

    // every seeded restaurant has menu photos, so its card shows one instead of a letter
    private function assertRestaurantCardsHavePhotos(string $body): void
    {
        foreach (['Spice Route', 'Sunset Cafe', 'Old Town Grill'] as $name) {
            $this->assertMatchesRegularExpression(
                '#<img class="card-img" src="https://images\.unsplash\.com/[^"]+" alt="Food at ' . preg_quote($name, '#') . '"#',
                $body,
                "$name card has a photo"
            );
        }
        $this->assertStringNotContainsString('card-img-fallback', $body, 'no letter placeholders left');
    }

    public function testRestaurantListFilters(): void
    {
        $b = $this->guest();
        $res = $b->get('/restaurants?location=Chittagong');
        $this->assertOk($res);
        $this->assertStringContainsString('href="/restaurants/3"', $res->body);
        $this->assertStringNotContainsString('href="/restaurants/1"', $res->body);

        $res = $b->get('/restaurants?q=sunset');
        $this->assertStringContainsString('href="/restaurants/2"', $res->body);
        $this->assertStringNotContainsString('href="/restaurants/3"', $res->body);

        $res = $b->get('/restaurants?area=Dhanmondi');
        $this->assertStringContainsString('href="/restaurants/1"', $res->body);
        $this->assertStringNotContainsString('href="/restaurants/2"', $res->body);
    }

    public function testRestaurantPage(): void
    {
        $res = $this->guest()->get('/restaurants/1');
        $this->assertOk($res);
        $this->assertSame('Spice Route - Foodly', $res->title());
        foreach (['Beef Bhuna', 'Hilsa Paturi', 'Chicken Rezala', 'Dhanmondi', 'Chef Imran'] as $text) {
            $this->assertStringContainsString($text, $res->body);
        }
        $this->assertStringContainsString('href="/menu/1"', $res->body);
    }

    public function testMissingRestaurantIs404(): void
    {
        $res = $this->guest()->get('/restaurants/999999');
        $this->assertSame(404, $res->status);
        $this->assertStringContainsString('Restaurant not found', $res->body);
    }

    public function testMenuItemPageWithReviews(): void
    {
        $res = $this->guest()->get('/menu/1');
        $this->assertOk($res);
        $this->assertSame('Beef Bhuna - Foodly', $res->title());
        $this->assertStringContainsString('Spice Route', $res->body);
        $this->assertStringContainsString('380.00', $res->body);
        $this->assertStringContainsString('grandma&#039;s kitchen', $res->body, 'review text is shown, escaped');
        $this->assertStringContainsString('Sara Ahmed', $res->body);
    }

    public function testMissingMenuItemIs404(): void
    {
        $res = $this->guest()->get('/menu/999999');
        $this->assertSame(404, $res->status);
        $this->assertStringContainsString('Item not found', $res->body);
    }

    public function testFoodExperienceListAndPost(): void
    {
        $b = $this->guest();
        $list = $b->get('/food-experience');
        $this->assertOk($list);
        $this->assertStringContainsString('A slow Friday lunch at Spice Route', $list->body);
        $this->assertStringContainsString('Log in to post', $list->body);

        $post = $b->get('/food-experience/1');
        $this->assertOk($post);
        $this->assertStringContainsString('the rezala is also worth trying', $post->body);
        $this->assertStringContainsString('Tariq Khan', $post->body);
        $this->assertStringNotContainsString('id="comment-form"', $post->body, 'guests cannot comment');
    }

    public function testMissingFoodPostIs404(): void
    {
        $res = $this->guest()->get('/food-experience/999999');
        $this->assertSame(404, $res->status);
        $this->assertStringContainsString('Post not found', $res->body);
    }

    public function testUnknownPageIs404(): void
    {
        $res = $this->guest()->get('/no/such/page');
        $this->assertSame(404, $res->status);
        $this->assertStringContainsString('Page not found', $res->body);
    }

    public function testOldStyleRouteParameterStillWorks(): void
    {
        $res = $this->guest()->get('/index.php?route=restaurants/2');
        $this->assertOk($res);
        $this->assertSame('Sunset Cafe - Foodly', $res->title());
    }

    public function testStaticFiles(): void
    {
        $b = $this->guest();
        $css = $b->get('/public/css/style.css');
        $this->assertOk($css);
        $this->assertStringStartsWith('text/css', $css->header('content-type'));
        $this->assertStringContainsString('.inline-form', $css->body);

        foreach (['main', 'search', 'reviews', 'restaurant_reviews', 'foodexp', 'admin_inline'] as $js) {
            $res = $b->get("/public/js/$js.js");
            $this->assertOk($res);
            $this->assertMatchesRegularExpression('#^(application|text)/javascript#', $res->header('content-type'));
        }
    }

    public function testSearchApi(): void
    {
        $b = $this->guest();

        $all = $b->get('/api/search')->json();
        $this->assertCount(3, $all['restaurants']);
        foreach ($all['restaurants'] as $r) {
            $this->assertStringStartsWith('https://images.unsplash.com/', (string)$r['cover_image'], "{$r['name']} has a cover for search.js");
        }
        $this->assertSame([], $all['items'], 'no dishes without a search word');

        $beef = $b->get('/api/search?q=beef');
        $this->assertStringStartsWith('application/json', $beef->header('content-type'));
        $data = $beef->json();
        $this->assertSame([], $data['restaurants']);
        $this->assertSame(['Beef Bhuna'], array_column($data['items'], 'name'));
        $this->assertSame('Spice Route', $data['items'][0]['restaurant_name']);

        $grill = $b->get('/api/search?q=grill')->json();
        $this->assertSame(['Old Town Grill'], array_column($grill['restaurants'], 'name'));
        $dishes = array_column($grill['items'], 'name');
        sort($dishes);
        $this->assertSame(['Grilled Sea Bass', 'Mutton Sheekh'], $dishes, 'name or description ("grilled over charcoal")');

        $dhaka = $b->get('/api/search?location=dhaka')->json();
        $this->assertCount(2, $dhaka['restaurants']);

        $gulshan = $b->get('/api/search?location=Dhaka&area=Gulshan')->json();
        $this->assertSame(['Sunset Cafe'], array_column($gulshan['restaurants'], 'name'));

        $none = $b->get('/api/search?q=' . urlencode("zzz' OR '1'='1"))->json();
        $this->assertSame([], $none['restaurants']);
        $this->assertSame([], $none['items']);
    }
}
