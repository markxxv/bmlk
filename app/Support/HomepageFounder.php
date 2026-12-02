<?php

namespace App\Support;

use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class HomepageFounder
{
    public const KEY = 'homepage_founder';
    public const MEDIA_KEY = 'homepage_founder_media';
    public const COLLECTION = 'founder_photos';
    public const HISTORY_PAGE_ID = 6;
    public const MAX_BODY = 900;

    public static function defaults(): array
    {
        $translations = [];

        foreach (HomepageSettings::locales() as $locale) {
            $translations[$locale] = [
                'eyebrow' => __('La fondatrice de Blackmilk', [], $locale),
                'title' => implode(' ', array_map(fn ($word) => __($word, [], $locale), ['L’art', 'du', 'savoir-faire'])),
                'body' => ['type' => 'doc', 'content' => array_map(
                    fn ($text) => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => __($text, [], $locale)]]],
                    [
                        'Créatrice d’une méthode inédite de manucure à la cire, Elena Smirnova formule des produits pensés pour le quotidien des prothésistes ongulaires. Ses gels et soins sans HEMA ont déjà séduit des centaines de professionnelles à travers plus de 50 pays.',
                        'Chaque produit est testé et approuvé avant d’être proposé à la vente.',
                    ]
                )],
            ];
        }

        return ['photo_id' => null, 'translations' => $translations];
    }

    public static function load(): array
    {
        $defaults = self::defaults();
        $stored = SiteSetting::query()->where('key', self::KEY)->first()?->value;

        if (! is_array($stored)) {
            return $defaults;
        }

        foreach ($defaults['translations'] as $locale => $copy) {
            $saved = $stored['translations'][$locale] ?? null;
            if (is_array($saved)) {
                $defaults['translations'][$locale] = array_replace($copy, array_intersect_key($saved, $copy));
            }
        }

        $defaults['photo_id'] = is_int($stored['photo_id'] ?? null) ? $stored['photo_id'] : null;

        return $defaults;
    }

    public static function mediaOwner(): SiteSetting
    {
        return SiteSetting::query()->firstOrCreate(['key' => self::MEDIA_KEY], ['value' => []]);
    }

    public static function photo(?int $id): ?Media
    {
        if ($id === null) {
            return null;
        }

        $owner = SiteSetting::query()->where('key', self::MEDIA_KEY)->first();

        $media = $owner?->media()->whereKey($id)->where('collection_name', self::COLLECTION)->first();

        return $media?->hasGeneratedConversion('founder-640')
            && $media->hasGeneratedConversion('founder-1200')
            && $media->hasGeneratedConversion('founder-1800') ? $media : null;
    }

    public static function image(?int $id): array
    {
        $media = self::photo($id);

        if (! $media) {
            return ['url' => '/img/elena.webp', 'srcset' => null];
        }

        $candidates = [];
        foreach ([640, 1200, 1800] as $width) {
            $conversion = 'founder-'.$width;
            $actualWidth = $media->getCustomProperty('founder_width_'.$width);
            if (is_int($actualWidth) && $actualWidth > 0) {
                $candidates[$actualWidth] = $media->getUrl($conversion).' '.$actualWidth.'w';
            }
        }

        return [
            'url' => $media->getUrl('founder-1200'),
            'srcset' => count($candidates) > 1 ? implode(', ', $candidates) : null,
        ];
    }

    public static function save(array $translations, ?int $photoId): array
    {
        $locales = HomepageSettings::locales();
        $rules = ['translations' => ['required', 'array:'.implode(',', $locales)]];

        foreach ($locales as $locale) {
            $key = 'translations.'.$locale;
            $rules[$key] = ['required', 'array:eyebrow,title,body'];
            $rules[$key.'.eyebrow'] = ['required', 'string', 'max:90', 'not_regex:/[<>\p{Cc}]/u'];
            $rules[$key.'.title'] = ['required', 'string', 'max:75', 'not_regex:/[<>\p{Cc}]/u'];
            $rules[$key.'.body'] = ['required', 'array'];
        }

        $validated = Validator::make(['translations' => $translations], $rules)->validate()['translations'];

        if ($photoId !== null && ! self::photo($photoId)) {
            throw ValidationException::withMessages(['photo' => 'This photo is unavailable. Please upload it again.']);
        }

        $clean = [];
        foreach ($locales as $locale) {
            $copy = $validated[$locale];
            $clean[$locale] = [
                'eyebrow' => trim($copy['eyebrow']),
                'title' => trim($copy['title']),
                'body' => self::normalizeDocument($copy['body'], strtoupper($locale)),
            ];
        }

        $settings = ['photo_id' => $photoId, 'translations' => $clean];
        SiteSetting::query()->updateOrCreate(['key' => self::KEY], ['value' => $settings]);

        return $settings;
    }

    /** Rebuild a deliberately small Tiptap document. Never store client-supplied HTML or attributes. */
    public static function normalizeDocument(array $doc, string $locale = ''): array
    {
        $fail = static function () use ($locale): never {
            throw ValidationException::withMessages(['body' => "Text ($locale): use up to 6 paragraphs and 900 characters, with bold or italic only."]);
        };

        if (($doc['type'] ?? null) !== 'doc' || ! is_array($doc['content'] ?? null) || count($doc['content']) > 6) {
            $fail();
        }

        $content = [];
        $length = 0;
        foreach ($doc['content'] as $block) {
            if (! is_array($block) || ($block['type'] ?? null) !== 'paragraph' || ! is_array($block['content'] ?? []) || count($block['content'] ?? []) > 200) {
                $fail();
            }

            $paragraph = [];
            foreach ($block['content'] ?? [] as $node) {
                if (! is_array($node)) {
                    $fail();
                }
                if (($node['type'] ?? null) === 'hardBreak') {
                    $paragraph[] = ['type' => 'hardBreak'];
                    $length++;
                    continue;
                }
                if (($node['type'] ?? null) !== 'text' || ! is_string($node['text'] ?? null)) {
                    $fail();
                }

                $text = preg_replace('/[\p{Cc}]+/u', ' ', $node['text']) ?? '';
                if ($text === '') {
                    continue;
                }
                $length += mb_strlen($text);
                if ($length > self::MAX_BODY) {
                    $fail();
                }

                $marks = [];
                foreach (is_array($node['marks'] ?? null) ? $node['marks'] : [] as $mark) {
                    $type = is_array($mark) ? ($mark['type'] ?? null) : null;
                    if (in_array($type, ['bold', 'italic'], true)) {
                        $marks[$type] = ['type' => $type];
                    }
                }
                $item = ['type' => 'text', 'text' => $text];
                if ($marks !== []) {
                    $item['marks'] = array_values($marks);
                }
                $paragraph[] = $item;
            }
            if ($paragraph !== []) {
                $content[] = ['type' => 'paragraph', 'content' => $paragraph];
            }
        }

        $text = implode('', array_map(fn ($p) => implode('', array_column($p['content'], 'text')), $content));
        if (trim($text) === '' || $length > self::MAX_BODY) {
            $fail();
        }

        return ['type' => 'doc', 'content' => $content];
    }

    public static function bodyHtml(array $doc): string
    {
        $doc = self::normalizeDocument($doc);
        $html = '';

        foreach ($doc['content'] as $paragraph) {
            $html .= '<p>';
            foreach ($paragraph['content'] as $node) {
                if ($node['type'] === 'hardBreak') {
                    $html .= '<br>';
                    continue;
                }
                $text = e($node['text']);
                foreach ($node['marks'] ?? [] as $mark) {
                    $tag = $mark['type'] === 'bold' ? 'strong' : 'em';
                    $text = '<'.$tag.'>'.$text.'</'.$tag.'>';
                }
                $html .= $text;
            }
            $html .= '</p>';
        }

        return $html;
    }

    public static function historyUrl(string $locale): ?string
    {
        $page = Page::query()->where('active', true)->find(self::HISTORY_PAGE_ID);
        $slug = $page?->getTranslation('slug', $locale, false) ?: $page?->getTranslation('slug', 'fr', false);

        return $slug ? route('page', ['locale' => $locale, 'slug' => $slug]) : null;
    }

    public static function viewData(string $locale): array
    {
        $settings = self::load();
        $copy = $settings['translations'][$locale] ?? $settings['translations']['fr'] ?? reset($settings['translations']);

        return [
            ...$copy,
            'image' => self::image($settings['photo_id']),
            'body_html' => self::bodyHtml($copy['body']),
            'history_url' => self::historyUrl($locale),
            'default_title' => self::defaults()['translations'][$locale]['title'] ?? null,
        ];
    }
}
