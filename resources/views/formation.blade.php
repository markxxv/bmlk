@php($cfg = config('formation_pages'))
@php($price = $course->price !== null ? (float) $course->price : $page['price'])
@php
    $signup = 'mailto:'.$cfg['contact']['email'].'?subject='.rawurlencode('Inscription — '.$page['name'][0].' '.$page['name'][1].' ('.__($page['eyebrow']).')');
@endphp
@php($programmeUrl = $cfg['documents'][$page['programme_doc']]['url'])

<x-layout
    :title="$metaTitle"
    :meta-description="$metaDescription"
    :canonical="$canonical"
    :og-image="url($cfg['elena_photo'])"
>
    <main>
        {{-- Hero --}}
        <section class="px-3 pb-5 pt-5 sm:px-5 sm:pb-10 lg:px-8">
            <div class="mx-auto grid max-w-[1560px] items-center gap-8 rounded-3xl bg-[#EFDDE0] px-6 py-10 sm:px-10 sm:py-14 lg:grid-cols-12 lg:gap-12 lg:px-14 lg:py-16 xl:px-16">
                <div class="lg:col-span-7">
                    <a href="{{ route('formations') }}" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-bmlk-brand transition hover:text-bmlk-brand-hover">
                        <x-lucide-arrow-left class="h-4 w-4" />
                        {{ __('Formations') }}
                    </a>

                    <p class="mt-6 text-xs font-semibold uppercase tracking-widest text-bmlk-brand" data-reveal data-reveal-y="10" data-reveal-duration="0.7">{{ __($page['hero_eyebrow']) }}</p>

                    <h1 class="mt-4 font-serif text-5xl font-medium leading-[0.95] tracking-tight text-zinc-900 sm:text-6xl lg:text-7xl" data-reveal-title data-reveal-title-duration="1.05" data-reveal-title-stagger="0.08">
                        <span class="inline-block">{{ $page['name'][0] }}</span>
                        <span class="inline-block italic text-bmlk-brand">{{ $page['name'][1] }}</span>
                    </h1>

                    <p class="mt-6 max-w-xl text-base leading-7 text-zinc-700 sm:text-lg sm:leading-8">{{ __($page['intro']) }}</p>

                    <p class="mt-6 font-serif text-3xl font-medium leading-none text-zinc-900">
                        {{ number_format($price, 0, ',', "\u{202F}") }}&nbsp;€ HT
                        <span class="ml-1 font-sans text-xs font-normal text-zinc-600">{{ __('exonéré de TVA') }}</span>
                    </p>

                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ $signup }}" class="inline-flex h-12 items-center justify-center rounded-full bg-accent px-6 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-accent/90">{{ __('S’inscrire') }}</a>
                        <a href="{{ $programmeUrl }}" target="_blank" rel="noopener" class="inline-flex h-12 items-center justify-center rounded-full bg-white px-6 text-xs font-semibold uppercase tracking-widest text-accent transition hover:bg-bmlk-soft">{{ __('Programme PDF') }}</a>
                    </div>
                </div>

                <x-formation-qualiopi class="lg:col-span-5" />
            </div>
        </section>

        {{-- Programme --}}
        <section class="px-3 pb-12 sm:px-5 sm:pb-16 lg:px-8">
            <div class="mx-auto max-w-[1560px] rounded-3xl bg-white px-6 py-12 sm:px-10 sm:py-14 lg:px-14 lg:py-16 xl:px-16">
                <p class="text-xs font-semibold uppercase tracking-widest text-bmlk-brand">{{ __('Programme') }}</p>

                <h2 class="mt-4 font-serif text-4xl font-medium leading-none tracking-tight text-zinc-900 sm:text-5xl lg:text-6xl">
                    {{ __('La formation') }} <span class="italic text-bmlk-brand">{{ __('en détail') }}</span>
                </h2>

                <div class="mt-10 space-y-3 lg:mt-12">
                    @foreach ($page['sections'] as $section)
                        <div class="grid gap-4 rounded-2xl bg-[#FCF8F4] px-5 py-6 sm:px-7 lg:grid-cols-12 lg:gap-8">
                            <div class="flex items-baseline gap-4 lg:col-span-4">
                                <span class="w-8 shrink-0 font-serif text-xl text-bmlk-brand">{{ $section['n'] }}</span>
                                <h3 class="font-serif text-xl font-medium leading-snug text-zinc-900 sm:text-2xl">{{ __($section['title']) }}</h3>
                            </div>

                            <div class="space-y-3 text-sm leading-7 text-zinc-700 lg:col-span-8">
                                @foreach ($section['blocks'] as $block)
                                    @switch($block[0])
                                        @case('p')
                                            <p>{{ __($block[1]) }}</p>
                                            @break

                                        @case('strong')
                                            <p class="pt-2 first:pt-0"><strong class="font-semibold text-zinc-900">{{ __($block[1]) }}</strong>{{ __($block[2]) }}</p>
                                            @break

                                        @case('list')
                                            <ul class="space-y-1.5">
                                                @foreach ($block[1] as $item)
                                                    <li class="flex items-start gap-3">
                                                        <x-lucide-check class="mt-1.5 h-4 w-4 shrink-0 text-bmlk-brand" stroke-width="1.7" />
                                                        <span>
                                                            @if (is_array($item))
                                                                <strong class="font-semibold text-zinc-900">{{ __($item[0]) }}</strong>{{ __($item[1]) }}
                                                            @else
                                                                {{ __($item) }}
                                                            @endif
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            @break

                                        @case('ol')
                                            <ol class="list-decimal space-y-1.5 pl-5 marker:text-bmlk-brand">
                                                @foreach ($block[1] as $item)
                                                    <li>{{ __($item) }}</li>
                                                @endforeach
                                            </ol>
                                            @break

                                        @case('contact')
                                            <p>
                                                <a href="mailto:{{ $cfg['contact']['email'] }}" class="text-bmlk-brand underline underline-offset-2 transition hover:text-bmlk-brand-hover">{{ $cfg['contact']['email'] }}</a>
                                                – <a href="tel:{{ preg_replace('/\s+/', '', $cfg['contact']['phone']) }}" class="transition hover:text-bmlk-brand">{{ $cfg['contact']['phone'] }}</a>
                                            </p>
                                            @break

                                        @case('handicap-pdf')
                                            <p><a href="{{ $cfg['documents']['handicap']['url'] }}" target="_blank" rel="noopener" class="text-bmlk-brand underline underline-offset-2 transition hover:text-bmlk-brand-hover">{{ __('Politique handicap (PDF)') }}</a></p>
                                            @break

                                        @case('indicators')
                                            <div class="grid gap-3 sm:grid-cols-3">
                                                @foreach ($block[1] as $label)
                                                    <div class="rounded-xl bg-white px-4 py-4 text-xs leading-5 text-zinc-600">{{ __($label) }}</div>
                                                @endforeach
                                            </div>
                                            @break

                                        @case('updated')
                                            <p>{{ __('Page mise à jour le') }} {{ ($course->updated_at ?? now())->format('d/m/Y') }}.</p>
                                            @break
                                    @endswitch
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-10 flex flex-wrap justify-center gap-3">
                    <a href="{{ $programmeUrl }}" target="_blank" rel="noopener" class="inline-flex h-12 items-center justify-center rounded-full bg-white px-6 text-xs font-semibold uppercase tracking-widest text-accent ring-1 ring-accent transition hover:bg-bmlk-soft">{{ __('Programme PDF') }}</a>
                    <a href="{{ $signup }}" class="inline-flex h-12 items-center justify-center rounded-full bg-accent px-6 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-accent/90">{{ __('S’inscrire') }}</a>
                </div>
            </div>
        </section>

        <x-formation-documents :keys="$page['documents']" />
    </main>
</x-layout>
