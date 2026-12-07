<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_draft_is_private(): void
    {
        $url = route('history.preview');

        $this->get($url)->assertNotFound();

        $customer = User::factory()->create(['is_admin' => false]);
        $this->actingAs($customer)->get($url)->assertNotFound();
    }

    public function test_admin_can_read_the_french_editorial_draft(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('history.preview'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Tout a commencé par un sac.')
            ->assertSee("Je suis toujours cette jeune fille avec son sac.")
            ->assertSee('img/IMG_2074.JPG');
    }
}
