<x-layout :title="__('Nouveau mot de passe | BLACK MILK')" robots="noindex, nofollow">
<main class="mx-auto max-w-6xl px-4 py-10 sm:py-16">
    <section class="mx-auto max-w-md rounded-3xl bg-white p-7 sm:p-10">
        <h1 class="font-serif text-3xl">{{ __('Nouveau mot de passe') }}</h1>
        <div class="mt-7">
            @include('account.partials.password', ['resetting' => true])
        </div>
    </section>
</main>
</x-layout>
