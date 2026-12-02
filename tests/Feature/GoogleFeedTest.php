<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class GoogleFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_exports_public_offers_with_current_prices_images_and_stock(): void
    {
        $product = $this->product([
            'name' => ['fr' => 'Gel & soin'],
            'description' => ['fr' => '<p>Gel &amp; soin</p><p>12 ml</p>'],
            'discount_percent' => 25,
        ]);
        $out = $this->product(['stock' => 0]);
        $variant = $this->product([
            'price' => null,
            'price_min' => 10,
            'price_max' => 25,
            'options' => [[
                'id' => 'quantity',
                'values' => [
                    ['quantity' => 2, 'price' => ['amount' => 25]],
                    ['quantity' => 1, 'price' => ['amount' => 10]],
                ],
            ]],
        ]);
        $this->product(['active' => false]);
        $deleted = $this->product();
        $deleted->delete();
        $this->product([], false);

        $response = $this->get('/feeds/google/fr.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertCount(3, $xml->channel->item);
        $items = [];
        foreach ($xml->channel->item as $item) {
            $fields = $item->children('http://base.google.com/ns/1.0');
            $items[(string) $fields->id] = $fields;
        }

        $offer = $items[$product->id];
        $this->assertSame('Gel & soin', (string) $offer->title);
        $this->assertSame('Gel & soin 12 ml', (string) $offer->description);
        $this->assertSame('20.00 EUR', (string) $offer->price);
        $this->assertSame('15.00 EUR', (string) $offer->sale_price);
        $this->assertSame('in_stock', (string) $offer->availability);
        $this->assertStringContainsString('/shop/product/', (string) $offer->link);
        $this->assertStringNotContainsString('/fr/shop/', (string) $offer->link);
        $this->assertStringEndsWith('.webp', (string) $offer->image_link);
        $this->assertSame('out_of_stock', (string) $items[$out->id]->availability);
        $this->assertSame('25.00 EUR', (string) $items[$variant->id]->price);
    }

    public function test_translated_feeds_use_the_corresponding_landing_page(): void
    {
        $this->product();
        $this->product([
            'name' => ['fr' => 'Gel', 'es' => 'Gel español'],
            'description' => ['fr' => 'Gel', 'es' => 'Gel para uñas'],
            'slug' => ['fr' => 'gel-fr', 'es' => 'gel-es'],
        ]);

        $response = $this->get('/feeds/google/es.xml')->assertOk();
        $xml = simplexml_load_string($response->getContent());
        $this->assertCount(1, $xml->channel->item);
        $offer = $xml->channel->item->children('http://base.google.com/ns/1.0');
        $this->assertSame('Gel español', (string) $offer->title);
        $this->assertStringEndsWith('/es/shop/product/gel-es', (string) $offer->link);
        $this->get('/feeds/google/xx.xml')->assertNotFound();
    }

    private function product(array $attributes = [], bool $withImage = true): Product
    {
        $category = Category::query()->first() ?? Category::query()->create([
            'name' => ['fr' => 'Soins', 'es' => 'Cuidados'],
            'slug' => ['fr' => 'soins', 'es' => 'cuidados'],
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => ['fr' => 'Gel'],
            'description' => ['fr' => 'Gel pour les ongles'],
            'slug' => ['fr' => 'gel-'.Str::random(10)],
            'active' => true,
            'available' => true,
            'price' => 20,
            ...$attributes,
        ]);

        if ($withImage) {
            Media::query()->create([
                'model_type' => Product::class,
                'model_id' => $product->id,
                'uuid' => (string) Str::uuid(),
                'collection_name' => 'images',
                'name' => 'gel',
                'file_name' => 'gel.jpg',
                'mime_type' => 'image/jpeg',
                'disk' => 'public',
                'conversions_disk' => 'public',
                'size' => 100,
                'manipulations' => [],
                'custom_properties' => [],
                'generated_conversions' => ['detail' => true],
                'responsive_images' => [],
                'order_column' => 1,
            ]);
        }

        return $product;
    }
}
