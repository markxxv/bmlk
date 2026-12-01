<div class="space-y-4">
    <x-filament::section>
        <x-slot name="heading">Composez votre rituel</x-slot>
        <x-slot name="description">Choose the products displayed in this section of the homepage. Up to 6 products from any category.</x-slot>

        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-sm font-semibold text-gray-950 dark:text-white">{{ count($selected) }} / {{ $limit }} products selected</div>
                    @if ($selected !== $published)
                        <p class="mt-1 text-xs font-medium text-warning-600 dark:text-warning-400">Unpublished changes — click Publish products to update the website.</p>
                    @else
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Current homepage selection</p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-filament::button type="button" color="gray" icon="lucide-plus" wire:click="openPicker" wire:loading.attr="disabled" :disabled="count($selected) >= $limit">Add products</x-filament::button>
                    <x-filament::button type="button" icon="lucide-check" wire:click="publish" wire:loading.attr="disabled" wire:target="publish" :disabled="$selected === $published">Publish products</x-filament::button>
                </div>
            </div>

            @if ($preview->count() > 1)
                <p class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <x-lucide-grip-vertical class="h-4 w-4 shrink-0" />
                    Drag the handle on a product to change its position.
                </p>
            @endif

            <div
                x-data
                x-sortable
                data-sortable-animation-duration="280"
                x-on:end.stop="if ($event.oldDraggableIndex !== $event.newDraggableIndex) $wire.reorder($el.sortable.toArray().map(Number))"
                class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:gap-5 [&_.fi-sortable-ghost]:opacity-40"
            >
                @foreach ($preview as $product)
                    <article wire:key="ritual-preview-{{ $product->id }}" x-sortable-item="{{ $product->id }}" class="min-w-0 overflow-hidden rounded-xl bg-gray-50 dark:bg-white/5">
                        <div class="relative aspect-square overflow-hidden rounded-xl bg-gray-100 dark:bg-white/5">
                            @if ($image = $product->storefrontImageUrl('card'))
                                <img src="{{ $image }}" alt="{{ $product->name }}" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <div class="flex h-full items-center justify-center text-gray-400"><x-lucide-image class="h-8 w-8" /></div>
                            @endif
                            <div class="absolute left-2 top-2 flex items-center gap-1">
                                @if ($preview->count() > 1)
                                    <button type="button" x-sortable-handle aria-label="Drag to reorder product" title="Drag to reorder" class="flex h-9 w-9 touch-none cursor-grab select-none items-center justify-center rounded-full bg-white text-gray-800 shadow-sm transition hover:bg-gray-100 active:cursor-grabbing">
                                        <x-lucide-grip-vertical class="h-5 w-5" />
                                    </button>
                                @endif
                                <span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-gray-900 shadow-sm">{{ $loop->iteration }}</span>
                            </div>
                            <button type="button" wire:click="remove({{ $product->id }})" wire:loading.attr="disabled" title="Remove from homepage selection" class="absolute right-2 top-2 flex items-center gap-1 rounded-full bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 shadow-sm hover:bg-red-50">
                                <x-lucide-x class="h-4 w-4" /> Remove
                            </button>
                        </div>
                        <div class="space-y-2 p-3">
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $product->category?->getTranslation('name', 'fr') }}</p>
                            <div class="flex flex-wrap items-start justify-between gap-1">
                                <h3 class="min-w-0 text-sm font-semibold text-gray-950 dark:text-white">{{ $product->getTranslation('name', 'fr') }}</h3>
                                <div class="shrink-0 text-xs font-semibold text-gray-700 dark:text-gray-200"><x-product-price :product="$product" /></div>
                            </div>
                            <div class="flex items-center gap-1">
                                <x-filament::icon-button type="button" color="gray" icon="lucide-arrow-left" label="Move earlier" tooltip="Move earlier" wire:click="move({{ $product->id }}, -1)" wire:loading.attr="disabled" :disabled="$loop->first" />
                                <x-filament::icon-button type="button" color="gray" icon="lucide-arrow-right" label="Move later" tooltip="Move later" wire:click="move({{ $product->id }}, 1)" wire:loading.attr="disabled" :disabled="$loop->last" />
                            </div>
                        </div>
                    </article>
                @endforeach

                @if (count($selected) < $limit)
                    <button type="button" wire:click="openPicker" wire:loading.attr="disabled" class="flex min-h-32 flex-col items-center justify-center gap-2 rounded-xl bg-gray-100 p-4 text-sm font-semibold text-gray-600 hover:bg-gray-200 dark:bg-white/5 dark:text-gray-300 dark:hover:bg-white/10">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white shadow-sm dark:bg-white/10"><x-lucide-plus class="h-5 w-5" /></span>
                        Add products
                        <span class="text-xs font-normal">{{ $limit - count($selected) }} available {{ $limit - count($selected) === 1 ? 'slot' : 'slots' }}</span>
                    </button>
                @endif
            </div>
            @if ($preview->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">No products selected. Publishing an empty selection hides this section from the homepage.</p>
            @endif
        </div>
    </x-filament::section>

    <x-filament::modal id="homepage-ritual-picker" width="4xl" :close-by-clicking-away="false">
        <x-slot name="heading">Add products</x-slot>
        <x-slot name="description">Search the entire catalog and click Add next to each product. Your selection will appear in the preview.</x-slot>

        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-48 flex-1">
                    <x-filament::input.wrapper>
                        <x-slot name="prefix"><x-lucide-search class="h-4 w-4" /></x-slot>
                        <x-filament::input type="search" wire:model.live.debounce.300ms="search" placeholder="Search product name or ID…" maxlength="100" aria-label="Search products" />
                    </x-filament::input.wrapper>
                </div>
                <span class="rounded-full bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-700 dark:bg-white/10 dark:text-white">{{ count($selected) }} / {{ $limit }} selected</span>
            </div>
            @if (count($selected) >= $limit)
                <p class="rounded-lg bg-gray-100 p-3 text-sm text-gray-700 dark:bg-white/10 dark:text-gray-200">All 6 slots are filled. Click Done to review your selection, or remove a product to make room.</p>
            @endif
            <p wire:loading wire:target="search" class="text-xs text-gray-500">Searching catalog…</p>
            <div class="grid max-h-[50vh] gap-2 overflow-y-auto sm:grid-cols-2">
                @forelse ($catalog as $product)
                    @php($isSelected = in_array($product->id, $selected, true))
                    <div wire:key="ritual-catalog-{{ $product->id }}" class="flex min-w-0 items-center gap-3 rounded-lg bg-gray-50 p-2 dark:bg-white/5">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-gray-100 text-gray-400 dark:bg-white/10">
                            @if ($image = $product->storefrontImageUrl('thumb'))
                                <img src="{{ $image }}" alt="" class="aspect-square h-full w-full object-cover" loading="lazy">
                            @else
                                <x-lucide-image class="h-5 w-5" />
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $product->getTranslation('name', 'fr') }}</p>
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $product->category?->getTranslation('name', 'fr') }}</p>
                            <div class="mt-1 text-xs font-semibold text-gray-700 dark:text-gray-200"><x-product-price :product="$product" /></div>
                        </div>
                        @if ($isSelected)
                            <span class="flex shrink-0 items-center gap-1 text-xs font-semibold text-success-600 dark:text-success-400"><x-lucide-check class="h-4 w-4" /> Added</span>
                        @else
                            <x-filament::button type="button" size="sm" color="gray" icon="lucide-plus" wire:click="add({{ $product->id }})" wire:loading.attr="disabled" :disabled="count($selected) >= $limit">Add</x-filament::button>
                        @endif
                    </div>
                @empty
                    <p class="col-span-full rounded-lg bg-gray-50 p-6 text-center text-sm text-gray-500 dark:bg-white/5">No products found. Try a different name.</p>
                @endforelse
            </div>
            <div class="flex items-center justify-between gap-2">
                <x-filament::button type="button" color="gray" size="sm" wire:click="previousPage" wire:loading.attr="disabled" :disabled="$catalog->onFirstPage()">Previous</x-filament::button>
                <span class="text-xs text-gray-500">Page {{ $catalog->currentPage() }}</span>
                <x-filament::button type="button" color="gray" size="sm" wire:click="nextPage" wire:loading.attr="disabled" :disabled="! $catalog->hasMorePages()">Next</x-filament::button>
            </div>
        </div>

        <x-slot name="footer">
            <div class="flex w-full items-center justify-between gap-2">
                <span class="text-xs text-gray-500 dark:text-gray-400">Publish products after reviewing your selection.</span>
                <x-filament::button type="button" icon="lucide-check" x-on:click="$dispatch('close-modal', { id: 'homepage-ritual-picker' })">Done · {{ count($selected) }} selected</x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>
</div>
