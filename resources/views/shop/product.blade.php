<x-layout
    :title="$metaTitle"
    :meta-description="$metaDescription"
    :canonical="$canonical"
    og-type="product"
    :og-image="$ogImage"
    :admin-edit-url="auth()->user()?->is_admin ? \App\Filament\Resources\Products\ProductResource::getUrl('edit', ['record' => $product], panel: 'admin') : null"
>
    @vite('resources/js/product.js')

    @php
        $locale = in_array(app()->getLocale(), config('app.supported_locales', ['fr']), true)
            ? app()->getLocale()
            : 'fr';

        $localeKey = strtoupper($locale);

        $numberLocale = match ($locale) {
            'en' => 'en-GB',
            'es' => 'es-ES',
            default => 'fr-FR',
        };

        $productName = $product->getTranslation('name', $locale, false)
            ?: $product->getTranslation('name', 'fr', false);

        $productTag = $product->getTranslation('tag', $locale, false)
            ?: $product->getTranslation('tag', 'fr', false);

        $productDescription = $product->getTranslation('description', $locale, false)
            ?: $product->getTranslation('description', 'fr', false);

        $categoryName = $product->category?->getTranslation('name', $locale, false)
            ?: $product->category?->getTranslation('name', 'fr', false);

        $categorySlug = $product->category?->getTranslation('slug', $locale, false)
            ?: $product->category?->getTranslation('slug', 'fr', false);

        $categoryDescription = $product->category?->getTranslation('description', $locale, false)
            ?: $product->category?->getTranslation('description', 'fr', false);

        $categoryUse = $product->category?->getTranslation('use', $locale, false)
            ?: $product->category?->getTranslation('use', 'fr', false);

        $categoryUrl = $categorySlug
            ? route('shop.category', ['slug' => $categorySlug])
            : route('shop.index');

        $details = $product->getTranslation('details', $locale, false);

        if (blank($details)) {
            $details = $product->getTranslation('details', 'fr', false);
        }

        $details = is_array($details) ? $details : [];

        $contents = $product->getTranslation('contents', $locale, false);

        if (blank($contents)) {
            $contents = $product->getTranslation('contents', 'fr', false);
        }

        $contents = is_array($contents) ? $contents : [];

        $images = $product->getMedia('images')
            ->map(function ($media): ?array {
                $detail = $media->hasGeneratedConversion('detail')
                    ? $media->getUrl('detail')
                    : null;
                $retina = $media->hasGeneratedConversion('detail_retina')
                    ? $media->getUrl('detail_retina')
                    : null;
                $thumb = $media->hasGeneratedConversion('thumb')
                    ? $media->getUrl('thumb')
                    : null;

                if ($detail === null && $retina === null && $thumb === null) {
                    return null;
                }

                return [
                    'url' => $detail ?? $retina ?? $thumb,
                    'srcset' => $detail !== null && $retina !== null
                        ? $detail.' 1x, '.$retina.' 2x'
                        : null,
                    'thumb' => $thumb ?? $detail ?? $retina,
                ];
            })
            ->filter()
            ->values();

        $sizeLabel = data_get($product->size, 'raw');

        $priceLabel = null;

        if ($product->price !== null) {
            $priceLabel = $product->formatted_price.' €';
        } elseif ($product->price_min !== null && $product->price_max !== null) {
            $priceLabel = $product->formatted_price_min
                .'–'
                .$product->formatted_price_max
                .' €';
        } elseif ($product->price_min !== null) {
            $priceLabel = __('Dès :price €', [
                'price' => $product->formatted_price_min,
            ]);
        }

        $productOptions = collect($product->options ?? [])
            ->filter(fn (mixed $option): bool => is_array($option) && filled(data_get($option, 'id')))
            ->map(function (array $option) use ($localeKey, $product): array {
                $id = data_get($option, 'id');
                $label = data_get($option, "label.{$localeKey}")
                    ?: data_get($option, 'label.FR')
                    ?: $id;

                $choices = collect(data_get($option, 'values', []))
                    ->map(function (mixed $value) use ($product): array {
                        if (is_array($value)) {
                            $quantity = data_get($value, 'quantity');
                            $price = data_get($value, 'price.amount');

                            return [
                                'key' => 'quantity:'.($quantity ?? 'none').':'.($price ?? 'none'),
                                'value' => null,
                                'quantity' => $quantity !== null ? (int) $quantity : null,
                                'price' => $price !== null ? (float) $price : null,
                                'sale_price' => $product->priceAfterDiscount($price),
                                'formatted_price' => $price !== null
                                    ? \App\Models\Product::formatPriceValue($product->priceAfterDiscount($price))
                                    : null,
                                'display' => $quantity !== null ? $quantity.' ×' : __('Option'),
                            ];
                        }

                        return [
                            'key' => 'value:'.(string) $value,
                            'value' => (string) $value,
                            'quantity' => null,
                            'price' => null,
                            'display' => (string) $value,
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'id' => $id,
                    'label' => $label,
                    'choices' => $choices,
                ];
            })
            ->filter(fn (array $option): bool => $option['choices'] !== [])
            ->values()
            ->all();

        $cartProduct = [
            'id' => $product->id,
            'name' => $productName,
            'url' => $canonical,
            'image' => $product->storefrontImageUrl('thumb'),
            'price' => $product->price !== null ? (float) $product->price : null,
            'sale_price' => $product->priceAfterDiscount($product->price),
            'available' => $product->available,
            'requires_gel_selection' => $product->requires_gel_selection,
            'gel_selection_count' => $product->gel_selection_count,
        ];

        // Merchant listings describe the default purchasable configuration.
        $defaultPurchasePrice = $product->defaultPurchasePrice();
        $schemaAvailable = $product->available && ($product->stock === null || $product->stock > 0);
        $offerSchema = null;

        if ($defaultPurchasePrice !== null) {
            $priceLabel = \App\Models\Product::formatPriceValue($product->priceAfterDiscount($defaultPurchasePrice)).' €';
            $offerSchema = [
                '@type' => 'Offer',
                'url' => $canonical,
                'priceCurrency' => 'EUR',
                'availability' => $schemaAvailable ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'price' => $product->priceAfterDiscount($defaultPurchasePrice),
            ];
        } elseif ($product->price_min !== null || $product->price_max !== null) {
            $offerSchema = array_filter([
                '@type' => 'AggregateOffer',
                'url' => $canonical,
                'priceCurrency' => 'EUR',
                'availability' => $schemaAvailable ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'lowPrice' => $product->priceAfterDiscount($product->price_min),
                'highPrice' => $product->priceAfterDiscount($product->price_max),
            ], fn ($value) => $value !== null);
        }

        $additionalProperties = collect($product->claims ?? [])
            ->map(fn ($claim) => [
                '@type' => 'PropertyValue',
                'name' => __('Caractéristique'),
                'value' => $claim,
            ])
            ->values()
            ->all();

        if ($sizeLabel) {
            $additionalProperties[] = [
                '@type' => 'PropertyValue',
                'name' => __('Format'),
                'value' => $sizeLabel,
            ];
        }

        $productSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => $canonical.'#product',
            'url' => $canonical,
            'name' => $productName,
            'description' => $metaDescription,
            'image' => $images->pluck('url')->all(),
            'sku' => $product->sku,
            'brand' => [
                '@type' => 'Brand',
                'name' => 'BLACK MILK',
            ],
            'category' => $categoryName,
            'offers' => $offerSchema,
            'additionalProperty' => $additionalProperties ?: null,
        ], fn ($value) => $value !== null && $value !== [] && $value !== '');

        $breadcrumbItems = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => __('Accueil'),
                'item' => route('home'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => __('Boutique'),
                'item' => route('shop.index'),
            ],
        ];

        if ($categoryName && $categorySlug) {
            $breadcrumbItems[] = [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $categoryName,
                'item' => $categoryUrl,
            ];
        }

        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => count($breadcrumbItems) + 1,
            'name' => $productName,
            'item' => $canonical,
        ];

        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $breadcrumbItems,
        ];
    @endphp

    <script type="application/ld+json">
        {!! json_encode($productSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>

    <script type="application/ld+json">
        {!! json_encode($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('blackMilkProduct', (product, options, fallbackPriceLabel, numberLocale, selectOptionsLabel, gels = []) => ({
                qty: 1,
                selected: {},
                gelSearch: '',
                selectedGels: [],
                requiredGelCount: Number(product.gel_selection_count),
                adding: false,

                get filteredGels() {
                    const normalize = value => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
                    const words = normalize(this.gelSearch).trim().split(/\s+/).filter(Boolean);
                    return gels.filter(gel => words.every(word => normalize([gel.name, gel.name_en, gel.sku].join(' ')).includes(word)));
                },

                gelCount(id) {
                    return this.selectedGels.filter(gel => gel.id === id).length;
                },

                addGel(gel) {
                    if (this.selectedGels.length < this.requiredGelCount) this.selectedGels.push(gel);
                },

                removeGel(id) {
                    const index = this.selectedGels.findIndex(gel => gel.id === id);
                    if (index >= 0) this.selectedGels.splice(index, 1);
                },

                init() {
                    options.forEach(option => {
                        const firstChoice = option.choices[0];

                        if (! firstChoice) {
                            return;
                        }

                        this.selected = {
                            ...this.selected,
                            [option.id]: {
                                ...firstChoice,
                                id: option.id,
                                label: option.label,
                            },
                        };
                    });

                    this.$nextTick(() => {
                        if (this.$refs.price) {
                            this.$refs.price.textContent = this.displayPrice;
                        }
                    });
                },

                selectOption(optionId, optionLabel, choice, animatePrice = true) {
                    const previousPrice = this.currentPrice;

                    this.selected = {
                        ...this.selected,
                        [optionId]: {
                            ...choice,
                            id: optionId,
                            label: optionLabel,
                        },
                    };

                    const nextPrice = this.currentPrice;

                    this.$nextTick(() => {
                        if (! this.$refs.price) {
                            return;
                        }

                        if (
                            animatePrice
                            && previousPrice !== null
                            && nextPrice !== null
                            && Number.isFinite(Number(previousPrice))
                            && Number.isFinite(Number(nextPrice))
                            && Number(previousPrice) !== Number(nextPrice)
                        ) {
                            this.$refs.price.dispatchEvent(new CustomEvent('motion-number-trend', {
                                detail: {
                                    from: Number(previousPrice),
                                    to: Number(nextPrice),
                                    locale: numberLocale,
                                    currency: 'EUR',
                                },
                            }));

                            return;
                        }

                        this.$refs.price.textContent = this.displayPrice;
                    });
                },

                isSelected(optionId, choiceKey) {
                    return this.selected[optionId]?.key === choiceKey;
                },

                get allOptionsSelected() {
                    return options.every(option => Boolean(this.selected[option.id]));
                },

                get pricedOption() {
                    return Object.values(this.selected)
                        .filter(option => option.price !== null && option.price !== undefined)
                        .at(-1);
                },

                get currentOriginalPrice() {
                    return this.pricedOption ? Number(this.pricedOption.price)
                        : (product.price != null ? Number(product.price) : null);
                },

                get currentPrice() {
                    return this.pricedOption ? Number(this.pricedOption.sale_price)
                        : (product.sale_price != null ? Number(product.sale_price) : null);
                },

                get originalPriceLabel() {
                    return this.currentOriginalPrice === null ? '' : this.formatPrice(this.currentOriginalPrice);
                },

                get isReady() {
                    return product.available && this.allOptionsSelected
                        && (! product.requires_gel_selection || this.selectedGels.length === this.requiredGelCount)
                        && this.currentPrice !== null
                        && Number.isFinite(Number(this.currentPrice));
                },

                get displayPrice() {
                    if (this.currentPrice === null) {
                        return fallbackPriceLabel || selectOptionsLabel;
                    }

                    return this.formatPrice(this.currentPrice);
                },

                formatPrice(price) {
                    return new Intl.NumberFormat(numberLocale, {
                        style: 'currency',
                        currency: 'EUR',
                        minimumFractionDigits: Number.isInteger(price) ? 0 : 2,
                        maximumFractionDigits: 2,
                    }).format(price);
                },

                async addToCart() {
                    if (! this.isReady || ! product.available || this.adding) {
                        return;
                    }

                    this.adding = true;
                    try {
                        await this.$store.cart.addItem(product, this.selected, this.qty, [...this.selectedGels]);
                    } finally {
                        this.adding = false;
                    }
                },
            }));
        });
    </script>

    <main>
        <section class="px-3 pb-16 pt-10 sm:px-5 sm:pb-20 sm:pt-14 lg:px-8 lg:pb-24 lg:pt-16">
            <div class="mx-auto max-w-[1560px]">
                <nav
                    aria-label="{{ __('Fil d’Ariane') }}"
                    class="hidden flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-widest text-zinc-500 sm:flex"
                >
                    <a href="{{ route('home') }}" class="transition hover:text-zinc-900">
                        {{ __('Accueil') }}
                    </a>

                    <x-lucide-chevron-right class="h-3 w-3" />

                    <a href="{{ route('shop.index') }}" class="transition hover:text-zinc-900">
                        {{ __('Boutique') }}
                    </a>

                    @if ($categoryName)
                        <x-lucide-chevron-right class="h-3 w-3" />

                        <a href="{{ $categoryUrl }}" class="transition hover:text-zinc-900">
                            {{ $categoryName }}
                        </a>
                    @endif

                    <x-lucide-chevron-right class="h-3 w-3" />

                    <span class="text-zinc-900">{{ $productName }}</span>
                </nav>

                <div class="-mt-6 md:mt-8 grid gap-10 lg:grid-cols-12 lg:gap-12 xl:gap-16">
                    <div class="lg:col-span-6" data-product-gallery>
                        <div class="relative">
                            <div
                                class="overflow-hidden rounded-3xl bg-white"
                                data-embla-viewport
                                role="region"
                                aria-roledescription="{{ __('carrousel') }}"
                                aria-label="{{ __('Galerie de :product', ['product' => $productName]) }}"
                            >
                                <div class="flex touch-pan-y">
                                @if ($images->isNotEmpty())
                                    @foreach ($images as $index => $image)
                                        <div
                                            class="relative aspect-square min-w-0 flex-[0_0_100%]"
                                            role="group"
                                            aria-roledescription="{{ __('diapositive') }}"
                                            aria-label="{{ ($index + 1).' / '.$images->count() }}"
                                        >
                                            <img
                                                src="{{ $image['url'] }}"
                                                @if ($image['srcset'])
                                                    srcset="{{ $image['srcset'] }}"
                                                @endif
                                                alt="{{ $productName }}{{ $images->count() > 1 ? ' — '.($index + 1) : '' }}"
                                                class="h-full w-full select-none object-contain p-6 sm:p-10 lg:p-12"
                                                draggable="false"
                                                @if ($index === 0)
                                                    fetchpriority="high"
                                                @else
                                                    loading="lazy"
                                                @endif
                                            >

                                            @if ($product->is_new && $index === 0)
                                                <span class="absolute left-5 top-5 rounded-full bg-[#DDA1AA] px-4 py-2 text-xs font-semibold uppercase tracking-widest text-zinc-900">
                                                    {{ __('Nouveau') }}
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                @else
                                    <div class="flex aspect-square min-w-0 flex-[0_0_100%] items-center justify-center text-zinc-300">
                                        <x-lucide-image-off class="h-8 w-8" />
                                        <span class="sr-only">{{ __('Image indisponible') }}</span>
                                    </div>
                                @endif
                                </div>
                            </div>

                            @if ($images->count() > 1)
                                <div class="pointer-events-none absolute inset-x-0 top-1/2 flex -translate-y-1/2 items-center justify-between px-4 sm:px-5">
                                    <button
                                        type="button"
                                        data-embla-prev
                                        class="pointer-events-auto flex h-11 w-11 items-center justify-center rounded-full bg-white/90 text-zinc-900 shadow-sm backdrop-blur transition hover:bg-white disabled:pointer-events-none disabled:opacity-30"
                                        aria-label="{{ __('Image précédente') }}"
                                    >
                                        <x-lucide-chevron-left class="h-5 w-5" />
                                    </button>

                                    <button
                                        type="button"
                                        data-embla-next
                                        class="pointer-events-auto flex h-11 w-11 items-center justify-center rounded-full bg-white/90 text-zinc-900 shadow-sm backdrop-blur transition hover:bg-white disabled:pointer-events-none disabled:opacity-30"
                                        aria-label="{{ __('Image suivante') }}"
                                    >
                                        <x-lucide-chevron-right class="h-5 w-5" />
                                    </button>
                                </div>
                            @endif
                        </div>

                        @if ($images->count() > 1)
                            <div class="-mx-1 mt-3 flex gap-3 overflow-x-auto px-1 py-1 pb-2" aria-label="{{ __('Miniatures du produit') }}">
                                @foreach ($images as $index => $image)
                                    <button
                                        type="button"
                                        data-embla-thumb
                                        class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl bg-white transition {{ $index === 0 ? 'ring-2 ring-[#DDA1AA]' : 'ring-1 ring-zinc-200 hover:ring-zinc-400' }}"
                                        aria-label="{{ __('Voir l’image :number', ['number' => $index + 1]) }}"
                                        aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                                    >
                                        <img
                                            src="{{ $image['thumb'] }}"
                                            alt=""
                                            class="h-full w-full select-none object-cover"
                                            draggable="false"
                                            loading="lazy"
                                        >
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div
                        class="lg:col-span-6"
                        x-data="blackMilkProduct(
                            @js($cartProduct),
                            @js($productOptions),
                            @js($priceLabel),
                            @js($numberLocale),
                            @js(__('Sélectionnez les options')),
                            @js($boxGels ?? [])
                        )"
                    >
                        <div @class(['lg:sticky lg:top-8', 'lg:z-45' => $product->available && $product->requires_gel_selection])>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($categoryName)
                                    <a
                                        href="{{ $categoryUrl }}"
                                        class="rounded-full bg-[#EFDDE0] px-4 py-2 text-xs font-semibold uppercase tracking-widest text-bmlk-brand transition hover:bg-[#DDA1AA] hover:text-zinc-900"
                                    >
                                        {{ $categoryName }}
                                    </a>
                                @endif

                                @if ($productTag)
                                    <span class="text-xs font-semibold uppercase tracking-widest text-zinc-500">
                                        {{ $productTag }}
                                    </span>
                                @endif
                            </div>

                            <h1 class="mt-6 font-serif text-5xl font-medium leading-none tracking-tight text-zinc-900 sm:text-6xl">
                                {{ $productName }}
                            </h1>

                            @if ($priceLabel || $productOptions !== [])
                                <div class="mt-6 flex flex-wrap items-baseline gap-3">
                                    <p
                                        x-ref="price"
                                        class="font-serif text-3xl font-medium text-zinc-900"
                                        data-number-trend
                                    >{{ $priceLabel ?: __('Sélectionnez les options') }}</p>

                                    @if ($product->discountPercent() > 0)
                                        <p class="text-sm text-zinc-400 line-through" x-text="originalPriceLabel" x-show="currentOriginalPrice !== null">{{ $product->price !== null ? \App\Models\Product::formatPriceValue($product->price).' €' : '' }}</p>
                                        <span class="rounded-full bg-bmlk-brand px-2.5 py-1 text-xs font-semibold text-white">−{{ $product->discountPercent() }}%</span>
                                    @elseif ($product->compare_at_price !== null && $product->price !== null && (float) $product->compare_at_price > (float) $product->price)
                                        <p class="text-sm text-zinc-400 line-through">
                                            {{ $product->formatted_compare_at_price }} €
                                        </p>
                                    @endif
                                </div>
                            @endif

                            @if ($product->stock !== null)
                                <p data-product-stock="{{ $product->stock }}" class="mt-3 text-sm font-medium {{ $product->stock > 0 ? 'text-zinc-500' : 'text-bmlk-brand' }}">
                                    {{ $product->stock > 0 ? __(':count en stock', ['count' => $product->stock]) : __('Rupture de stock') }}
                                </p>
                            @endif

                            @if ($productDescription)
                                <p class="mt-6 max-w-xl text-base leading-8 text-zinc-600 sm:text-lg">
                                    {{ $productDescription }}
                                </p>
                            @elseif ($categoryDescription)
                                <p class="mt-6 max-w-xl text-base leading-8 text-zinc-600 sm:text-lg">
                                    {{ __(':product appartient à la collection :category. :description', [
                                        'product' => $productName,
                                        'category' => $categoryName,
                                        'description' => $categoryDescription,
                                    ]) }}
                                </p>
                            @endif

                            @if (($product->claims ?? []) !== [] || $sizeLabel)
                                <div class="mt-7 flex flex-wrap gap-2">
                                    @foreach ($product->claims ?? [] as $claim)
                                        <span class="rounded-full bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-zinc-700">
                                            {{ $claim }}
                                        </span>
                                    @endforeach

                                    @if ($sizeLabel)
                                        <span class="rounded-full bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-zinc-700">
                                            {{ $sizeLabel }}
                                        </span>
                                    @endif
                                </div>
                            @endif

                            @if ($productOptions !== [])
                                <div class="mt-9 space-y-6">
                                    @foreach ($productOptions as $option)
                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-widest text-zinc-500">
                                                {{ $option['label'] }}
                                            </p>

                                            <div class="relative mt-3 inline-flex max-w-full flex-wrap gap-1 rounded-full bg-white p-1 shadow-sm" data-option-tabs>
                                                <span class="pointer-events-none absolute left-0 top-0 z-0 rounded-full border border-bmlk-brand bg-bmlk-brand" data-option-indicator></span>

                                                @foreach ($option['choices'] as $choice)
                                                    <button
                                                        type="button"
                                                        @click="selectOption(
                                                            @js($option['id']),
                                                            @js($option['label']),
                                                            @js($choice)
                                                        )"
                                                        :data-selected="isSelected(@js($option['id']), @js($choice['key'])) ? 'true' : 'false'"
                                                        :aria-pressed="isSelected(@js($option['id']), @js($choice['key']))"
                                                        :class="isSelected(@js($option['id']), @js($choice['key']))
                                                            ? 'text-white'
                                                            : 'text-zinc-700 hover:text-zinc-900'"
                                                        class="relative z-10 rounded-full border border-transparent px-4 py-2.5 text-sm transition-colors duration-200"
                                                        data-option-tab
                                                    >
                                                        <span>{{ $choice['display'] }}</span>

                                                        @if ($choice['price'] !== null)
                                                            <span
                                                                class="ml-1 text-xs transition-colors duration-200"
                                                                :class="isSelected(@js($option['id']), @js($choice['key'])) ? 'text-zinc-100' : 'text-zinc-500'"
                                                            >
                                                                · {{ $choice['formatted_price'] }} €
                                                            </span>
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($product->available && $product->requires_gel_selection)
                                @include('shop.partials.gel-box-picker')
                            @endif

                            @if ($product->available)
                            <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                                <div class="flex h-13 items-center justify-between rounded-full bg-white px-2 sm:w-36">
                                    <button
                                        type="button"
                                        @click="qty = Math.max(1, qty - 1)"
                                        class="flex h-10 w-10 items-center justify-center rounded-full text-bmlk-brand transition hover:bg-[#F3E4E7]"
                                        aria-label="{{ __('Réduire la quantité') }}"
                                    >
                                        <x-lucide-minus class="h-4 w-4" />
                                    </button>

                                    <span class="min-w-8 text-center text-sm font-semibold" x-text="qty"></span>

                                    <button
                                        type="button"
                                        @click="qty++"
                                        class="flex h-10 w-10 items-center justify-center rounded-full text-bmlk-brand transition hover:bg-[#F3E4E7]"
                                        aria-label="{{ __('Augmenter la quantité') }}"
                                    >
                                        <x-lucide-plus class="h-4 w-4" />
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    @click="addToCart()"
                                    :disabled="! isReady || adding"
                                    :class="isReady
                                        ? 'bg-bmlk-brand text-white hover:bg-[#945763]'
                                        : 'cursor-not-allowed bg-zinc-200 text-zinc-400'"
                                    class="flex h-13 w-full shrink-0 items-center justify-center gap-2 rounded-full px-7 text-xs font-semibold uppercase tracking-widest transition sm:w-auto sm:flex-1"
                                >
                                    <x-lucide-shopping-bag class="h-4 w-4" />
                                    <span x-show="isReady">{{ __('Ajouter au panier') }}</span>
                                    <span x-show="! isReady">{{ $product->requires_gel_selection ? trans_choice('Choisissez votre gel|Choisissez vos :count gels', (int) $product->gel_selection_count) : __('Choisissez les options') }}</span>
                                </button>
                            </div>

                            @else
                                <p class="mt-9 inline-flex rounded-full bg-[#F3E4E7] px-5 py-3 text-sm font-medium text-bmlk-brand" role="status">
                                    {{ __('Ce produit est temporairement indisponible.') }}
                                </p>
                            @endif

                            <div class="mt-5 grid gap-3 text-sm leading-6 text-zinc-500 sm:grid-cols-2">
                                <div class="flex gap-3">
                                    <x-lucide-package-check class="mt-1 h-4 w-4 shrink-0 text-bmlk-brand" />
                                    <a href="{{ route('delivery.terms') }}" class="underline decoration-bmlk-brand/40 underline-offset-4 transition hover:text-bmlk-brand hover:decoration-bmlk-brand">{{ __('Livraison sous 3 à 5 jours ouvrés') }}</a>
                                </div>

                                <div class="flex gap-3">
                                    <x-lucide-shield-check class="mt-1 h-4 w-4 shrink-0 text-bmlk-brand" />
                                    <span>{{ __('Produit professionnel BLACK MILK') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if ($details !== [] || $contents !== [] || $categoryUse)
            <section class="border-t border-zinc-200 px-3 py-16 sm:px-5 sm:py-20 lg:px-8 lg:py-24">
                <div class="mx-auto grid max-w-[1560px] gap-10 lg:grid-cols-12 lg:gap-16">
                    <div class="lg:col-span-4">
                        <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-brand">
                            {{ __('Détails du produit') }}
                        </p>

                        <h2 class="mt-4 font-serif text-4xl font-medium leading-none tracking-tight text-zinc-900 sm:text-5xl">
                            {{ __('Tout ce qu’il faut savoir') }}
                        </h2>
                    </div>

                    <div class="lg:col-span-7 lg:col-start-6">
                        @if ($contents !== [])
                            <div class="mb-10 rounded-3xl bg-white p-6 sm:p-8">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#EFDDE0] text-bmlk-brand">
                                        <x-lucide-package-open class="h-4 w-4" />
                                    </span>

                                    <h3 class="font-serif text-2xl font-medium text-zinc-900">
                                        {{ __('Contenu') }}
                                    </h3>
                                </div>

                                <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                                    @foreach ($contents as $item)
                                        <li class="flex gap-3 text-sm leading-6 text-zinc-600">
                                            <x-lucide-check class="mt-1 h-4 w-4 shrink-0 text-bmlk-brand" />
                                            <span>{{ is_array($item) ? json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $item }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="border-t border-zinc-200">
                            @foreach ($details as $detail)
                                @php
                                    $detailTitle = data_get($detail, 'title');
                                    $detailBody = data_get($detail, 'body');
                                @endphp

                                @if ($detailTitle || $detailBody)
                                    <details class="group border-b border-zinc-200">
                                        <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-6">
                                            <h3 class="text-sm font-semibold uppercase tracking-widest text-zinc-900">
                                                {{ $detailTitle ?: __('Informations') }}
                                            </h3>

                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#EFDDE0] text-bmlk-brand">
                                                <x-lucide-plus class="h-4 w-4 group-open:hidden" />
                                                <x-lucide-minus class="hidden h-4 w-4 group-open:block" />
                                            </span>
                                        </summary>

                                        @if ($detailBody)
                                            <div class="max-w-3xl whitespace-pre-line pb-7 text-base leading-8 text-zinc-600">
                                                {{ $detailBody }}
                                            </div>
                                        @endif
                                    </details>
                                @endif
                            @endforeach

                            @if ($categoryUse)
                                <details class="group border-b border-zinc-200">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-6">
                                        <h3 class="text-sm font-semibold uppercase tracking-widest text-zinc-900">
                                            {{ __('Utilisation') }}
                                        </h3>

                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#EFDDE0] text-bmlk-brand">
                                            <x-lucide-plus class="h-4 w-4 group-open:hidden" />
                                            <x-lucide-minus class="hidden h-4 w-4 group-open:block" />
                                        </span>
                                    </summary>

                                    <div class="max-w-3xl whitespace-pre-line pb-7 text-base leading-8 text-zinc-600">
                                        {{ $categoryUse }}
                                    </div>
                                </details>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if ($recommended->isNotEmpty())
            <section class="px-3 py-8 sm:px-5 sm:py-10 lg:px-8 lg:py-12">
                <div class="mx-auto max-w-[1560px] overflow-hidden rounded-3xl bg-[#DDA1AA] px-6 py-12 sm:px-10 sm:py-14 lg:px-14 lg:py-16 xl:px-16">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-widest text-zinc-700">
                                {{ __('Sélection BLACK MILK') }}
                            </p>

                            <h2 class="mt-4 font-serif text-4xl font-medium leading-none tracking-tight text-zinc-900 sm:text-5xl">
                                {{ __('Tu pourrais') }}
                                <span class="italic text-white">{{ __('aussi aimer') }}</span>
                            </h2>
                        </div>

                        <a
                            href="{{ $categoryUrl }}"
                            class="group inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-zinc-900"
                        >
                            {{ __('Voir la collection') }}
                            <x-lucide-arrow-right class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                        </a>
                    </div>

                    <div class="-mx-6 mt-10 flex snap-x snap-mandatory gap-4 overflow-x-auto px-6 pb-2 sm:-mx-10 sm:px-10 lg:mx-0 lg:grid lg:grid-cols-4 lg:gap-5 lg:overflow-visible lg:px-0">
                        @foreach ($recommended as $recommendedProduct)
                            @php
                                $recommendedSlug = $recommendedProduct->getTranslation('slug', $locale, false)
                                    ?: $recommendedProduct->getTranslation('slug', 'fr', false);

                                $recommendedUrl = $recommendedSlug
                                    ? route('shop.product', ['slug' => $recommendedSlug])
                                    : route('shop.index');

                                $recommendedImage = $recommendedProduct->storefrontImageUrl('card');
                            @endphp

                            <article class="group/card w-3/4 shrink-0 snap-start sm:w-2/5 lg:w-auto">
                                <a href="{{ $recommendedUrl }}" class="block">
                                    <div class="relative aspect-[3/4] overflow-hidden rounded-2xl">
                                        @unless ($recommendedProduct->available)
                                            <span class="absolute right-3 top-3 z-20 rounded-full bg-white/95 px-3 py-1.5 text-xs font-medium text-bmlk-brand">{{ __('Indisponible') }}</span>
                                        @endunless
                                        @if ($recommendedImage)
                                            <img
                                                src="{{ $recommendedImage }}"
                                                alt="{{ $recommendedProduct->name }}"
                                                class="h-full w-full object-cover transition duration-500 group-hover/card:scale-105"
                                                loading="lazy"
                                            >

                                            <span class="pointer-events-none absolute left-1/2 top-1/2 z-10 flex h-14 w-14 -translate-x-1/2 -translate-y-1/2 scale-90 items-center justify-center rounded-full bg-white text-zinc-900 opacity-0 shadow-sm transition duration-300 group-hover/card:scale-100 group-hover/card:opacity-100 group-focus-within/card:scale-100 group-focus-within/card:opacity-100" aria-hidden="true">
                                                <x-lucide-arrow-up-right class="h-5 w-5" stroke-width="1.5" />
                                            </span>
                                        @endif
                                    </div>

                                    <div class="pt-4">
                                        @if ($recommendedProduct->tag)
                                            <p class="truncate text-[11px] uppercase tracking-widest text-white">
                                                {{ $recommendedProduct->tag }}
                                            </p>
                                        @endif

                                        <div class="mt-2 flex items-start justify-between gap-3">
                                            <h3 class="font-serif font-medium leading-tight text-zinc-900">
                                                {{ $recommendedProduct->name }}
                                            </h3>

                                            <div class="shrink-0 pt-1 text-sm font-semibold text-zinc-900">
                                                <x-product-price :product="$recommendedProduct" />
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </main>
</x-layout>
