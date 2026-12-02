<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SiteSetting extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('founder_photos')->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach ([640, 1200, 1800] as $width) {
            $this->addMediaConversion('founder-'.$width)
                ->performOnCollections('founder_photos')
                ->fit(Fit::Max, $width, $width * 2)
                ->format('webp')->quality(83)->nonQueued();
        }
    }
}
