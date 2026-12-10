@php
    $loc = in_array($booking->locale, config('app.supported_locales', ['fr']), true) ? $booking->locale : 'fr';
    $event = $booking->event;
    $name = $event->getTranslation('name', $loc, false) ?: $event->getTranslation('name', 'fr', false);
    $fmt = fn (int $c) => number_format($c / 100, 2, ',', ' ').' €';
@endphp

<x-layout :title="$metaTitle" meta-description="" :canonical="null">
    <main class="px-3 pb-20 pt-10 sm:px-5 lg:px-8">
        <section class="mx-auto max-w-[1560px] rounded-3xl bg-[#F3ECE3] px-6 py-12 sm:px-10 lg:px-14">
            <p class="text-xs font-semibold uppercase tracking-widest text-zinc-500">{{ __('Étape 3 · Après le paiement') }}</p>
            <h1 class="mt-4 font-serif text-4xl font-medium text-zinc-900 sm:text-5xl">{{ __('Votre place est') }} <span class="italic text-bmlk-brand">{{ __('réservée') }}</span></h1>

            <p class="mt-5 max-w-2xl text-sm leading-7 text-zinc-700">
                {{ $name }} · {{ $booking->kind === 'deposit' ? __('Acompte') : __('Paiement intégral') }} {{ $fmt($booking->amount_cents) }}.
                @if ($booking->kind === 'deposit') {{ __('Solde de :amount à régler avant la formation.', ['amount' => $fmt($booking->balanceCents())]) }} @endif
                {{ __('Un e-mail de confirmation vient de vous être envoyé.') }}
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                @if (filled($event->telegram_url))
                    <a href="{{ $event->telegram_url }}" target="_blank" rel="noopener" class="inline-flex h-12 items-center rounded-full bg-zinc-900 px-6 text-xs font-semibold uppercase tracking-widest text-white">{{ __('Rejoindre le groupe Telegram') }}</a>
                @else
                    <p class="text-sm text-zinc-600">{{ __('Le lien du groupe Telegram vous sera envoyé par e-mail avant la formation.') }}</p>
                @endif
                <a href="{{ route('events') }}" class="inline-flex h-12 items-center rounded-full bg-white px-6 text-xs font-semibold uppercase tracking-widest text-accent ring-1 ring-accent">{{ __('Retour au calendrier') }}</a>
            </div>
        </section>
    </main>
</x-layout>
