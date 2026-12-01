<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_contains_public_products_and_all_translations_only(): void
    {
        Cache::forget('storefront-search:catalogue:v2');
        $category = Category::query()->create(['name' => ['fr' => 'Bases', 'en' => 'Base coats', 'es' => 'Bases']]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => ['fr' => 'Base rosée', 'en' => 'Pink rubber base', 'es' => 'Base rosa'],
            'slug' => ['fr' => 'base-rosee', 'en' => 'pink-rubber-base', 'es' => 'base-rosa'],
            'sku' => 'RB-07', 'price' => 20, 'discount_percent' => 20, 'active' => true,
        ]);
        $hidden = Product::query()->create([
            'category_id' => $category->id, 'name' => ['fr' => 'Hidden'],
            'slug' => ['fr' => 'hidden'], 'active' => false,
        ]);
        $deleted = Product::query()->create([
            'category_id' => $category->id, 'name' => ['fr' => 'Deleted'],
            'slug' => ['fr' => 'deleted'], 'active' => true,
        ]);
        $deleted->delete();

        $response = $this->getJson('/api/search/catalogue?q=ignored')
            ->assertOk()->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.id', $product->id)
            ->assertJsonPath('products.0.names.fr', 'Base rosée')
            ->assertJsonPath('products.0.names.en', 'Pink rubber base')
            ->assertJsonPath('products.0.names.es', 'Base rosa')
            ->assertJsonPath('products.0.categoryNames.en', 'Base coats')
            ->assertJsonPath('products.0.urls.fr', '/shop/product/base-rosee')
            ->assertJsonPath('products.0.urls.en', '/en/shop/product/pink-rubber-base')
            ->assertJsonPath('products.0.urls.es', '/es/shop/product/base-rosa')
            ->assertJsonPath('products.0.price', 16)
            ->assertJsonMissing(['id' => $hidden->id])
            ->assertJsonMissing(['id' => $deleted->id]);

        $this->assertContains('RB-07', $response->json('products.0.primary'));
        $this->getJson('/api/search/catalogue?q=anything-else')->assertExactJson($response->json());
    }

    public function test_catalogue_has_a_dedicated_rate_limit(): void
    {
        Cache::forget('storefront-search:catalogue:v2');
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/search/catalogue')->assertOk();
        }
        $this->getJson('/api/search/catalogue')->assertTooManyRequests();
    }
}
