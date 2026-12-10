@props(['keys'])

@php($docs = config('formation_pages.documents'))

<section class="px-3 pb-16 sm:px-5 sm:pb-20 lg:px-8 lg:pb-24">
    <div class="mx-auto max-w-[1560px] rounded-3xl bg-white px-6 py-12 sm:px-10 sm:py-14 lg:px-14 lg:py-16 xl:px-16">
        <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-brand">{{ __('Accessibles à tous, sans inscription') }}</p>

        <h2 class="mt-4 font-serif text-4xl font-medium leading-none tracking-tight text-zinc-900 sm:text-5xl">
            {{ __('Documents à') }} <span class="italic text-bmlk-brand">{{ __('télécharger') }}</span>
        </h2>

        <div class="mt-10 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
            @foreach ($keys as $key)
                <a href="{{ $docs[$key]['url'] }}" target="_blank" rel="noopener" class="group flex items-start justify-between gap-4 rounded-2xl bg-[#FCF8F4] px-5 py-5 transition hover:bg-[#F6ECEE] sm:px-6">
                    <span>
                        <span class="block font-serif text-lg font-medium leading-snug text-zinc-900 sm:text-xl">{{ __($docs[$key]['title']) }}</span>
                        <span class="mt-2 block text-[11px] font-semibold uppercase tracking-widest text-zinc-500">{{ $docs[$key]['meta'] }}</span>
                    </span>
                    <x-lucide-download class="mt-1 h-4 w-4 shrink-0 text-bmlk-brand" stroke-width="1.6" />
                </a>
            @endforeach
        </div>
    </div>
</section>
