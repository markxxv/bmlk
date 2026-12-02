@props(['founder'])

<section id="founder" class="px-3 pb-16 sm:px-5 sm:pb-20 lg:px-8 lg:pb-24">
    <div class="mx-auto max-w-[1560px] overflow-hidden rounded-3xl bg-[#DDA1AA]">
        <div class="grid lg:grid-cols-2">
            <div class="overflow-hidden" data-parallax data-parallax-distance="10" data-parallax-scale="1.12">
                <img src="{{ $founder['image']['url'] }}" srcset="{{ $founder['image']['srcset'] ?? $founder['image']['url'] }}" sizes="(min-width: 1560px) 780px, (min-width: 1024px) 50vw, 100vw" alt="{{ __('Elena Smirnova, fondatrice de BLACK MILK') }}" class="block h-auto w-full" loading="lazy" decoding="async" data-parallax-image>
            </div>

            <div class="flex min-w-0 items-center p-8 sm:p-10 lg:p-14 xl:p-16">
                <div class="min-w-0 max-w-xl">
                    <p class="break-words text-xs font-semibold uppercase tracking-widest text-zinc-700" data-reveal data-reveal-y="10" data-reveal-duration="0.7">{{ $founder['eyebrow'] }}</p>
                    <h2 class="mt-5 break-words font-serif text-4xl font-medium leading-none tracking-tight text-zinc-900 sm:text-5xl lg:text-6xl" data-reveal-title data-reveal-title-duration="1" data-reveal-title-stagger="0.08">
                        @if ($founder['title'] === $founder['default_title'])
                            <span class="inline-block">{{ __('L’art') }}</span>
                            <span class="inline-block italic text-white">{{ __('du') }}</span>
                            <span class="inline-block">{{ __('savoir-faire') }}</span>
                        @else
                            {{ $founder['title'] }}
                        @endif
                    </h2>
                    <div class="mt-7 space-y-5 break-words text-base leading-7 text-zinc-700 sm:text-lg" data-reveal data-reveal-y="12" data-reveal-duration="0.75">
                        {!! $founder['body_html'] !!}
                    </div>
                    @if ($founder['history_url'])
                        <a href="{{ $founder['history_url'] }}" class="mt-8 inline-flex h-12 max-w-full items-center justify-center rounded-full border border-zinc-900 px-6 text-center text-xs font-semibold uppercase tracking-widest text-zinc-900 transition hover:bg-zinc-900 hover:text-white" data-reveal data-reveal-y="12" data-reveal-duration="0.75" data-reveal-delay="0.18">{{ __('Découvrir son histoire') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
