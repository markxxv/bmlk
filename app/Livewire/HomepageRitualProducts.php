<?php

namespace App\Livewire;

use App\Models\Product;
use App\Support\HomepageRitualProducts as Selection;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class HomepageRitualProducts extends Component
{
    #[Locked]
    public array $selected = [];

    #[Locked]
    public array $published = [];

    public string $search = '';

    #[Locked]
    public int $catalogPage = 1;

    public function boot(): void
    {
        abort_unless(auth()->user()?->is_admin === true, 403);
    }

    public function mount(): void
    {
        $this->selected = $this->published = Selection::products()->modelKeys();
    }

    public function openPicker(): void
    {
        $this->search = '';
        $this->catalogPage = 1;
        $this->dispatch('open-modal', id: 'homepage-ritual-picker');
    }

    public function updatedSearch(): void
    {
        $this->catalogPage = 1;
    }

    public function previousPage(): void
    {
        $this->catalogPage = max(1, $this->catalogPage - 1);
    }

    public function nextPage(): void
    {
        $this->catalogPage = min(10000, $this->catalogPage + 1);
    }

    public function add(int $id): void
    {
        if (count($this->selected) >= Selection::LIMIT || in_array($id, $this->selected, true)) {
            return;
        }

        if (Product::query()->where('active', true)->whereKey($id)->exists()) {
            $this->selected[] = $id;
        }
    }

    public function remove(int $id): void
    {
        $this->selected = array_values(array_filter($this->selected, fn ($selected) => $selected !== $id));
    }

    public function move(int $id, int $direction): void
    {
        $index = array_search($id, $this->selected, true);

        if ($index === false || ! in_array($direction, [-1, 1], true)) {
            return;
        }

        $target = $index + $direction;

        if (isset($this->selected[$target])) {
            [$this->selected[$index], $this->selected[$target]] = [$this->selected[$target], $this->selected[$index]];
        }
    }

    public function reorder(array $ids): void
    {
        $current = $this->selected;

        // Only accept a permutation of the current selection, never new IDs.
        if (count($ids) !== count($current) || ! array_is_list($ids)
            || collect($ids)->contains(fn ($id) => ! is_int($id))) {
            return;
        }

        $sorted = $ids;
        sort($sorted);
        sort($current);

        if ($sorted === $current) {
            $this->selected = $ids;
        }
    }

    public function publish(): void
    {
        $available = Selection::products($this->selected)->modelKeys();

        if ($available !== $this->selected) {
            $this->selected = $available;
            Notification::make()->warning()->title('Some products are no longer active')->body('Review the selection and publish again.')->send();

            return;
        }

        Selection::save($this->selected);
        $this->published = $this->selected;
        Notification::make()->success()->title('Product selection published')->body('The homepage is now updated.')->send();
    }

    public function render(): View
    {
        $term = mb_substr(trim($this->search), 0, 100);
        $catalog = Product::query()->where('active', true)
            ->when($term !== '', function ($query) use ($term): void {
                $query->where(function ($query) use ($term): void {
                    foreach (['fr', 'en', 'es'] as $locale) {
                        $query->orWhereLike('name->'.$locale, '%'.$term.'%');
                    }
                    if (ctype_digit($term)) {
                        $query->orWhere('id', (int) $term);
                    }
                });
            })
            ->with(['media', 'category'])->orderBy('id')
            ->simplePaginate(18, ['*'], 'ritualCatalogPage', $this->catalogPage);

        return view('livewire.homepage-ritual-products', [
            'catalog' => $catalog,
            'preview' => Selection::products($this->selected),
            'limit' => Selection::LIMIT,
        ]);
    }
}
