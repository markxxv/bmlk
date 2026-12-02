<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use XMLWriter;

class GoogleFeedController extends Controller
{
    private const NS = 'http://base.google.com/ns/1.0';

    public function __invoke(string $language): Response
    {
        abort_unless(in_array($language, config('app.supported_locales'), true), 404);

        $xml = Cache::remember('merchant-feed:v1:'.$language, 120, fn () => $this->build($language));

        return response($xml, 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=120',
        ]);
    }

    private function build(string $language): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:g', self::NS);
        $xml->startElement('channel');
        $xml->writeElement('title', 'BLACK MILK');
        $xml->writeElement('link', $this->storefrontUrl('shop.index', ['locale' => $language]));
        $xml->writeElement('description', 'BLACK MILK — '.strtoupper($language));

        foreach (Product::query()->where('active', true)->with(['category', 'media'])->lazyById(200) as $product) {
            $name = $this->plain($product->getTranslation('name', $language, false));
            $description = $this->plain($product->getTranslation('description', $language, false))
                ?: $this->plain($product->getTranslation('meta_description', $language, false));
            $slug = $product->getTranslation('slug', $language, false)
                ?: $product->getTranslation('slug', 'fr', false);

            // Never mix French product text into another language's feed.
            if ($description === '' && $language === 'fr') {
                $description = $name;
            }

            $price = $product->defaultPurchasePrice();
            $sale = $product->priceAfterDiscount($price);

            if ($name === '' || $description === '' || ! preg_match('/^[A-Za-z0-9-]+$/D', (string) $slug)
                || $price === null || $sale === null || $sale <= 0) {
                continue;
            }

            $images = $product->getMedia('images')->map(function ($media): ?string {
                foreach (['detail', 'detail_retina', 'card', 'thumb'] as $conversion) {
                    if ($media->hasGeneratedConversion($conversion)) {
                        return $media->getFullUrl($conversion);
                    }
                }

                return str_starts_with((string) $media->mime_type, 'image/')
                    ? $media->getFullUrl() : null;
            })->filter(fn ($url) => is_string($url) && preg_match('~^https?://~i', $url))
                ->unique()->values();

            if ($images->isEmpty()) {
                continue;
            }

            $xml->startElement('item');
            $this->field($xml, 'id', (string) $product->id);
            $this->field($xml, 'title', mb_substr($name, 0, 150));
            $this->field($xml, 'description', mb_substr($description, 0, 5000));
            $this->field($xml, 'link', $this->storefrontUrl('shop.product', ['locale' => $language, 'slug' => $slug]));
            $this->field($xml, 'image_link', $images->first());

            foreach ($images->slice(1, 10) as $image) {
                $this->field($xml, 'additional_image_link', $image);
            }

            $this->field($xml, 'availability', $product->available && ($product->stock === null || $product->stock > 0) ? 'in_stock' : 'out_of_stock');
            $this->field($xml, 'condition', 'new');
            $this->field($xml, 'brand', 'BLACK MILK');
            $this->field($xml, 'price', $this->money($price));

            if ($sale < $price) {
                $this->field($xml, 'sale_price', $this->money($sale));
            }

            $category = $this->plain($product->category?->getTranslation('name', $language, false));
            if ($category !== '') {
                $this->field($xml, 'product_type', mb_substr($category, 0, 750));
            }

            // Do not invent GTINs or treat internal SKUs as manufacturer part numbers.
            // Shipping is configured in Merchant Center because Sendcloud quotes vary.
            $xml->endElement();
        }

        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    private function storefrontUrl(string $route, array $parameters): string
    {
        return rtrim(config('app.url'), '/').route($route, $parameters, false);
    }

    private function field(XMLWriter $xml, string $name, string $value): void
    {
        $xml->writeElement('g:'.$name, $value);
    }

    private function money(float $price): string
    {
        return number_format($price, 2, '.', '').' EUR';
    }

    private function plain(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $value = preg_replace('~</?(?:p|div|br|li|h[1-6])\b[^>]*>~iu', ' ', $value) ?? $value;
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }
}
