<div x-data="siteSearch(@js(['endpoint' => route('api.search.catalogue', [], false), 'locale' => app()->getLocale(), 'fromPrice' => __('Dès :price €')]))" @open-site-search.window="open()">
    <dialog x-ref="dialog" @cancel.prevent="close()" @close="onClose()" @click.self="close()" aria-label="{{ __('Rechercher un produit') }}" class="site-search-dialog fixed inset-x-0 top-0 bottom-auto m-0 max-h-[85dvh] w-full max-w-none overflow-hidden bg-[#F5F2F2] p-0 text-zinc-900 backdrop:bg-zinc-950/40 backdrop:backdrop-blur-[3px]">
        <div class="mx-auto flex max-h-[85dvh] w-full max-w-[1680px] flex-col">
            <div class="shrink-0 px-4 pt-[max(1rem,env(safe-area-inset-top))] sm:px-7 sm:pt-6 lg:px-9 lg:pt-7">
                <div class="flex items-center gap-3 sm:gap-5">
                    <x-lucide-search class="size-6 shrink-0 text-bmlk-brand/65 sm:size-7" />
                    <input x-ref="input" x-model="query" @input.debounce.180ms="search()" type="search" inputmode="search" autocomplete="off" maxlength="80" spellcheck="false" aria-label="{{ __('Rechercher un produit') }}" placeholder="{{ __('Rechercher un produit') }}…" class="min-h-12 min-w-0 flex-1 appearance-none bg-transparent p-0 text-xl font-semibold tracking-tight text-zinc-900 outline-none placeholder:font-normal placeholder:text-zinc-400 sm:text-3xl [&::-webkit-search-cancel-button]:hidden">
                    <button x-show="query.length" type="button" @click="clear()" class="grid size-9 shrink-0 place-items-center rounded-full text-zinc-400 transition hover:text-bmlk-brand focus-visible:outline-2 focus-visible:outline-bmlk-brand" aria-label="{{ __('Effacer la recherche') }}">
                        <x-lucide-x class="size-4" />
                    </button>
                    <button type="button" @click="close()" class="grid size-11 shrink-0 place-items-center rounded-full bg-white text-zinc-800 transition hover:bg-bmlk-brand hover:text-white focus-visible:outline-2 focus-visible:outline-bmlk-brand" aria-label="{{ __('Fermer la recherche') }}">
                        <x-lucide-x class="size-5 stroke-[1.5]" />
                    </button>
                </div>

                <div class="mt-5 flex items-end justify-between gap-3 pb-4 sm:mt-7 lg:mt-8 lg:pb-5">
                    <div class="min-w-0" aria-live="polite">
                        <p class="mb-1 text-[10px] font-medium tracking-[0.16em] text-zinc-500 uppercase">{{ __('Résultats de recherche') }}</p>
                        <p class="text-xs text-zinc-600 sm:text-sm">
                            <span x-show="loading">{{ __('Chargement des produits…') }}</span>
                            <span x-show="!loading && !failed && !hasQuery">{{ __('Saisissez au moins 2 caractères.') }}</span>
                            <span x-show="!loading && !failed && hasQuery"><span x-text="results.length" class="font-semibold text-zinc-900"></span> {{ __('résultat(s)') }} <span class="font-medium break-words text-zinc-900">« <span x-text="query.trim()"></span> »</span></span>
                        </p>
                    </div>
                    <a href="{{ route('shop.index') }}" class="group inline-flex shrink-0 items-center gap-2 text-xs font-medium text-zinc-600 transition hover:text-bmlk-brand sm:text-sm">
                        {{ __('Toute la boutique') }}
                        <x-lucide-arrow-right class="size-4 transition-transform group-hover:translate-x-1" />
                    </a>
                </div>
            </div>

            <div x-ref="results" class="min-h-0 overflow-y-auto overscroll-contain px-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-7 sm:pb-6 lg:px-9 lg:pb-7">
                <div x-show="failed" class="rounded-xl bg-white p-5 text-center">
                    <p class="text-sm text-bmlk-ink">{{ __('La recherche est momentanément indisponible.') }}</p>
                    <button type="button" @click="load(true)" :disabled="loading" class="mt-3 rounded-full bg-bmlk-brand px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50">{{ __('Réessayer') }}</button>
                </div>
                <div x-show="!loading && !failed && hasQuery && !results.length" class="rounded-xl bg-white px-4 py-8 text-center">
                    <p class="font-medium">{{ __('Aucun produit trouvé.') }}</p>
                    <p class="mt-1 text-sm text-zinc-500">{{ __('Essayez un autre nom ou une référence.') }}</p>
                </div>
                <div x-show="!failed && results.length" class="grid grid-cols-3 gap-2 sm:gap-3 lg:grid-cols-4">
                    <template x-for="product in results.slice(0, visible)" :key="product.id">
                        <a :href="url(product)" class="group flex min-w-0 flex-col gap-2 rounded-xl bg-white p-2 transition-colors hover:bg-white/75 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bmlk-brand lg:flex-row lg:gap-3 lg:p-3 xl:gap-4">
                            <div class="relative aspect-square shrink-0 overflow-hidden rounded-lg bg-[#F7F4F2] lg:size-20 xl:size-24 2xl:size-28">
                                <template x-if="product.image">
                                    <img :src="product.image" :alt="name(product)" loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-300 group-hover:scale-105">
                                </template>
                                <template x-if="!product.image">
                                    <div class="grid size-full place-items-center text-zinc-300"><x-lucide-image class="size-6" /></div>
                                </template>
                            </div>
                            <div class="flex min-w-0 flex-1 flex-col justify-between gap-2 px-0.5 pb-0.5 lg:py-0.5">
                                <div class="min-w-0">
                                    <p x-show="category(product)" x-text="category(product)" class="mb-1 truncate text-[9px] font-medium tracking-wide text-zinc-400 uppercase lg:text-[10px] lg:tracking-wider"></p>
                                    <p x-text="name(product)" class="line-clamp-2 text-xs font-semibold text-zinc-900 transition-colors group-hover:text-bmlk-brand sm:text-sm"></p>
                                </div>
                                <div class="flex items-center justify-between gap-1">
                                    <p x-text="price(product)" class="text-xs font-medium text-bmlk-brand sm:text-sm"></p>
                                    <span class="hidden size-7 shrink-0 place-items-center rounded-full bg-[#F5F2F2] text-zinc-700 transition-colors group-hover:bg-bmlk-brand group-hover:text-white lg:grid xl:size-8">
                                        <x-lucide-arrow-up-right class="size-3.5" />
                                    </span>
                                </div>
                            </div>
                        </a>
                    </template>
                </div>
                <div x-show="!failed && results.length > visible" class="mt-4 text-center">
                    <button type="button" @click="visible += 12" class="rounded-full bg-white px-5 py-2.5 text-xs font-semibold text-bmlk-brand transition hover:bg-bmlk-brand hover:text-white sm:text-sm">{{ __('Afficher plus de produits') }}</button>
                </div>
            </div>
        </div>
    </dialog>
</div>
