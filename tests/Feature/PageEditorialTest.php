<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageEditorialTest extends TestCase
{
    use RefreshDatabase;

    private function history(): Page
    {
        $page = (new Page)->forceFill([
            'id' => 6,
            'active' => true,
            'title' => ['fr' => 'Ancienne histoire', 'en' => 'Old story', 'es' => 'Historia anterior'],
            'slug' => ['fr' => 'histoire', 'en' => 'history', 'es' => 'historia'],
            'body' => ['fr' => '<p>Ancien contenu</p>'],
        ]);
        $page->save();

        // Simulate deployment on an existing page, not a fresh database.
        $migration = require database_path('migrations/2026_12_07_110000_add_editorial_template_to_pages.php');
        $migration->down();
        $migration->up();

        return $page->fresh();
    }

    public function test_migration_preserves_existing_content_and_publishes_all_three_languages(): void
    {
        $this->withoutVite();
        $page = $this->history();
        $this->assertSame('editorial', $page->template);
        $this->assertSame('Ancienne histoire', $page->getTranslation('title', 'fr'));
        $this->assertSame('<p>Ancien contenu</p>', $page->getTranslation('body', 'fr'));

        $this->get('/histoire')->assertOk()->assertViewIs('pages.editorial')
            ->assertSee("L'histoire de Black Milk")->assertSee('Tout a commencé par un sac.')
            ->assertSee('img/IMG_2074.JPG')->assertSee('hreflang="en"', false)
            ->assertSee('/en/history')->assertSee('/es/historia')
            ->assertDontSee('Ancien contenu')->assertDontSee('noindex, nofollow');
        $this->get('/en/history')->assertOk()->assertSee('The story of Black Milk')
            ->assertSee('It all started with a bag.')->assertDontSee('Tout a commencé par un sac.');
        $this->get('/es/historia')->assertOk()->assertSee('La historia de Black Milk')
            ->assertSee('Todo empezó con un bolso.')->assertDontSee('Tout a commencé par un sac.');

        $page->update(['template' => 'default']);
        $this->get('/histoire')->assertOk()->assertViewIs('page')->assertSee('Ancien contenu');
    }

    public function test_editorial_template_is_generic_and_respects_visibility(): void
    {
        $this->withoutVite();
        $page = Page::create([
            'active' => true,
            'title' => ['fr' => 'Autre page'],
            'slug' => ['fr' => 'autre-page'],
            'template' => 'editorial',
            'editorial_title' => ['fr' => 'Autre histoire'],
            'editorial_body' => ['fr' => '<p>Bonjour</p><script>alert(1)</script>'],
        ]);

        $this->get('/autre-page')->assertOk()->assertViewIs('pages.editorial')
            ->assertSee('Autre histoire')->assertSee('Bonjour')->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('img/IMG_2074.JPG');
        $page->update(['active' => false]);
        $this->get('/autre-page')->assertNotFound();
    }
}
