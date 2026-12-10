@props(['compact' => false])

@php($q = config('formation_pages'))

<div {{ $attributes->class(['flex flex-col justify-between rounded-3xl bg-white p-6 sm:p-8']) }}>
    <img src="{{ $q['qualiopi']['logo'] }}" alt="{{ __('Qualiopi, processus certifié, République française') }}" width="420" height="168" loading="lazy" class="mx-auto h-auto w-full max-w-[240px]">

    <div class="mt-6">
        <p class="text-xs leading-5 text-zinc-600">{{ __($q['qualiopi']['caption']) }}</p>

        <a href="{{ $q['documents']['qualiopi']['url'] }}" target="_blank" rel="noopener" class="group mt-4 inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-widest text-bmlk-brand transition hover:text-bmlk-brand-hover">
            {{ __('Certificat Qualiopi (PDF)') }}
            <x-lucide-arrow-right class="h-4 w-4 transition-transform group-hover:translate-x-1" />
        </a>
    </div>
</div>
