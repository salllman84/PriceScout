<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreListing;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_search_bar_quick_chips_and_active_stores(): void
    {
        $this->seed(StoreSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Price', false);
        $response->assertSee('Search for a product', false);
        $response->assertSee('Logitech B100');
        $response->assertSee('Razer DeathAdder');
        $response->assertSee('Czone');
        $response->assertSee('Overclockers UK');
        $response->assertDontSee('Login');
        $response->assertDontSee('Sign up');
        $response->assertDontSee('Watchlist');
    }

    public function test_search_displays_grouped_offers_with_lowest_price_and_gbp_conversion(): void
    {
        $this->seed(StoreSeeder::class);

        $rbtech = Store::where('slug', 'rb-tech-games')->firstOrFail();
        $ocuk = Store::where('slug', 'overclockers-uk')->firstOrFail();

        $product = Product::create([
            'normalized_title' => 'razer deathadder essential mouse',
            'brand' => 'Razer',
            'model_number' => 'DEATHADDER ESSENTIAL',
            'image_url' => null,
        ]);

        StoreListing::create([
            'store_id' => $rbtech->id,
            'product_id' => $product->id,
            'raw_title' => 'Razer DeathAdder Essential Gaming Mouse – Mercury White',
            'original_price' => 5999.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 5999.00,
            'product_url' => 'https://rbtechngames.com/deathadder-essential',
            'is_active' => true,
        ]);

        StoreListing::create([
            'store_id' => $ocuk->id,
            'product_id' => $product->id,
            'raw_title' => 'Razer Deathadder Essential Gaming Mouse - Black',
            'original_price' => 14.99,
            'currency' => 'GBP',
            'normalized_price_pkr' => 5246.50,
            'product_url' => 'https://www.overclockers.co.uk/deathadder-essential',
            'is_active' => true,
        ]);

        $response = $this->get('/search?q=Razer+DeathAdder');

        $response->assertStatus(200);
        $response->assertSeeText('1 product');
        $response->assertSeeText('found for');
        $response->assertSee('Overclockers UK');
        $response->assertSee('RB Tech &amp; Games', false);
        $response->assertSee('£14.99 GBP');
        $response->assertSee('Rs. 5,247');
        $response->assertSee('Rs. 5,999');
        $response->assertSee('Lowest Price');
        $response->assertSee('Visit Store / Buy');
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);

        // Verify Overclockers UK (cheapest) renders before RB Tech & Games.
        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'RB Tech &amp; Games'),
            strpos($content, 'Overclockers UK')
        );
    }

    public function test_search_sorts_products_by_price_asc_and_price_desc(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $cheap = Product::create([
            'normalized_title' => 'logitech m90 mouse',
            'brand' => 'Logitech',
            'model_number' => 'M90',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $cheap->id,
            'raw_title' => 'Logitech M90 Wired Mouse',
            'original_price' => 1100.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 1100.00,
            'product_url' => 'https://www.czone.com.pk/m90',
            'is_active' => true,
        ]);

        $expensive = Product::create([
            'normalized_title' => 'logitech g502 hero mouse',
            'brand' => 'Logitech',
            'model_number' => 'G502',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $expensive->id,
            'raw_title' => 'Logitech G502 HERO Gaming Mouse',
            'original_price' => 14500.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 14500.00,
            'product_url' => 'https://www.czone.com.pk/g502',
            'is_active' => true,
        ]);

        $ascResponse = $this->get('/search?q=Logitech&sort=price_asc');
        $ascResponse->assertStatus(200);
        $ascHtml = $ascResponse->getContent();
        $this->assertLessThan(strpos($ascHtml, 'G502'), strpos($ascHtml, 'M90'));

        $descResponse = $this->get('/search?q=Logitech&sort=price_desc');
        $descResponse->assertStatus(200);
        $descHtml = $descResponse->getContent();
        $this->assertLessThan(strpos($descHtml, 'M90'), strpos($descHtml, 'G502'));
    }

    public function test_search_renders_helpful_empty_state_when_no_products_match(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $product = Product::create([
            'normalized_title' => 'logitech b100 mouse',
            'brand' => 'Logitech',
            'model_number' => 'B100',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech B100 Optical USB Mouse',
            'original_price' => 1000.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 1000.00,
            'product_url' => 'https://www.czone.com.pk/b100',
            'is_active' => true,
        ]);

        $response = $this->get('/search?q=NonexistentGadgetXYZ');

        $response->assertStatus(200);
        $response->assertSee('No products found', false);
        $response->assertSee('NonexistentGadgetXYZ');
        $response->assertSee('Logitech B100');
        $response->assertSee('Back to Home');
    }

    public function test_search_handles_whitespace_special_characters_and_long_queries_safely(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();

        $product = Product::create([
            'normalized_title' => 'logitech b100 mouse',
            'brand' => 'Logitech',
            'model_number' => 'B100',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $product->id,
            'raw_title' => 'Logitech B100 Optical USB Mouse',
            'original_price' => 1000.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 1000.00,
            'product_url' => 'https://www.czone.com.pk/b100',
            'is_active' => true,
        ]);

        // Whitespace-only query renders empty prompt cleanly.
        $whitespace = $this->get('/search?q='.urlencode('   '));
        $whitespace->assertStatus(200);
        $whitespace->assertSee('What accessory are you looking for?');

        // SQL wildcards (%, _) must be escaped so "%" does not match all products.
        $wildcard = $this->get('/search?q='.urlencode('%_%\\'));
        $wildcard->assertStatus(200);
        $wildcard->assertSee('No products found');

        // Special/XSS characters must be escaped cleanly.
        $xss = $this->get('/search?q='.urlencode('<script>alert(1)</script>'));
        $xss->assertStatus(200);
        $xss->assertDontSee('<script>alert(1)</script>', false);
        $xss->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        // Very long query (500 chars) returns 200 cleanly without SQL or rendering error.
        $longQuery = str_repeat('a', 500);
        $longResp = $this->get('/search?q='.$longQuery);
        $longResp->assertStatus(200);
        $longResp->assertSee('No products found');
    }

    public function test_invalid_sort_falls_back_to_price_asc_and_excludes_inactive_listings(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $junaid = Store::where('slug', 'junaidtech')->firstOrFail();

        $cheap = Product::create([
            'normalized_title' => 'logitech m90 mouse',
            'brand' => 'Logitech',
            'model_number' => 'M90',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $cheap->id,
            'raw_title' => 'Logitech M90 Mouse',
            'original_price' => 1100.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 1100.00,
            'product_url' => 'https://www.czone.com.pk/m90',
            'is_active' => true,
        ]);

        $expensive = Product::create([
            'normalized_title' => 'logitech g502 hero mouse',
            'brand' => 'Logitech',
            'model_number' => 'G502',
        ]);

        StoreListing::create([
            'store_id' => $czone->id,
            'product_id' => $expensive->id,
            'raw_title' => 'Logitech G502 HERO Mouse',
            'original_price' => 14500.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 14500.00,
            'product_url' => 'https://www.czone.com.pk/g502',
            'is_active' => true,
        ]);

        // Product whose only listing is inactive must NOT appear.
        $inactiveProduct = Product::create([
            'normalized_title' => 'logitech discontinued mouse',
            'brand' => 'Logitech',
            'model_number' => 'X999',
        ]);

        StoreListing::create([
            'store_id' => $junaid->id,
            'product_id' => $inactiveProduct->id,
            'raw_title' => 'Logitech X999 Discontinued Mouse',
            'original_price' => 500.00,
            'currency' => 'PKR',
            'normalized_price_pkr' => 500.00,
            'product_url' => 'https://junaidtech.pk/x999',
            'is_active' => false,
        ]);

        $response = $this->get('/search?q=Logitech&sort=invalid_sort_option');
        $response->assertStatus(200);
        $html = $response->getContent();

        // Falls back to price_asc (M90 before G502) and omits inactive X999.
        $this->assertLessThan(strpos($html, 'G502'), strpos($html, 'M90'));
        $response->assertDontSee('X999');
    }

    public function test_missing_image_renders_placeholder_and_tied_lowest_prices_both_get_badge(): void
    {
        $this->seed(StoreSeeder::class);
        $czone = Store::where('slug', 'czone')->firstOrFail();
        $zah = Store::where('slug', 'zah-computers')->firstOrFail();
        $junaid = Store::where('slug', 'junaidtech')->firstOrFail();

        $product = Product::create([
            'normalized_title' => 'a4tech op-750s mouse',
            'brand' => 'A4Tech',
            'model_number' => 'OP750S',
            'image_url' => null,
        ]);

        foreach ([[$czone, 1000.00, 'c'], [$zah, 1000.00, 'z'], [$junaid, 1299.00, 'j']] as [$store, $price, $suffix]) {
            StoreListing::create([
                'store_id' => $store->id,
                'product_id' => $product->id,
                'raw_title' => 'A4Tech OP-750S Mouse',
                'original_price' => $price,
                'currency' => 'PKR',
                'normalized_price_pkr' => $price,
                'product_url' => "https://example.com/op750s-{$suffix}",
                'image_url' => null,
                'is_active' => true,
            ]);
        }

        $response = $this->get('/search?q=OP-750S');
        $response->assertStatus(200);
        $html = $response->getContent();

        // No <img> tag rendered when image_url is null; SVG fallback container is visible.
        $this->assertStringNotContainsString('<img', $html);
        // Both tied Rs. 1,000 offers receive the Lowest Price badge.
        $this->assertSame(2, substr_count($html, 'Lowest Price'));
    }
}
