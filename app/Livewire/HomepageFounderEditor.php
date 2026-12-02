<?php

namespace App\Livewire;

use App\Support\HomepageFounder;
use App\Support\HomepageSettings;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class HomepageFounderEditor extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public ?array $data = [];

    #[Locked]
    public ?int $photoId = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->is_admin === true, 403);
    }

    public function mount(): void
    {
        $settings = HomepageFounder::load();
        $this->photoId = $settings['photo_id'];
        $this->form->fill(['translations' => $settings['translations']]);
    }

    public function form(Schema $schema): Schema
    {
        $languages = ['fr' => 'Français', 'en' => 'English', 'es' => 'Español'];

        return $schema->statePath('data')->components([
            Tabs::make('Language')->contained(false)->tabs(array_map(
                fn ($locale) => Tab::make($languages[$locale] ?? strtoupper($locale))->schema([
                    TextInput::make("translations.$locale.eyebrow")
                        ->label('Small heading')->hiddenLabel()->placeholder('Small heading')
                        ->required()->maxLength(90)->extraAttributes(['class' => 'founder-eyebrow']),
                    Textarea::make("translations.$locale.title")
                        ->label('Main heading')->hiddenLabel()->placeholder('Main heading')
                        ->rows(1)->autosize()->required()->maxLength(75)
                        ->extraInputAttributes(['x-on:keydown.enter.prevent' => ''])
                        ->extraAttributes(['class' => 'founder-heading']),
                    RichEditor::make("translations.$locale.body")
                        ->label('Description')->hiddenLabel()->json()->required()->maxLength(HomepageFounder::MAX_BODY)
                        ->toolbarButtons([])->floatingToolbars(['paragraph' => ['bold', 'italic']])
                        ->placeholder('Click here to edit the description…')
                        ->extraAttributes(['class' => 'founder-body']),
                    SchemaView::make('filament.pages.homepage-founder-history')
                        ->viewData(['locale' => $locale]),
                ]),
                HomepageSettings::locales()
            )),
        ]);
    }

    public function selectPhoto(int $id): void
    {
        abort_unless(HomepageFounder::photo($id) !== null, 422);
        $this->photoId = $id;
    }

    public function restorePhoto(): void
    {
        $this->photoId = null;
    }

    public function publish(): void
    {
        try {
            $state = $this->form->getState();
            $settings = HomepageFounder::save($state['translations'], $this->photoId);
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title('Check the text in each language')->body($exception->validator->errors()->first())->send();
            throw $exception;
        }

        $this->form->fill(['translations' => $settings['translations']]);
        Notification::make()->success()->title('Founder section published')->body('The homepage is now updated in all languages.')->send();
    }

    public function render(): View
    {
        return view('livewire.homepage-founder-editor', [
            'image' => HomepageFounder::image($this->photoId),
        ]);
    }
}
