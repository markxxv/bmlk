<?php

namespace Tests\Feature;

use App\Http\Controllers\HomepageFounderUploadController as Upload;
use App\Livewire\HomepageFounderEditor;
use App\Models\Page;
use App\Models\User;
use App\Support\HomepageFounder as Founder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class HomepageFounderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_default_section_and_fixed_localized_history_link(): void
    {
        (new Page)->forceFill([
            'id' => 6,
            'title' => ['fr' => 'Histoire', 'en' => 'History', 'es' => 'Historia'],
            'slug' => ['fr' => 'histoire', 'en' => 'history', 'es' => 'historia'],
            'body' => ['fr' => 'Story', 'en' => 'Story', 'es' => 'Story'],
            'active' => true,
        ])->save();

        $this->get('/')->assertOk()->assertSee('/img/elena.webp')->assertSee(route('page', ['locale' => 'fr', 'slug' => 'histoire']));
        $this->get('/en')->assertOk()->assertSee(route('page', ['locale' => 'en', 'slug' => 'history']));
        $this->get('/es')->assertOk()->assertSee(route('page', ['locale' => 'es', 'slug' => 'historia']));
        $this->assertDatabaseCount('site_settings', 0);
    }

    public function test_editor_publishes_all_languages_independently(): void
    {
        $this->actingAs($this->admin());
        $settings = Founder::defaults();
        $settings['translations']['fr']['title'] = 'Un nouveau titre';
        $settings['translations']['en']['title'] = 'A new title';
        $settings['translations']['es']['title'] = 'Un título nuevo';

        Livewire::test(HomepageFounderEditor::class)
            ->set('data.translations', $settings['translations'])
            ->call('publish')
            ->assertHasNoErrors();

        $this->assertSame('A new title', Founder::load()['translations']['en']['title']);
        $this->get('/')->assertOk()->assertSee('Un nouveau titre')->assertDontSee('A new title');
        $this->get('/en')->assertOk()->assertSee('A new title')->assertDontSee('Un nouveau titre');
        $this->get('/es')->assertOk()->assertSee('Un título nuevo');
    }

    public function test_body_rendering_escapes_text_and_removes_unsafe_attributes_and_marks(): void
    {
        $document = ['type' => 'doc', 'content' => [[
            'type' => 'paragraph',
            'attrs' => ['style' => 'position:fixed'],
            'content' => [[
                'type' => 'text',
                'text' => '<script>alert(1)</script>',
                'marks' => [
                    ['type' => 'bold', 'attrs' => ['style' => 'color:red']],
                    ['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']],
                ],
            ]],
        ]]];

        $this->assertSame('<p><strong>&lt;script&gt;alert(1)&lt;/script&gt;</strong></p>', Founder::bodyHtml($document));

        $this->expectException(ValidationException::class);
        Founder::normalizeDocument(['type' => 'doc', 'content' => [['type' => 'image', 'attrs' => ['src' => 'https://example.com/image.jpg']]]]);
    }

    public function test_non_admin_cannot_edit_or_upload(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(HomepageFounderEditor::class)->assertForbidden();
        $this->postJson(route('homepage.founder-upload.start'), ['name' => 'photo.jpg', 'size' => 10])->assertForbidden();
    }

    public function test_chunk_upload_checks_ownership_size_checksum_and_order(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $this->actingAs($admin);
        $size = Upload::CHUNK_SIZE + 17;
        $state = $this->postJson(route('homepage.founder-upload.start'), ['name' => 'photo.jpg', 'size' => $size])
            ->assertCreated()->assertJsonPath('chunk_size', 409600)->json();
        $id = $state['id'];
        $url = route('homepage.founder-upload.chunk', ['id' => $id]);
        $bytes = str_repeat('x', Upload::CHUNK_SIZE);
        $data = fn ($content, $offset, $hash = null) => [
            'chunk' => UploadedFile::fake()->createWithContent('part.bin', $content),
            'offset' => $offset,
            'sha256' => $hash ?? hash('sha256', $content),
        ];
        $this->actingAs($this->admin())->post($url, $data($bytes, 0), ['Accept' => 'application/json'])->assertStatus(410);
        $this->actingAs($admin)->post($url, $data(str_repeat('x', 17), Upload::CHUNK_SIZE), ['Accept' => 'application/json'])->assertConflict();
        $this->post($url, $data($bytes, 0, str_repeat('0', 64)), ['Accept' => 'application/json'])->assertUnprocessable();
        $this->post($url, $data($bytes, 0), ['Accept' => 'application/json'])->assertOk()->assertJsonPath('received', Upload::CHUNK_SIZE);
        $this->post($url, $data($bytes, 0), ['Accept' => 'application/json'])->assertOk()->assertJsonPath('received', Upload::CHUNK_SIZE);
        $this->post($url, $data(str_repeat('x', 17), Upload::CHUNK_SIZE), ['Accept' => 'application/json'])->assertOk()->assertJsonPath('received', $size);
        $this->postJson(route('homepage.founder-upload.complete', ['id' => $id]))->assertUnprocessable();
        $this->assertNull(Founder::load()['photo_id']);
    }

    public function test_uploaded_photo_is_optimized_and_only_published_explicitly(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs($this->admin());
        $image = UploadedFile::fake()->image('photo.jpg', 900, 600);
        $bytes = file_get_contents($image->getRealPath());
        $id = $this->postJson(route('homepage.founder-upload.start'), ['name' => 'photo.jpg', 'size' => strlen($bytes)])
            ->assertCreated()->json('id');
        $this->post(route('homepage.founder-upload.chunk', ['id' => $id]), [
            'chunk' => UploadedFile::fake()->createWithContent('part.bin', $bytes),
            'offset' => 0,
            'sha256' => hash('sha256', $bytes),
        ], ['Accept' => 'application/json'])->assertOk();
        $url = route('homepage.founder-upload.complete', ['id' => $id]);
        $mediaId = $this->postJson($url)->assertOk()->json('media_id');
        $this->postJson($url)->assertOk()->assertJsonPath('media_id', $mediaId);
        $media = Founder::photo($mediaId);
        $this->assertNotNull($media);
        $this->assertStringEndsWith('.webp', $media->getUrl('founder-1200'));
        $this->assertNull(Founder::load()['photo_id']);
        Livewire::test(HomepageFounderEditor::class)->call('selectPhoto', $mediaId)->call('publish')->assertHasNoErrors();
        $this->assertSame($mediaId, Founder::load()['photo_id']);
        $this->get('/')->assertOk()->assertSee($media->getUrl('founder-1200'));
    }
}
