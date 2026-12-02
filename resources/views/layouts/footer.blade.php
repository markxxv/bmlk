<footer class="px-3 pb-3 pt-16 sm:px-5 sm:pb-5 sm:pt-20 lg:px-8 lg:pb-8 lg:pt-24">
    <div class="mx-auto max-w-[1560px] overflow-hidden rounded-3xl bg-bmlk-footer text-accent">
        <div class="grid gap-14 px-7 py-10 sm:px-10 sm:py-12 lg:grid-cols-12 lg:px-14 lg:py-16 xl:px-16">
            <div class="lg:col-span-7">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center gap-3"
                    aria-label="{{ __('BLACK MILK') }}"
                >
                    <img
                        src="/img/logo.png"
                        alt=""
                        class="h-12 w-12 object-contain"
                    >

                    <span class="text-xs font-semibold uppercase tracking-widest text-bmlk-footer-muted">
                        {{ __('Paris · France') }}
                    </span>
                </a>

                <div class="mt-12 sm:mt-16" data-blur-reveal data-blur-stagger="0.09" data-blur-duration="0.85" data-blur-y="16" data-blur-pixels="7">
                    <p class="font-serif text-5xl font-medium leading-none tracking-tight sm:text-6xl lg:text-7xl xl:text-8xl" data-blur-reveal-item>
                        {{ __('Black milk') }}
                    </p>
                </div>

                <p class="mt-8 max-w-xl text-base leading-7 text-bmlk-footer-muted sm:text-lg" data-reveal data-reveal-y="14" data-reveal-duration="0.8">
                    {{ __('Des formules professionnelles créées par des expertes pour sublimer votre savoir-faire') }}
                </p>
            </div>

            <div class="flex flex-col justify-between gap-10 lg:col-span-5 lg:pl-10">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-footer-muted">
                        {{ __('Contactez-nous') }}
                    </p>

                    <div class="mt-5 space-y-3" data-blur-reveal data-blur-stagger="0.09" data-blur-duration="0.8" data-blur-y="14" data-blur-pixels="7">
                        <a
                            href="mailto:office.blackmilk@gmail.com"
                            class="group flex items-center justify-between rounded-2xl bg-bmlk-page px-5 py-4 transition hover:bg-white"
                            data-blur-reveal-item
                        >
                            <span class="flex items-center gap-4">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-bmlk-footer text-accent">
                                    <x-lucide-mail class="h-4 w-4" />
                                </span>

                                <span>
                                    <span class="block text-xs uppercase tracking-widest text-bmlk-footer-muted">
                                        {{ __('Email') }}
                                    </span>
                                    <span class="mt-1 block text-sm text-accent">
                                        {{ __('office.blackmilk@gmail.com') }}
                                    </span>
                                </span>
                            </span>

                            <x-lucide-arrow-up-right class="h-4 w-4 text-bmlk-footer-muted transition group-hover:text-accent" />
                        </a>

                        <a
                            href="https://www.instagram.com/black_milk_fr/"
                            target="_blank"
                            rel="noopener"
                            class="group flex items-center justify-between rounded-2xl bg-bmlk-page px-5 py-4 transition hover:bg-white"
                            data-blur-reveal-item
                        >
                            <span class="flex items-center gap-4">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-bmlk-footer text-accent">
                                    <x-lucide-instagram class="h-4 w-4" />
                                </span>

                                <span>
                                    <span class="block text-xs uppercase tracking-widest text-bmlk-footer-muted">
                                        {{ __('Instagram') }}
                                    </span>
                                    <span class="mt-1 block text-sm text-accent">
                                        {{ __('@black_milk_fr') }}
                                    </span>
                                </span>
                            </span>

                            <x-lucide-arrow-up-right class="h-4 w-4 text-bmlk-footer-muted transition group-hover:text-accent" />
                        </a>
                    </div>
                </div>

                <div class="flex items-center gap-3 text-sm text-bmlk-footer-muted">
                    <x-lucide-map-pin class="h-4 w-4 text-accent" />
                    <span>{{ __('Conçu à Paris. Distribué dans plus de 50 pays') }}</span>
                </div>
            </div>
        </div>

        <div class="grid gap-10 border-t border-bmlk-footer-line px-7 py-10 sm:px-10 lg:grid-cols-12 lg:px-14 xl:px-16">
            <div class="lg:col-span-7">
                <div class="grid grid-cols-2 gap-8 sm:gap-12" data-blur-reveal data-blur-stagger="0.08" data-blur-duration="0.8" data-blur-y="14" data-blur-pixels="6">
                    <nav data-blur-reveal-item>
                        <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-footer-muted">
                            {{ __('Navigation') }}
                        </p>

                        <div class="mt-5 space-y-3">
                            <a href="{{ route('shop.index') }}" class="block text-sm text-bmlk-footer-muted transition hover:text-accent">{{ __('Produits') }}</a>
                            <a href="{{ route('home') }}#coffrets" class="block text-sm text-bmlk-footer-muted transition hover:text-accent">{{ __('Coffrets') }}</a>
                            <a href="{{ route('formations') }}" class="block text-sm text-bmlk-footer-muted transition hover:text-accent">{{ __('Formations') }}</a>
                            <a href="{{ route('reparation') }}" class="block text-sm text-bmlk-footer-muted transition hover:text-accent">{{ __('Réparation d’outils') }}</a>
                            <a href="{{ route('createurs') }}" class="block text-sm text-bmlk-footer-muted transition hover:text-accent">{{ __('Ambassadeurs') }}</a>
                            <a href="#" class="block text-sm text-bmlk-footer-muted transition hover:text-accent">{{ __('Notre histoire') }}</a>
                            <a href="{{ route('where-to-buy') }}" class="block text-sm text-bmlk-footer-muted transition hover:text-accent">{{ __('Points de vente') }}</a>
                           {{-- <a href="#" class="block text-sm text-bmlk-footer-muted transition hover:text-accent">{{ __('Contact') }}</a> --}}
                        </div>
                    </nav>

                    <nav data-blur-reveal-item>
                        <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-footer-muted">
                            {{ __('Collections') }}
                        </p>

                        <div class="mt-5 space-y-3">
                            @foreach ($footerCategories as $footerCategory)
                                @php
                                    $footerLocale = in_array(app()->getLocale(), config('app.supported_locales', ['fr']), true) ? app()->getLocale() : 'fr';
                                    $footerCategorySlug = $footerCategory->getTranslation('slug', $footerLocale, false)
                                        ?: $footerCategory->getTranslation('slug', 'fr', false);
                                @endphp

                                @if ($footerCategorySlug)
                                    <a href="{{ route('shop.category', ['slug' => $footerCategorySlug]) }}" class="block text-sm text-bmlk-footer-muted transition hover:text-accent">
                                        {{ $footerCategory->name }}
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </nav>
                </div>
            </div>

            <div class="flex items-start justify-between gap-6 lg:col-span-5 lg:pl-10" data-reveal data-reveal-y="12" data-reveal-duration="0.75">
                <div>
                    <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-bmlk-footer-muted">
                        <x-lucide-languages class="h-4 w-4" />
                        <span>{{ __('Langue') }}</span>
                    </div>

                    <div class="mt-4 flex gap-5 text-sm">
                        @foreach (\App\Support\LocaleUrls::all() ?: collect(config('app.supported_locales'))->mapWithKeys(fn ($code) => [$code => route('home', ['locale' => $code])])->all() as $code => $url)
                            <a href="{{ $url }}" hreflang="{{ $code }}" lang="{{ $code }}"
                               class="{{ $code === app()->getLocale() ? 'font-semibold text-accent' : 'text-bmlk-footer-muted transition hover:text-accent' }}">{{ strtoupper($code) }}</a>
                        @endforeach
                    </div>

                    @if ($footerQualiopiSlug)
                        <a href="{{ route('page', ['slug' => $footerQualiopiSlug]) }}" class="mt-5 block text-sm text-bmlk-footer-muted transition hover:text-accent">Certification Qualiopi</a>
                    @endif
                </div>

                <a
                    href="#"
                    class="flex h-11 w-11 items-center justify-center rounded-full border border-bmlk-footer-line text-bmlk-footer-muted transition hover:border-accent hover:text-accent"
                    aria-label="{{ __('Retour en haut') }}"
                    onclick="window.scrollTo({ top: 0, behavior: 'smooth' }); return false;"
                >
                    <x-lucide-arrow-up class="h-4 w-4" />
                </a>
            </div>
        </div>

        <div class="flex flex-col gap-5 bg-accent px-7 py-5 text-white sm:px-10 lg:flex-row lg:items-center lg:justify-between lg:px-14 xl:px-16" data-reveal data-reveal-y="10" data-reveal-duration="0.7">
            <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
                <span class="font-serif text-xl italic">
                    {{ __('made with love · Paris') }}
                </span>

                <span class="text-xs">
                    {{ __('© 2026 BLACK MILK France') }}
                </span>
            </div>

            <nav class="flex flex-wrap gap-x-5 gap-y-2 text-xs">
                <a href="{{ route('delivery.terms') }}" class="transition hover:text-bmlk-footer">{{ __('Livraison') }}</a>
                <a href="{{ route('page', ['slug' => 'conditions-generales-de-vente']) }}" class="transition hover:text-bmlk-footer">{{ __('CGV') }}</a>
                <a href="{{ route('page', ['slug' => 'mentions-legales']) }}" class="transition hover:text-bmlk-footer">{{ __('Mentions légales') }}</a>
                <a href="{{ route('page', ['slug' => 'politique-de-confidentialite']) }}" class="transition hover:text-bmlk-footer">{{ __('Confidentialité') }}</a>
                <a href="{{ route('page', ['slug' => 'politique-de-cookies']) }}" class="transition hover:text-bmlk-footer">{{ __('Cookies') }}</a>
            </nav>
        </div>
        <div class="bmlk-packaging-stripe" aria-hidden="true"></div>
    </div>
</footer>
