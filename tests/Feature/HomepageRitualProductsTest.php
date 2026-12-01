<?php

namespace Tests\Feature;

use App\Livewire\HomepageRitualProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\HomepageRitualProducts as Selection;
use App\Support\HomepageSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class HomepageRitualProductsTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, int $category = 1, bool $active = true): Product
    {
        if (! Category::query()->whereKey($category)->exists()) {
            (new Category)->forceFill([
                'id' => $category,
                'name' => ['fr' => 'Category '.$category, 'en' => 'Category '.$category, 'es' => 'Category '.$category],
                'slug' => ['fr' => 'category-'.$category, 'en' => 'category-'.$category, 'es' => 'category-'.$category],
            ])->save();
        }

        return Product::query()->create([
            'category_id' => $category,
            'name' => ['fr' => $name, 'en' => $name, 'es' => $name],
            'slug' => ['fr' => $name, 'en' => $name, 'es' => $name],
            'price' => 20,
            'active' => $active,
        ]);
    }

    public function test_default_selection_and_custom_order_are_independent_of_hero(): void
    {
        $box = $this->product('box-original', 7);
        $other = $this->product('gel-selected');
        $this->assertSame([$box->id], Selection::products()->modelKeys());

        SiteSetting::query()->create(['key' => HomepageSettings::KEY, 'value' => ['theme' => 'porcelain']]);
        Selection::save([$other->id, $box->id]);

        $this->assertSame([$other->id, $box->id], Selection::products()->modelKeys());
        $this->assertSame('porcelain', HomepageSettings::load()['theme']);
        foreach (['/', '/en', '/es'] as $url) {
            $response = $this->withoutVite()->get($url)->assertOk();
            $response->assertSeeInOrder(['id="coffrets"', 'gel-selected', 'box-original'], false);
        }

        $other->update(['active' => false]);
        $this->assertSame([$box->id], Selection::products()->modelKeys());
        $box->delete();
        $this->assertSame([], Selection::products()->modelKeys());

        Selection::save([]);
        $this->assertSame([], Selection::ids());
        $this->get('/')->assertDontSee('id="coffrets"', false);
    }

    public function test_admin_can_search_add_remove_reorder_and_publish_up_to_six_unique_products(): void
    {
        $products = collect(range(1, 7))->map(fn ($i) => $this->product('ritual-gel-'.$i));
        $inactive = $this->product('inactive-gel', active: false);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $this->withoutVite();

        $component = Livewire::test(HomepageRitualProducts::class)
            ->set('search', 'ritual-gel-7')
            ->assertSee('ritual-gel-7')
            ->assertDontSee('ritual-gel-1')
            ->set('search', '')
            ->assertDontSee('inactive-gel')
            ->call('add', $inactive->id);

        foreach ($products as $product) {
            $component->call('add', $product->id);
        }

        $component->call('add', $products[0]->id)
            ->assertSet('selected', $products->take(6)->pluck('id')->all());
        $this->assertSame([], Selection::ids());

        $component->call('remove', $products[0]->id)
            ->call('add', $products[6]->id)
            ->call('move', $products[6]->id, -1)
            ->call('publish')->assertHasNoErrors();

        $this->assertSame([
            $products[1]->id, $products[2]->id, $products[3]->id,
            $products[4]->id, $products[6]->id, $products[5]->id,
        ], Selection::ids());
    }

    public function test_drag_reorder_accepts_only_a_permutation_and_publishes_in_order(): void
    {
        $first = $this->product('drag-first');
        $second = $this->product('drag-second');
        $third = $this->product('drag-third');
        $other = $this->product('drag-other');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->withoutVite();

        $original = [$first->id, $second->id, $third->id];
        Selection::save($original);

        $component = Livewire::test(HomepageRitualProducts::class)
            ->assertSee('x-sortable-item', false)
            ->assertSee('x-sortable-handle', false);

        foreach ([
            [$first->id, $first->id, $third->id],
            [$other->id, $second->id, $third->id],
            [$first->id, $second->id],
            [(string) $first->id, $second->id, $third->id],
        ] as $invalid) {
            $component->call('reorder', $invalid)->assertSet('selected', $original);
        }

        $ordered = [$third->id, $first->id, $second->id];
        $component->call('reorder', $ordered)->assertSet('selected', $ordered);
        $this->assertSame($original, Selection::ids());

        $component->call('publish')->assertHasNoErrors();
        $this->assertSame($ordered, Selection::ids());
    }

    public function test_storage_rejects_duplicate_inactive_and_excess_products(): void
    {
        $active = $this->product('active-gel');
        $inactive = $this->product('inactive-gel', active: false);

        foreach ([[$active->id, $active->id], [$inactive->id], array_fill(0, 7, $active->id)] as $ids) {
            try {
                Selection::save($ids);
                $this->fail('Invalid selection was accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('site_settings', 0);
            }
        }
    }

    public function test_non_admin_cannot_access_product_editor(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(HomepageRitualProducts::class)->assertForbidden();
    }
}
