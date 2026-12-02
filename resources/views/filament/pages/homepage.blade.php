<x-filament-panels::page>
    @viteReactRefresh
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&amp;family=Playfair+Display:ital,wght@0,500;0,600;1,500&amp;display=swap">
    <form wire:submit="save" novalidate class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500 dark:text-gray-400">Edit the hero in every language, then publish your changes.</p>
            <x-filament::button type="submit" icon="lucide-check" wire:loading.attr="disabled" wire:target="save">Publish changes</x-filament::button>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-danger-50 p-3 text-sm text-danger-700 dark:bg-danger-950 dark:text-danger-300">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $this->form }}
    </form>

    <livewire:homepage-ritual-products />
    <livewire:homepage-founder-editor />
</x-filament-panels::page>
