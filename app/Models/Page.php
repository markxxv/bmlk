<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Page extends Model implements HasMedia
{
    use HasFactory, HasTranslations, InteractsWithMedia, SoftDeletes;

    protected $guarded = ['id'];

    public array $translatable = [
        'title',
        'body',
        'slug',
        'meta_title',
        'meta_description',
        'editorial_title',
        'editorial_eyebrow',
        'editorial_lead',
        'editorial_intro',
        'editorial_body',
        'editorial_quote',
        'editorial_caption',
        'editorial_signature',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('editorial-portrait')->useDisk('public')->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('editorial')
            ->performOnCollections('editorial-portrait')
            ->fit(Fit::Max, 1200, 1800)
            ->format('webp')
            ->quality(85)
            ->nonQueued();
    }

    public function usesEditorialTemplate(): bool
    {
        return $this->template === 'editorial';
    }

    public function editorialCopy(string $locale): array
    {
        $copy = [];
        foreach (['title', 'eyebrow', 'lead', 'intro', 'body', 'quote', 'caption', 'signature'] as $field) {
            $copy[$field] = $this->getTranslation('editorial_'.$field, $locale, false)
                ?: $this->getTranslation('editorial_'.$field, 'fr', false);
        }

        $copy['title'] = $copy['title'] ?: ($this->getTranslation('title', $locale, false)
            ?: $this->getTranslation('title', 'fr', false));

        return $copy;
    }

    public function editorialImageUrl(): ?string
    {
        $media = $this->getFirstMedia('editorial-portrait');

        if ($media) {
            return $media->hasGeneratedConversion('editorial')
                ? $media->getUrl('editorial')
                : $media->getUrl();
        }

        return $this->editorial_image ? asset($this->editorial_image) : null;
    }

    public function getTranslatableSlugSourceAttribute(): string
    {
        return 'title';
    }

    public function getTranslatableSlugTargetAttribute(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'sort' => 'integer',
        ];
    }
}
