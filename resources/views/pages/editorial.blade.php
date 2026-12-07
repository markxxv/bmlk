<x-layout
    :title="$metaTitle"
    :meta-description="$metaDescription"
    :canonical="$canonical"
    :og-image="$imageUrl"
    :admin-edit-url="auth()->user()?->is_admin ? \App\Filament\Resources\Pages\PageResource::getUrl('edit', ['record' => $page], panel: 'admin') : null"
>
    @push('head')
        <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&display=swap" rel="stylesheet">
    @endpush
    <main class="bg-bmlk-page text-bmlk-ink">
        <article class="mx-auto max-w-[1560px] px-3 pt-5 sm:px-5 lg:px-8" data-page-template="editorial">
            <header data-theme="{{ $heroTheme }}" class="home-hero relative grid min-w-0 items-center gap-8 overflow-hidden rounded-3xl px-6 pb-10 pt-8 text-[color:var(--bmc-accent)] sm:px-10 sm:pb-12 sm:pt-12 lg:gap-16 lg:px-14 lg:py-14 xl:gap-24 xl:px-16 {{ $imageUrl ? 'lg:grid-cols-[minmax(0,1.08fr)_minmax(0,0.92fr)]' : '' }}">
                <div class="min-w-0 break-words lg:py-12">
                    @if (filled($editorial['eyebrow']))
                        <div class="flex items-center gap-3">
                            <span class="h-px w-8 shrink-0 bg-[var(--bmc-accent)] sm:w-10" aria-hidden="true"></span>
                            <p class="text-xs font-semibold uppercase tracking-widest">{{ $editorial['eyebrow'] }}</p>
                        </div>
                    @endif
                    <h1 class="mt-4 font-serif text-4xl font-medium leading-[1.08] tracking-tight sm:text-5xl">{{ $editorial['title'] }}</h1>
                    @if (filled($editorial['lead']) || filled($editorial['intro']))
                        <div class="mt-8 max-w-[38rem] space-y-5 text-[17px] leading-[1.8] sm:mt-10 sm:text-lg">
                            @if (filled($editorial['lead']))
                                <p class="font-serif text-3xl font-medium leading-[1.15] tracking-tight sm:text-4xl">{{ $editorial['lead'] }}</p>
                            @endif
                            @foreach (preg_split('/\R\s*\R/u', trim((string) $editorial['intro']), -1, PREG_SPLIT_NO_EMPTY) as $paragraph)
                                <p class="whitespace-pre-line">{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($imageUrl)
                    <figure class="mx-auto w-full max-w-[32rem] min-w-0 lg:max-w-none">
                        <img src="{{ $imageUrl }}" alt="{{ $editorial['caption'] ?: $editorial['title'] }}"
                            class="block h-auto w-full rounded-2xl bg-bmlk-soft"
                            fetchpriority="high" decoding="async">
                        @if (filled($editorial['caption']))
                            <figcaption class="mt-3 break-words text-xs tracking-wide">{{ $editorial['caption'] }}</figcaption>
                        @endif
                    </figure>
                @endif
                <div class="bmlk-packaging-stripe pointer-events-none absolute inset-x-0 bottom-0" aria-hidden="true"></div>
            </header>

            @if (filled($editorial['body']))
                <div class="mx-auto max-w-[43rem] space-y-6 break-words px-3 py-14 text-[17px] leading-[1.85] text-bmlk-ink/85 sm:space-y-7 sm:px-0 sm:py-20 sm:text-lg lg:py-24 [&_blockquote]:py-3 [&_blockquote]:font-serif [&_blockquote]:text-2xl [&_blockquote]:font-medium [&_blockquote]:leading-[1.45] [&_blockquote]:tracking-tight [&_blockquote]:text-accent sm:[&_blockquote]:py-5 sm:[&_blockquote]:text-3xl [&_h2]:font-serif [&_h2]:text-2xl [&_h2]:font-medium [&_h2]:leading-snug [&_h2]:text-accent sm:[&_h2]:text-3xl [&_img]:max-w-full [&_table]:block [&_table]:max-w-full [&_table]:overflow-x-auto [&_a]:underline">
                    {!! str($editorial['body'])->sanitizeHtml() !!}
                </div>
            @endif

            @if (filled($editorial['quote']))
                <footer class="pb-12 sm:pb-16 lg:pb-20">
                    <div class="rounded-3xl bg-bmlk-soft px-6 py-12 text-center sm:px-12 sm:py-16 lg:py-20">
                        <blockquote class="mx-auto max-w-[48rem] break-words font-serif text-2xl font-medium leading-[1.35] tracking-tight text-accent sm:text-3xl lg:text-4xl">{{ $editorial['quote'] }}</blockquote>
                        @if (filled($editorial['signature']))
                            <p class="mt-7 font-script text-4xl leading-none text-accent sm:text-5xl">{{ $editorial['signature'] }}</p>
                        @endif
                    </div>
                </footer>
            @endif
        </article>
    </main>
</x-layout>
