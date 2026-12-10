@props(['course', 'mailto', 'class' => ''])

@php
    $cls = 'inline-flex h-12 items-center justify-center rounded-full bg-accent px-6 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-accent/90';
    $owned = auth()->check() && auth()->user()->coursePurchases()->where('status', 'paid')->where('course_id', $course->id)->exists();
@endphp

@if ($owned)
    <a href="{{ route('account.courses') }}" class="{{ $cls }}">{{ __('Accéder à ma formation') }}</a>
@elseif ($course->isPurchasable())
    <form method="POST" action="{{ route('courses.buy', ['slug' => $course->slug]) }}" class="inline-flex">
        @csrf
        <button type="submit" class="{{ $cls }}">{{ __('S’inscrire') }}</button>
    </form>
@else
    <a href="{{ $mailto }}" class="{{ $cls }}">{{ __('S’inscrire') }}</a>
@endif
