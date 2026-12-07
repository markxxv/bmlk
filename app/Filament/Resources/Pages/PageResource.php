<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-file-text';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationGroup(): ?string
    {
        return 'General';
    }

    public static function getModelLabel(): string
    {
        return 'Page';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Pages';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make([
                    'default' => 1,
                    'xl' => 3,
                    '2xl' => 3,
                ])
                    ->schema([
                        Grid::make(1)
                            ->schema([
                                Section::make('Content')
                                    ->icon('lucide-languages')
                                    ->schema([
                                        Tabs::make('Translations')
                                            ->tabs(static::translationTabs()),
                                    ]),
                            ])
                            ->columnSpan([
                                'default' => 1,
                                'xl' => 2,
                                '2xl' => 2,
                            ]),

                        Grid::make(1)
                            ->schema([
                                Section::make('Visibility')
                                    ->icon('lucide-eye')
                                    ->schema([
                                        Select::make('template')
                                            ->label('Template')
                                            ->options(['default' => 'Standard', 'editorial' => 'Editorial'])
                                            ->default('default')
                                            ->required()
                                            ->live(),

                                        Toggle::make('active')
                                            ->label('Active')
                                            ->default(true)
                                            ->onIcon('lucide-check')
                                            ->offIcon('lucide-x')
                                            ->onColor('success')
                                            ->offColor('danger'),

                                        TextInput::make('sort')
                                            ->label('Sort order')
                                            ->numeric()
                                            ->default(0)
                                            ->minValue(0)
                                            ->prefixIcon('lucide-list-ordered'),
                                    ]),
                                Section::make('Portrait')
                                    ->icon('lucide-image')
                                    ->visible(fn (Get $get): bool => $get('template') === 'editorial')
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('editorial_portrait')
                                            ->label('Photo')
                                            ->collection('editorial-portrait')
                                            ->disk('public')
                                            ->conversion('editorial')
                                            ->image()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(10240)
                                            ->helperText('Shared by all languages. The original bundled photo is used until a replacement is uploaded.'),
                                    ]),
                            ])
                            ->columnSpan([
                                'default' => 1,
                                'xl' => 1,
                                '2xl' => 1,
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title_fr')
                    ->label('Title')
                    ->state(fn (Page $record): string => $record->getTranslation('title', 'fr', false) ?: '—')
                    ->searchable(
                        query: fn (Builder $query, string $search): Builder =>
                            $query->whereRaw("title->>'fr' ILIKE ?", ["%{$search}%"])
                    )
                    ->weight('medium'),

                TextColumn::make('slug_fr')
                    ->label('Site')
                    ->state(fn (Page $record): string => $record->getTranslation('slug', 'fr', false) ?: '—')
                    ->searchable(
                        query: fn (Builder $query, string $search): Builder =>
                            $query->whereRaw("slug->>'fr' ILIKE ?", ["%{$search}%"])
                    )
                    ->badge()
                    ->color('gray')
                    ->icon('lucide-external-link')
                    ->url(fn (Page $record): ?string => $record->active && filled($record->getTranslation('slug', 'fr', false))
                        ? route('page', ['slug' => $record->getTranslation('slug', 'fr', false)])
                        : null)
                    ->openUrlInNewTab(),

                IconColumn::make('active')
                    ->label('Active')
                    ->boolean()
                    ->trueIcon('lucide-circle-check')
                    ->falseIcon('lucide-circle-x')
                    ->trueColor('success')
                    ->falseColor('danger'),

                // TextColumn::make('sort')
                //     ->label('Order')
                //     ->sortable()
                //     ->alignCenter(),

                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('active'),
            ])
            ->recordActions([
                EditAction::make()
                    ->icon('lucide-pencil'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->icon('lucide-trash-2'),
                ]),
            ])
            ->defaultSort('sort');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }

    protected static function translationTabs(): array
    {
        return array_map(
            fn (string $locale): Tab => Tab::make(strtoupper($locale))
                ->schema([
                    TextInput::make("title.{$locale}")
                        ->label('Title')
                        ->required($locale === 'fr')
                        ->label(fn (Get $get): string => $get('template') === 'editorial' ? 'Page title (admin / URL)' : 'Title')
                        ->prefixIcon('lucide-type')
                        ->maxLength(255),

                    RichEditor::make("body.{$locale}")
                        ->label('Body')
                        ->visible(fn (Get $get): bool => $get('template') !== 'editorial')
                        ->columnSpanFull(),

                    TextInput::make("editorial_title.{$locale}")
                        ->label('Title')
                        ->visible(fn (Get $get): bool => $get('template') === 'editorial')
                        ->required(fn (Get $get): bool => $locale === 'fr' && $get('template') === 'editorial')
                        ->maxLength(255),

                    TextInput::make("editorial_eyebrow.{$locale}")
                        ->label('Eyebrow')
                        ->visible(fn (Get $get): bool => $get('template') === 'editorial')
                        ->maxLength(160),

                    TextInput::make("editorial_lead.{$locale}")
                        ->label('Opening line')
                        ->visible(fn (Get $get): bool => $get('template') === 'editorial')
                        ->maxLength(255),

                    Textarea::make("editorial_intro.{$locale}")
                        ->label('Introduction')
                        ->visible(fn (Get $get): bool => $get('template') === 'editorial')
                        ->rows(7),

                    RichEditor::make("editorial_body.{$locale}")
                        ->label('Story')
                        ->visible(fn (Get $get): bool => $get('template') === 'editorial')
                        ->toolbarButtons(['bold', 'italic', 'h2', 'blockquote', 'undo', 'redo'])
                        ->columnSpanFull(),

                    Textarea::make("editorial_quote.{$locale}")
                        ->label('Closing quote')
                        ->visible(fn (Get $get): bool => $get('template') === 'editorial')
                        ->rows(3),

                    TextInput::make("editorial_caption.{$locale}")
                        ->label('Photo caption / alternative text')
                        ->visible(fn (Get $get): bool => $get('template') === 'editorial')
                        ->maxLength(255),

                    TextInput::make("editorial_signature.{$locale}")
                        ->label('Signature')
                        ->visible(fn (Get $get): bool => $get('template') === 'editorial')
                        ->maxLength(80),

                    Section::make('SEO')
                        ->icon('lucide-search')
                        ->collapsible()
                        ->collapsed()
                        ->schema([
                            TextInput::make("slug.{$locale}")
                                ->label('Slug')
                                ->prefixIcon('lucide-link')
                                ->helperText('Generated from the title on creation when empty. It will not change automatically later.')
                                ->maxLength(255),

                            TextInput::make("meta_title.{$locale}")
                                ->label('Meta title')
                                ->maxLength(255),

                            Textarea::make("meta_description.{$locale}")
                                ->label('Meta description')
                                ->rows(4)
                                ->maxLength(1000),
                        ])
                        ->columnSpanFull(),
                ])
                ->columns(1),
            static::locales(),
        );
    }

    protected static function locales(): array
    {
        $locales = config('app.supported_locales', ['fr', 'en', 'es']);

        if (! is_array($locales) || $locales === []) {
            return ['fr', 'en', 'es'];
        }

        return array_is_list($locales)
            ? array_values($locales)
            : array_keys($locales);
    }
}
