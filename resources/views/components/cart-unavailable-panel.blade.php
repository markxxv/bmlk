{{--
    Lists the cart lines that can no longer be bought and lets the customer
    confirm their removal. Nothing is removed until they press the button.
--}}
<div
    x-show="$store.cart.unavailableItems.length"
    x-cloak
    role="alert"
    {{ $attributes->class(['rounded-2xl border border-[#E8C9CF] bg-[#F3E4E7] px-4 py-4 text-sm text-zinc-800']) }}
>
    <div class="flex items-start gap-3">
        <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0 text-bmlk-brand" aria-hidden="true" />

        <div class="min-w-0 flex-1">
            <p class="font-medium text-zinc-900">{{ __('Ces articles ne sont plus disponibles') }}</p>
            <p class="mt-1 leading-6 text-zinc-600">{{ __('Vos autres articles sont conservés. Retirez ceux-ci pour continuer votre commande.') }}</p>

            <ul class="mt-3 divide-y divide-[#E8C9CF]/70 rounded-xl bg-white/70">
                <template x-for="entry in $store.cart.unavailableItems" :key="entry.id">
                    <li class="flex items-center gap-3 px-3 py-2.5">
                        <img x-show="entry.image" :src="entry.image" alt="" class="h-10 w-10 shrink-0 rounded-lg bg-zinc-50 object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-zinc-900" x-text="entry.name"></p>
                            <p x-show="entry.options" class="truncate text-[11px] text-zinc-400" x-text="entry.options"></p>
                            <p class="text-xs text-bmlk-brand">
                                <span x-show="entry.reason === 'option_gone'">{{ __('Cette option n’est plus disponible.') }}</span>
                                <span x-show="entry.reason === 'box_changed'">{{ __('La composition de ce coffret a changé.') }}</span>
                                <span x-show="entry.reason !== 'option_gone' && entry.reason !== 'box_changed'">{{ __('Produit épuisé ou retiré de la vente.') }}</span>
                            </p>
                        </div>
                        <a
                            x-show="entry.url && entry.reason !== 'product_off'"
                            :href="entry.url"
                            class="shrink-0 text-xs font-medium text-bmlk-brand underline underline-offset-4"
                        >{{ __('Choisir une autre option') }}</a>
                    </li>
                </template>
            </ul>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="$store.cart.confirmRemoveUnavailable()"
                    :disabled="$store.cart.checkingAvailability"
                    class="inline-flex items-center rounded-full bg-bmlk-brand px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-bmlk-brand-hover disabled:cursor-wait disabled:opacity-60"
                >{{ __('Retirer et continuer') }}</button>

                <a
                    href="{{ route('shop.index') }}"
                    class="inline-flex items-center rounded-full border border-bmlk-brand px-4 py-2 text-xs font-semibold uppercase tracking-wider text-bmlk-brand transition hover:bg-white"
                >{{ __('Retour à la boutique') }}</a>
            </div>
        </div>
    </div>
</div>
