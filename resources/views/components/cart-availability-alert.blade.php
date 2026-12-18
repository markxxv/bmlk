@props(['context' => 'drawer'])

{{--
    Shown when the cart pre-check could not be completed. Instead of only blocking
    the purchase it lists what the customer can do next, depending on why it failed.
--}}
<div
    x-show="$store.cart.availabilityError && !$store.cart.availabilityUnverified"
    x-cloak
    role="alert"
    {{ $attributes->class(['rounded-2xl border border-[#E8C9CF] bg-[#F3E4E7] px-4 py-4 text-sm text-zinc-800']) }}
>
    <div class="flex items-start gap-3">
        <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0 text-bmlk-brand" aria-hidden="true" />

        <div class="min-w-0 flex-1">
            <p class="font-medium text-zinc-900">
                <span x-show="$store.cart.availabilityError === 'network'">{{ __('Vérification du panier impossible') }}</span>
                <span x-show="$store.cart.availabilityError === 'session'">{{ __('Votre session a expiré') }}</span>
                <span x-show="$store.cart.availabilityError === 'invalid'">{{ __('Votre panier doit être mis à jour') }}</span>
            </p>

            <p class="mt-1 leading-6 text-zinc-600">
                <span x-show="$store.cart.availabilityError === 'network'">{{ __('Il s’agit probablement d’un problème de connexion temporaire. Vos articles sont conservés.') }}</span>
                <span x-show="$store.cart.availabilityError === 'session'">{{ __('Actualisez la page pour continuer. Vos articles sont conservés.') }}</span>
                <span x-show="$store.cart.availabilityError === 'invalid'">{{ __('Un article n’est plus proposé sous cette forme. Videz le panier pour le recomposer, ou écrivez-nous et nous vous aidons à commander.') }}</span>
            </p>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                {{-- Retry: the right first move for a connection problem. --}}
                <button
                    type="button"
                    x-show="$store.cart.availabilityError !== 'session'"
                    @click="$store.cart.refreshAvailability()"
                    :disabled="$store.cart.checkingAvailability"
                    class="inline-flex items-center gap-2 rounded-full bg-bmlk-brand px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-bmlk-brand-hover disabled:cursor-wait disabled:opacity-60"
                >
                    <x-lucide-refresh-ccw class="h-3.5 w-3.5" x-bind:class="$store.cart.checkingAvailability ? 'animate-spin' : ''" aria-hidden="true" />
                    <span x-show="!$store.cart.checkingAvailability">{{ __('Réessayer') }}</span>
                    <span x-show="$store.cart.checkingAvailability">{{ __('Vérification…') }}</span>
                </button>

                <button
                    type="button"
                    x-show="$store.cart.availabilityError === 'session'"
                    @click="window.location.reload()"
                    class="inline-flex items-center gap-2 rounded-full bg-bmlk-brand px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-bmlk-brand-hover"
                >
                    <x-lucide-refresh-ccw class="h-3.5 w-3.5" aria-hidden="true" />
                    {{ __('Actualiser la page') }}
                </button>

                {{-- Continue anyway: only for transient failures; the server re-checks every line, option and price when the order is created. --}}
                <button
                    type="button"
                    x-show="$store.cart.availabilityError === 'network'"
                    @if ($context === 'drawer')
                        @click="if ($store.cart.proceedUnverified()) { $store.cart.close(); window.location.href = @js(route('checkout')); }"
                    @else
                        @click="$store.cart.proceedUnverified()"
                    @endif
                    class="inline-flex items-center rounded-full border border-bmlk-brand px-4 py-2 text-xs font-semibold uppercase tracking-wider text-bmlk-brand transition hover:bg-white"
                >
                    {{ $context === 'drawer' ? __('Continuer vers le paiement') : __('Continuer quand même') }}
                </button>

                <button
                    type="button"
                    x-show="$store.cart.availabilityError === 'invalid'"
                    @click="if (confirm(@js(__('Vider le panier ?')))) $store.cart.clearCart()"
                    class="inline-flex items-center rounded-full border border-bmlk-brand px-4 py-2 text-xs font-semibold uppercase tracking-wider text-bmlk-brand transition hover:bg-white"
                >
                    {{ __('Vider le panier') }}
                </button>
            </div>

            <p class="mt-3 text-xs text-zinc-500">
                <span x-show="$store.cart.availabilityError === 'network'">{{ __('Si vous continuez, la disponibilité et les prix seront revérifiés avant le paiement.') }}</span>
                {{ __('Un souci persistant ?') }}
                <a
                    href="mailto:office.blackmilk@gmail.com?subject={{ rawurlencode(__('Problème de panier')) }}"
                    class="font-medium text-bmlk-brand underline underline-offset-4"
                >{{ __('Écrivez-nous') }}</a>
            </p>
        </div>
    </div>
</div>
