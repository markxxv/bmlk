<div x-data="siteSearch(@js(['endpoint' => route('api.search.catalogue', [], false), 'locale' => app()->getLocale(), 'fromPrice' => __('Dès :price €')]))" @open-site-search.window="open()">
    <dialog x-ref="dialog" @cancel.prevent="close()" @close="onClose()" @click.self="close()" aria-labelledby="site-search-title" class="fixed inset-0 m-0 h-dvh max-h-dvh w-full max-w-none overflow-hidden bg-white p-0 text-zinc-900 backdrop:bg-zinc-950/45 backdrop:backdrop-blur-sm sm:inset-x-0 sm:top-16 sm:bottom-auto sm:mx-auto sm:h-auto sm:max-h-[calc(100dvh-8rem)] sm:w-[calc(100%-3rem)] sm:max-w-5xl sm:rounded-3xl sm:shadow-2xl">
        <div class="flex h-full max-h-[inherit] min-h-0 flex-col">
            <div class="shrink-0 px-4 pt-5 pb-3 sm:px-7 sm:pt-7">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 id="site-search-title" class="font-serif text-2xl font-medium text-bmlk-ink sm:text-3xl">{{ __('Rechercher') }}</h2>
                    <button type="button" @click="close()" class="grid size-10 shrink-0 place-items-center rounded-full bg-bmlk-soft text-bmlk-brand transition hover:bg-bmlk-brand hover:text-white focus-visible:outline-2 focus-visible:outline-bmlk-brand" aria-label="{{ __('Fermer la recherche') }}">
                        <x-lucide-x class="size-5" />
                    </button>
                </div>
                <div class="relative flex items-center rounded-2xl bg-zinc-100 focus-within:ring-2 focus-within:ring-bmlk-brand/30">
                    <x-lucide-search class="pointer-events-none absolute left-4 size-5 text-bmlk-brand" />
                    <input x-ref="input" x-model="query" @input.debounce.180ms="search()" type="search" inputmode="search" autocomplete="off" maxlength="80" spellcheck="false" aria-label="{{ __('Rechercher un produit') }}" placeholder="{{ __('Nom, couleur, référence…') }}" class="min-h-14 w-full min-w-0 appearance-none rounded-2xl bg-transparent pr-12 pl-12 text-base text-zinc-900 outline-none placeholder:text-zinc-500 [&::-webkit-search-cancel-button]:hidden">
                    <button x-show="query.length" type="button" @click="clear()" class="absolute right-2 grid size-10 place-items-center rounded-full text-zinc-500 hover:bg-white hover:text-zinc-900" aria-label="{{ __('Effacer la recherche') }}">
                        <x-lucide-x class="size-4" />
                    </button>
                </div>
                <div aria-live="polite" class="min-h-9 pt-3 text-xs font-medium text-zinc-500">
                    <span x-show="loading">{{ __('Chargement des produits…') }}</span>
                    <span x-show="!loading && !failed && !hasQuery">{{ __('Saisissez au moins 2 caractères.') }}</span>
                    <span x-show="!loading && !failed && hasQuery"><span x-text="results.length"></span> {{ __('résultat(s)') }}</span>
                </div>
            </div>

            <div x-ref="results" class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 pb-8 sm:px-7 sm:pb-7">
                <div x-show="failed" class="rounded-2xl bg-bmlk-soft p-5 text-center">
                    <p class="text-sm text-bmlk-ink">{{ __('La recherche est momentanément indisponible.') }}</p>
                    <button type="button" @click="load(true)" :disabled="loading" class="mt-3 rounded-full bg-bmlk-brand px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50">{{ __('Réessayer') }}</button>
                </div>
                <div x-show="!loading && !failed && hasQuery && !results.length" class="rounded-2xl bg-zinc-50 px-4 py-10 text-center">
                    <x-lucide-search class="mx-auto mb-3 size-7 text-bmlk-brand" />
                    <p class="font-medium">{{ __('Aucun produit trouvé.') }}</p>
                    <p class="mt-1 text-sm text-zinc-500">{{ __('Essayez un autre nom ou une référence.') }}</p>
                </div>
                <div x-show="!failed && results.length" class="grid grid-cols-3 gap-x-2 gap-y-5 sm:grid-cols-4 sm:gap-4 lg:grid-cols-6">
                    <template x-for="product in results.slice(0, visible)" :key="product.id">
                        <a :href="url(product)" class="group min-w-0 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bmlk-brand">
                            <div class="relative aspect-square overflow-hidden rounded-xl bg-[#F7F4F2]">
                                <template x-if="product.image">
                                    <img :src="product.image" :alt="name(product)" loading="lazy" decoding="async" class="size-full object-contain transition duration-300 group-hover:scale-105">
                                </template>
                                <template x-if="!product.image">
                                    <div class="grid size-full place-items-center text-zinc-300"><x-lucide-image class="size-6" /></div>
                                </template>
                            </div>
                            <p x-text="name(product)" class="mt-2 line-clamp-2 text-[12px] font-medium text-zinc-800 group-hover:text-bmlk-brand sm:text-sm"></p>
                            <p x-text="price(product)" class="mt-1 text-xs font-semibold text-bmlk-brand sm:text-sm"></p>
                        </a>
                    </template>
                </div>
                <div x-show="!failed && results.length > visible" class="mt-6 text-center">
                    <button type="button" @click="visible += 18" class="rounded-full bg-bmlk-brand px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#945763]">{{ __('Afficher plus de produits') }}</button>
                </div>
            </div>
        </div>
    </dialog>
</div>
