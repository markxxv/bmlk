@php
    $loc = in_array(app()->getLocale(), config('app.supported_locales', ['fr']), true) ? app()->getLocale() : 'fr';
    $name = $event->getTranslation('name', $loc, false) ?: $event->getTranslation('name', 'fr', false);
    $where = collect([$event->city, $event->country])->filter()->join(', ');
    $when = $event->starts_at
        ? $event->starts_at->copy()->locale($loc)->translatedFormat('d M Y').($event->ends_at && ! $event->ends_at->isSameDay($event->starts_at) ? ' – '.$event->ends_at->copy()->locale($loc)->translatedFormat('d M Y') : '')
        : null;
    $fmt = fn (int $c) => number_format($c / 100, 0, ',', "\u{202F}").' €';
    $total = $event->priceCents();
    $deposit = $event->depositCents();
@endphp

<x-layout :title="$metaTitle" :meta-description="$metaDescription" :canonical="$canonical">
    <main class="px-3 pb-20 pt-6 sm:px-5 lg:px-8">
        <div class="mx-auto max-w-[1560px]">
            <a href="{{ route('events') }}" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-bmlk-brand">
                <x-lucide-arrow-left class="h-4 w-4" /> {{ __('Retour au calendrier') }}
            </a>

            @if (session('error'))
                <p class="mt-5 rounded-2xl bg-white px-5 py-4 text-sm text-red-600">{{ session('error') }}</p>
            @endif

            <div class="mt-6 grid gap-5 lg:grid-cols-2 lg:gap-8">
                <section class="rounded-3xl bg-white p-6 sm:p-10">
                    <p class="text-xs font-semibold uppercase tracking-widest text-zinc-500">{{ __('Étape 1 · La formation') }}</p>
                    <h1 class="mt-5 font-serif text-4xl font-medium leading-tight text-zinc-900 sm:text-5xl">{{ $name }}</h1>
                    <p class="mt-4 text-sm leading-6 text-zinc-600">
                        {{ collect([$when, $where, $event->language])->filter()->join(' · ') }}
                        @if (($left = $event->seatsLeft()) !== null) · {{ trans_choice('Il reste :count place|Il reste :count places', $left) }} @endif
                    </p>

                    @if ($d = ($event->getTranslation('description', $loc, false) ?: $event->getTranslation('description', 'fr', false)))
                        <p class="mt-6 border-t border-zinc-100 pt-6 text-sm leading-7 text-zinc-600">{{ $d }}</p>
                    @endif
                </section>

                <section class="rounded-3xl bg-[#EFDDE0] p-6 sm:p-10" x-data="{ kind: @js($kind) }">
                    <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-brand">{{ __('Étape 2 · Votre réservation') }}</p>

                    <form method="POST" action="{{ route('calendrier.pay', ['event' => $event->id]) }}" class="mt-6 space-y-3">
                        @csrf
                        <input type="hidden" name="kind" :value="kind">

                        @if ($event->deposit_enabled)
                            <button type="button" @click="kind = 'deposit'" :class="kind === 'deposit' ? 'ring-2 ring-accent' : ''" class="flex w-full items-start justify-between rounded-2xl bg-white px-5 py-4 text-left">
                                <span><span class="block text-sm font-semibold text-zinc-900">{{ __('Acompte 30 %') }}</span><span class="block text-xs text-zinc-500">{{ __('Solde de :amount à régler avant la formation', ['amount' => $fmt($total - $deposit)]) }}</span></span>
                                <span class="text-sm font-semibold">{{ $fmt($deposit) }}</span>
                            </button>
                        @endif

                        <button type="button" @click="kind = 'full'" :class="kind === 'full' ? 'ring-2 ring-accent' : ''" class="flex w-full items-start justify-between rounded-2xl bg-white px-5 py-4 text-left">
                            <span><span class="block text-sm font-semibold text-zinc-900">{{ __('Paiement intégral') }}</span><span class="block text-xs text-zinc-500">{{ __('Rien d’autre à régler') }}</span></span>
                            <span class="text-sm font-semibold">{{ $fmt($total) }}</span>
                        </button>

                        <div class="space-y-4 pt-4">
                            @foreach ([['name', __('Nom et prénom'), 'text', true], ['email', __('E-mail'), 'email', true], ['phone', __('Téléphone'), 'tel', false]] as [$field, $label, $type, $req])
                                <label class="block text-xs font-semibold text-zinc-900">{{ $label }}
                                    <input type="{{ $type }}" name="{{ $field }}" value="{{ old($field) }}" @required($req) class="mt-1.5 block h-12 w-full rounded-xl border-0 bg-white px-4 text-sm font-normal text-zinc-900 focus:ring-2 focus:ring-accent">
                                    @error($field)<span class="mt-1 block text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                                </label>
                            @endforeach
                        </div>

                        <button type="submit" class="mt-4 inline-flex h-12 w-full items-center justify-center rounded-full bg-accent px-6 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-accent/90">
                            <span x-text="kind === 'deposit' ? @js(__('Payer :amount par carte', ['amount' => $fmt($deposit)])) : @js(__('Payer :amount par carte', ['amount' => $fmt($total)]))"></span>
                        </button>

                        <p class="pt-2 text-xs leading-5 text-bmlk-ink">{{ __('Paiement sécurisé par Stripe.') }}</p>
                    </form>
                </section>
            </div>
        </div>
    </main>
</x-layout>
