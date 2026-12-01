<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ProductSearchController extends Controller
{
    private const CACHE_KEY = 'storefront-search:catalogue:v2';

    public function __invoke(Request $request): Response
    {
        // A single public snapshot, not one cache entry or SQL query per search.
        // Query strings are deliberately irrelevant to the payload.
        $json = Cache::get(self::CACHE_KEY);

        if (! is_string($json)) {
            $json = Cache::lock(self::CACHE_KEY.':build', 20)->get(function (): string {
                $cached = Cache::get(self::CACHE_KEY);

                if (is_string($cached)) {
                    return $cached;
                }

                $snapshot = $this->buildCatalogue();
                Cache::put(self::CACHE_KEY, $snapshot, 120);

                return $snapshot;
            });
        }

        if (! is_string($json)) {
            return response('', 503, ['Retry-After' => '2', 'Cache-Control' => 'no-store']);
        }

        $response = response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'public, max-age=60',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setEtag(hash('sha256', $json));
        $response->isNotModified($request);

        return $response;
    }

    private function buildCatalogue(): string
    {
        $locales = config('app.supported_locales', ['fr']);
        $products = Product::query()
            ->where('active', true)
            ->select(['id', 'category_id', 'name', 'slug', 'tag', 'description', 'sku',
                'price', 'price_min', 'price_max', 'discount_percent', 'featured', 'is_new'])
            ->with(['category:id,name', 'media'])
            ->orderByDesc('featured')->orderByDesc('is_new')->orderBy('id')
            ->limit(2000)
            ->get()
            ->map(function (Product $product) use ($locales): ?array {
                $urls = [];
                $names = [];
                $categoryNames = [];

                foreach ($locales as $locale) {
                    $slug = $product->getTranslation('slug', $locale, false)
                        ?: $product->getTranslation('slug', 'fr', false);
                    $name = $product->getTranslation('name', $locale, false)
                        ?: $product->getTranslation('name', 'fr', false);

                    if (is_string($slug) && preg_match('/\A[A-Za-z0-9-]+\z/', $slug) && filled($name)) {
                        $urls[$locale] = route('shop.product', ['locale' => $locale, 'slug' => $slug], false);
                        $names[$locale] = $name;
                        $categoryNames[$locale] = $product->category?->getTranslation('name', $locale, false)
                            ?: $product->category?->getTranslation('name', 'fr', false) ?: '';
                    }
                }

                if ($urls === []) {
                    return null;
                }

                $image = $product->storefrontImageUrl('thumb');
                // The public disk is local to this storefront. Keep the cached
                // path independent of the Host header of the first request.
                $image = $image ? parse_url($image, PHP_URL_PATH) : '';

                return [
                    'id' => $product->id,
                    'names' => $names,
                    'categoryNames' => $categoryNames,
                    'urls' => $urls,
                    'image' => is_string($image) && str_starts_with($image, '/') && ! str_starts_with($image, '//') ? $image : '',
                    'primary' => $this->strings([
                        ...array_values($product->getTranslations('name')),
                        ...array_values($product->getTranslations('slug')),
                        ...array_values($product->getTranslations('tag')),
                        $product->sku,
                    ]),
                    'categories' => $this->strings(array_values($product->category?->getTranslations('name') ?? [])),
                    'description' => $this->strings(array_values($product->getTranslations('description')), 160),
                    'price' => $product->priceAfterDiscount($product->price),
                    'priceMin' => $product->priceAfterDiscount($product->price_min),
                    'priceMax' => $product->priceAfterDiscount($product->price_max),
                ];
            })->filter()->values()->all();

        return json_encode(['products' => $products], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function strings(array $values, int $length = 120): array
    {
        return collect($values)->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn (string $value) => Str::limit(trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $length, ''))
            ->filter()->unique()->values()->all();
    }
}
