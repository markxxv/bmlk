@php($cfg = config('formation_pages'))

<x-layout
    :title="$metaTitle"
    :meta-description="$metaDescription"
    :canonical="$canonical"
    :og-image="url($cfg['elena_photo'])"
>
    <main>
        @if (session('error'))
            <div class="mx-auto mt-5 max-w-[1560px] px-3 sm:px-5 lg:px-8"><p class="rounded-2xl bg-white px-5 py-4 text-sm text-red-600">{{ session('error') }}</p></div>
        @endif
        @if (session('success'))
            <div class="mx-auto mt-5 max-w-[1560px] px-3 sm:px-5 lg:px-8"><p class="rounded-2xl bg-bmlk-soft px-5 py-4 text-sm text-bmlk-ink">{{ session('success') }}</p></div>
        @endif

        {{-- Hero --}}
        <section class="px-3 pb-5 pt-5 sm:px-5 sm:pb-10 lg:px-8">
            <div class="mx-auto grid max-w-[1560px] gap-10 lg:grid-cols-12 lg:items-center lg:gap-16">
                <div class="px-4 pt-6 sm:px-6 lg:col-span-7 lg:px-10 lg:py-10">
                    <div class="flex items-center gap-3">
                        <span class="h-px w-8 shrink-0 bg-accent sm:w-10" data-line-reveal data-line-reveal-duration="0.8"></span>
                        <p class="text-xs font-semibold uppercase tracking-widest text-accent" data-reveal data-reveal-y="10" data-reveal-duration="0.7" data-reveal-delay="0.08">
                            {{ __('Centre de formation BLACK MILK') }}
                        </p>
                    </div>

                    <h1 class="mt-7 max-w-3xl font-serif text-5xl font-medium leading-[0.95] tracking-tight text-[#3A2E30] sm:text-6xl lg:text-7xl xl:text-8xl" data-reveal-title data-reveal-title-duration="1.05" data-reveal-title-stagger="0.08">
                        <span class="inline-block">Smirnova</span>
                        <span class="inline-block italic text-bmlk-brand">School</span>
                    </h1>

                    <p class="mt-6 max-w-xl text-base leading-7 text-zinc-700 sm:text-lg sm:leading-8" data-reveal data-reveal-y="18" data-reveal-duration="0.85" data-reveal-delay="0.18">
                        {{ __('Le centre de formation BLACK MILK forme les professionnelles de l’ongle à la manucure à la cire, en présentiel et en ligne.') }}
                    </p>

                    <p class="mt-4 max-w-xl text-sm leading-7 text-zinc-600 sm:text-base" data-reveal data-reveal-y="18" data-reveal-duration="0.85" data-reveal-delay="0.26">
                        <strong class="font-semibold text-zinc-900">{{ __('Votre formatrice, Elena SMIRNOVA.') }}</strong>
                        {{ __('Fondatrice de BLACK MILK, instructrice internationale et auteure de la technique de manucure à la cire. Elle conçoit et anime toutes les formations du centre.') }}
                    </p>
                </div>

                <div class="relative overflow-hidden rounded-3xl lg:col-span-5" data-parallax data-parallax-distance="10" data-parallax-scale="1.08">
                    <img
                        src="{{ $cfg['elena_photo'] }}"
                        alt="{{ __('Elena Smirnova, fondatrice de BLACK MILK') }}"
                        width="1000"
                        height="1250"
                        fetchpriority="high"
                        class="aspect-[4/5] w-full object-cover object-[50%_20%]"
                        data-parallax-image
                    >
                    <div class="bmlk-packaging-stripe pointer-events-none absolute inset-x-0 bottom-0 z-20" aria-hidden="true"></div>
                </div>
            </div>
        </section>

        {{-- Qualiopi --}}
        <section class="px-3 py-8 sm:px-5 sm:py-10 lg:px-8">
            <div class="mx-auto grid max-w-[1560px] items-center gap-8 rounded-3xl bg-[#EFDDE0] px-6 py-10 sm:px-10 sm:py-12 lg:grid-cols-12 lg:gap-12 lg:px-14 lg:py-14 xl:px-16">
                <x-formation-qualiopi class="lg:col-span-4" />

                <div class="lg:col-span-8">
                    <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-brand">{{ __('Qualité') }}</p>

                    <h2 class="mt-4 font-serif text-4xl font-medium leading-none tracking-tight text-zinc-900 sm:text-5xl lg:text-6xl">
                        <span class="inline-block">{{ __('Organisme certifié') }}</span>
                        <span class="inline-block italic text-white">Qualiopi</span>
                    </h2>

                    <p class="mt-6 max-w-2xl text-sm leading-7 text-zinc-700 sm:text-base">{{ __($cfg['qualiopi']['certificate']) }}</p>
                </div>
            </div>
        </section>

        {{-- Catalogue --}}
        <section id="catalogue" class="scroll-mt-8 px-3 py-12 sm:px-5 sm:py-16 lg:px-8 lg:py-20">
            <div class="mx-auto max-w-[1560px]">
                <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-brand" data-reveal data-reveal-y="10" data-reveal-duration="0.7">
                    {{ __('Catalogue · une page par formation') }}
                </p>

                <h2 class="mt-4 font-serif text-4xl font-medium leading-none tracking-tight text-zinc-900 sm:text-5xl lg:text-6xl" data-reveal-title data-reveal-title-duration="1" data-reveal-title-stagger="0.08">
                    <span class="inline-block">{{ __('Nos') }}</span>
                    <span class="inline-block italic text-bmlk-brand">{{ __('formations') }}</span>
                </h2>

                <div class="mt-10 grid gap-4 sm:grid-cols-2 sm:gap-5 lg:mt-12 lg:gap-8" data-blur-reveal data-blur-stagger="0.1" data-blur-duration="0.8" data-blur-y="20" data-blur-pixels="9">
                    @foreach ($courses as $course)
                        @php($page = $pages[$course->slug])
                        @php($price = $course->price !== null ? (float) $course->price : $page['price'])
                        <a id="{{ $course->mode }}-{{ $course->slug }}" href="{{ route('formations.show', ['slug' => $course->slug]) }}" class="group flex flex-col justify-between rounded-3xl bg-[#EFDDE0] p-7 transition hover:bg-[#EBD3D8] sm:p-9" data-blur-reveal-item>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-brand">{{ __($page['eyebrow']) }}</p>

                                <h3 class="mt-4 font-serif text-3xl font-medium leading-tight text-zinc-900 sm:text-4xl">
                                    {{ $page['name'][0] }} <span class="italic text-bmlk-brand">{{ $page['name'][1] }}</span>
                                </h3>

                                <p class="mt-4 text-sm leading-6 text-zinc-700">
                                    {{ __($page['card_lines'][0]) }}<br>{{ __($page['card_lines'][1]) }}
                                </p>
                            </div>

                            <div class="mt-10">
                                <p class="font-serif text-3xl font-medium leading-none text-zinc-900">{{ number_format($price, 0, ',', "\u{202F}") }}&nbsp;€ HT</p>

                                <span class="mt-5 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-bmlk-brand">
                                    {{ __('Voir la formation') }}
                                    <x-lucide-arrow-right class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <x-formation-documents :keys="$cfg['catalogue_documents']" />
    </main>
</x-layout>
