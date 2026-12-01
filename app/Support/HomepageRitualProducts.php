<?php

namespace App\Support;

use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class HomepageRitualProducts
{
    public const KEY = 'homepage_ritual_products';
    public const LIMIT = 6;

    public static function ids(): array
    {
        $stored = SiteSetting::query()->where('key', self::KEY)->first()?->value;

        // A missing setting preserves the existing homepage. An explicitly empty
        // selection is intentional and must never restore the default products.
        if (! is_array($stored)) {
            return Product::query()->where('category_id', 7)->where('active', true)
                ->orderBy('id')->limit(self::LIMIT)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return array_slice(array_values(array_unique(array_filter(
            $stored, fn ($id) => is_int($id) && $id > 0
        ))), 0, self::LIMIT);
    }

    public static function products(?array $ids = null): Collection
    {
        $ids ??= self::ids();

        $products = Product::query()->where('active', true)->whereKey($ids)
            ->with(['media', 'category'])->get()->keyBy('id');

        return new Collection(array_values(array_filter(array_map(
            fn ($id) => $products->get($id), $ids
        ))));
    }

    public static function save(array $ids): void
    {
        $validated = Validator::make(['products' => $ids], [
            'products' => ['present', 'array', 'max:'.self::LIMIT],
            'products.*' => ['required', 'integer:strict', 'distinct', Rule::exists('products', 'id')->where('active', true)->whereNull('deleted_at')],
        ])->validate();

        SiteSetting::query()->updateOrCreate(['key' => self::KEY], [
            'value' => array_values($validated['products']),
        ]);
    }
}
