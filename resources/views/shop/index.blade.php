<x-layout
    :title="$metaTitle"
    :meta-description="$metaDescription"
    :canonical="$canonical"
    :admin-edit-url="$currentCategory && auth()->user()?->is_admin ? \App\Filament\Resources\Categories\CategoryResource::getUrl('edit', ['record' => $currentCategory], panel: 'admin') : null"
>
    @php
        $locale = in_array(app()->getLocale(), config('app.supported_locales', ['fr']), true) ? app()->getLocale() : 'fr';

        $pageTitle = $currentCategory
            ? ($currentCategory->getTranslation('name', $locale, false) ?: $currentCategory->getTranslation('name', 'fr', false))
            : __('Boutique');

        $collectionSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $pageTitle,
            'description' => $metaDescription,
            'url' => $canonical,
        ];
    @endphp

    <script type="application/ld+json">
        {!! json_encode($collectionSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>

    <main>
        <section class="px-3 pb-3 pt-3 sm:px-5 sm:pb-14 sm:pt-8 lg:px-8 lg:pb-16">
            <div class="mx-auto max-w-[1560px]">
                <nav aria-label="{{ __('Fil d’Ariane') }}" class="flex items-center gap-2 text-[10px] sm:text-xs font-semibold uppercase tracking-widest text-zinc-500" data-reveal data-reveal-y="8" data-reveal-duration="0.65">
                    <a href="{{ route('home') }}" class="transition hover:text-zinc-900">
                        {{ __('Accueil') }}
                    </a>

                    <x-lucide-chevron-right class="h-3 w-3" />

                    @if ($currentCategory)
                        <a href="{{ route('shop.index') }}" class="transition hover:text-zinc-900">
                            {{ __('Boutique') }}
                        </a>

                        <x-lucide-chevron-right class="h-3 w-3" />

                        <span class="text-zinc-900">{{ $pageTitle }}</span>
                    @else
                        <span class="text-zinc-900">{{ __('Boutique') }}</span>
                    @endif
                </nav>

                <div class="mt-3 grid gap-1 sm:mt-4 sm:gap-8 lg:grid-cols-12 lg:items-end">
                    <div class="lg:col-span-8">
                        <!-- <p class="text-[10px] font-semibold uppercase tracking-widest text-bmlk-brand sm:text-xs" data-reveal data-reveal-y="10" data-reveal-duration="0.7">
                            {{ $currentCategory ? __('Collection BLACK MILK') : __('Catalogue professionnel') }}
                        </p> -->

                        <h1 class="mt-1 max-w-5xl font-serif text-4xl font-medium leading-none tracking-tight text-zinc-900 sm:mt-4 sm:text-6xl lg:text-7xl" data-reveal-title data-reveal-title-duration="1">
                            {{ $pageTitle }}
                        </h1>
                    </div>

                    <div class="hidden sm:block lg:col-span-4 lg:text-right">
                        <p class="text-xs text-zinc-500 sm:text-sm" data-reveal data-reveal-y="10" data-reveal-duration="0.7" data-reveal-delay="0.12">
                            {{ trans_choice(':count produit|:count produits', $products->total(), ['count' => $products->total()]) }}
                        </p>
                    </div>
                </div>

                <nav
                    aria-label="{{ __('Catégories de produits') }}"
                    class="-mx-3 mt-4 flex gap-2 overflow-x-auto px-3 pb-2 sm:-mx-5 sm:mt-10 sm:px-5 lg:mx-0 lg:px-0"
                    data-blur-reveal
                    data-blur-stagger="0.05"
                    data-blur-duration="0.65"
                    data-blur-y="10"
                    data-blur-pixels="5"
                >
                    <a
                        href="{{ route('shop.index') }}"
                        class="shrink-0 rounded-full px-5 py-3 text-xs font-semibold uppercase tracking-widest transition {{ $currentCategory ? 'bg-white text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900' : 'bg-[#DDA1AA] text-zinc-900' }}"
                        data-blur-reveal-item
                    >
                        {{ __('Tous les produits') }}
                    </a>

                    @foreach ($categories as $category)
                        @php
                            $categorySlug = $category->getTranslation('slug', $locale, false)
                                ?: $category->getTranslation('slug', 'fr', false);

                            $categoryName = $category->getTranslation('name', $locale, false)
                                ?: $category->getTranslation('name', 'fr', false);

                            $active = $currentCategory?->id === $category->id;
                        @endphp

                        <a
                            href="{{ route('shop.category', ['slug' => $categorySlug]) }}"
                            class="shrink-0 rounded-full px-5 py-3 text-xs font-semibold uppercase tracking-widest transition {{ $active ? 'bg-[#DDA1AA] text-zinc-900' : 'bg-white text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900' }}"
                            data-blur-reveal-item
                        >
                            {{ $categoryName }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </section>

        <section class="px-3 pb-16 sm:px-5 sm:pb-20 lg:px-8 lg:pb-24">
            <div class="mx-auto max-w-[1560px]">
                @if ($products->count())
                    <div class="grid grid-cols-3 gap-x-2 gap-y-5 min-[480px]:grid-cols-4 md:grid-cols-3 md:gap-x-5 md:gap-y-12 xl:grid-cols-6 xl:gap-x-6" data-blur-reveal data-blur-duration="0.72" data-blur-y="18" data-blur-pixels="7" data-blur-amount="0.15" data-blur-once="true" data-blur-per-item="true">
                        @foreach ($products as $product)
                            @php
                                $image = $product->storefrontImageUrl('card');
                                $productSlug = $product->getTranslation('slug', $locale, false)
                                    ?: $product->getTranslation('slug', 'fr', false);
                                $productUrl = $productSlug
                                    ? route('shop.product', ['slug' => $productSlug])
                                    : route('shop.index');
                                $showStockBadge = $product->stock !== null && $product->stock < 10;
                            @endphp

                            <article class="group min-w-0" data-blur-reveal-item>
                                <a href="{{ $productUrl }}" class="block">
                                    <div class="relative aspect-square overflow-hidden rounded-lg bg-white md:aspect-[3/4] md:rounded-2xl md:bg-transparent">
                                        @if ($product->is_new || ! $product->available || $showStockBadge)
                                            <div class="pointer-events-none absolute inset-x-1 top-1 z-20 flex flex-wrap items-start gap-0.5 md:inset-x-3 md:top-3 md:gap-1.5">
                                                @if ($product->is_new)
                                                    <span class="max-w-full rounded-full bg-[#DDA1AA] px-1.5 py-0.5 text-[9px] font-semibold uppercase text-zinc-900 md:px-4 md:py-2 md:text-xs md:tracking-widest">
                                                        {{ __('Nouveau') }}
                                                    </span>
                                                @endif

                                                @if (! $product->available || $showStockBadge)
                                                    <div class="ml-auto flex min-w-0 max-w-full flex-col items-end gap-0.5 md:gap-1">
                                                        @unless ($product->available)
                                                            <span class="max-w-full rounded-full bg-white/95 px-1.5 py-0.5 text-[9px] font-medium text-bmlk-brand md:px-3 md:py-1.5 md:text-xs">{{ __('Indisponible') }}</span>
                                                        @endunless

                                                        @if ($showStockBadge)
                                                            <span data-stock-badge="{{ $product->stock }}" class="max-w-full rounded-full bg-white px-1.5 py-0.5 text-[9px] font-medium md:px-3 md:py-1.5 md:text-xs {{ $product->stock > 0 ? 'text-zinc-700' : 'text-bmlk-brand' }}">
                                                                {{ $product->stock > 0 ? __(':count en stock', ['count' => $product->stock]) : __('Rupture de stock') }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        @endif

                                    @if ($image)
                                        <img
                                            src="{{ $image }}"
                                            alt="{{ $product->name }}"
                                            class="h-full w-full object-contain transition duration-500 md:object-cover md:group-hover:scale-105"
                                            loading="lazy"
                                        >

                                    <span class="pointer-events-none absolute left-1/2 top-1/2 z-10 flex h-14 w-14 -translate-x-1/2 -translate-y-1/2 scale-90 items-center justify-center rounded-full bg-white text-zinc-900 opacity-0 shadow-sm transition duration-300 group-hover:scale-100 group-hover:opacity-100 group-focus-within:scale-100 group-focus-within:opacity-100" aria-hidden="true">
                                        <x-lucide-arrow-up-right class="h-5 w-5" stroke-width="1.5" />
                                    </span>
                                    @else
                                        <div class="flex h-full items-center justify-center text-zinc-300">
                                            <x-lucide-image-off class="h-6 w-6" />
                                            <span class="sr-only">{{ __('Image indisponible') }}</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="pt-1.5 md:pt-4">
                                    @if ($product->tag)
                                        <p class="truncate text-[9px] font-semibold uppercase tracking-widest text-bmlk-brand">
                                            {{ $product->tag }}
                                        </p>
                                    @endif

                                    <div class="mt-1 flex flex-col items-start gap-1 md:mt-2 md:flex-row md:justify-between md:gap-3">
                                        <h2 class="min-w-0 break-words text-xs font-medium leading-tight text-zinc-900 md:text-base">
                                            {{ $product->name }}
                                        </h2>

                                        <div class="min-w-0 max-w-full break-words text-xs font-semibold text-zinc-900 md:shrink-0 md:pt-1 md:text-sm">
                                            <x-product-price :product="$product" />
                                        </div>
                                    </div>
                                </div>
                                </a>
                            </article>
                        @endforeach
                    </div>

                    @if ($products->hasPages())
                        @php
                            $start = max(1, $products->currentPage() - 2);
                            $end = min($products->lastPage(), $products->currentPage() + 2);
                        @endphp

                        <nav aria-label="{{ __('Pagination') }}" class="mt-16 flex items-center justify-center gap-2" data-reveal data-reveal-y="10" data-reveal-duration="0.7">
                            @if ($products->onFirstPage())
                                <span class="flex h-10 w-10 items-center justify-center rounded-full text-zinc-300">
                                    <x-lucide-arrow-left class="h-4 w-4" />
                                </span>
                            @else
                                <a
                                    href="{{ $products->previousPageUrl() }}"
                                    class="flex h-10 w-10 items-center justify-center rounded-full text-zinc-600 transition hover:bg-white hover:text-zinc-900"
                                    aria-label="{{ __('Page précédente') }}"
                                >
                                    <x-lucide-arrow-left class="h-4 w-4" />
                                </a>
                            @endif

                            @for ($page = $start; $page <= $end; $page++)
                                <a
                                    href="{{ $products->url($page) }}"
                                    class="flex h-10 w-10 items-center justify-center rounded-full text-sm transition {{ $page === $products->currentPage() ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-white hover:text-zinc-900' }}"
                                    @if ($page === $products->currentPage()) aria-current="page" @endif
                                >
                                    {{ $page }}
                                </a>
                            @endfor

                            @if ($products->hasMorePages())
                                <a
                                    href="{{ $products->nextPageUrl() }}"
                                    class="flex h-10 w-10 items-center justify-center rounded-full text-zinc-600 transition hover:bg-white hover:text-zinc-900"
                                    aria-label="{{ __('Page suivante') }}"
                                >
                                    <x-lucide-arrow-right class="h-4 w-4" />
                                </a>
                            @else
                                <span class="flex h-10 w-10 items-center justify-center rounded-full text-zinc-300">
                                    <x-lucide-arrow-right class="h-4 w-4" />
                                </span>
                            @endif
                        </nav>
                    @endif
                @else
                    <div class="py-24 text-center">
                        <p class="font-serif text-3xl text-zinc-900">
                            {{ __('Aucun produit dans cette catégorie pour le moment.') }}
                        </p>
                    </div>
                @endif
            </div>
        </section>

        @if ($currentCategory && ($currentCategory->description || $currentCategory->use))
            <section class="border-t border-zinc-200 px-3 py-16 sm:px-5 sm:py-20 lg:px-8 lg:py-24">
                <div class="mx-auto grid max-w-[1560px] gap-10 lg:grid-cols-12">
                    <div class="lg:col-span-4">
                        <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-brand" data-reveal data-reveal-y="10" data-reveal-duration="0.7">
                            {{ __('À propos de la collection') }}
                        </p>

                        <h2 class="mt-4 font-serif text-4xl font-medium leading-none tracking-tight text-zinc-900 sm:text-5xl" data-reveal-title data-reveal-title-duration="0.95">
                            {{ $pageTitle }}
                        </h2>
                    </div>

                    <div class="max-w-3xl lg:col-span-7 lg:col-start-6" data-blur-reveal data-blur-stagger="0.1" data-blur-duration="0.8" data-blur-y="14" data-blur-pixels="6">
                        @if ($currentCategory->description)
                            <div class="text-base leading-8 text-zinc-600 sm:text-lg" data-blur-reveal-item>
                                {{ $currentCategory->description }}
                            </div>
                        @endif

                        @if ($currentCategory->use)
                            <div class="mt-10 border-t border-zinc-200 pt-8" data-blur-reveal-item>
                                <h3 class="text-xs font-semibold uppercase tracking-widest text-zinc-900">
                                    {{ __('Utilisation') }}
                                </h3>

                                <p class="mt-4 text-base leading-8 text-zinc-600">
                                    {{ $currentCategory->use }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    </main>
</x-layout>
