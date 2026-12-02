<?php

namespace App\Http\Controllers;

use App\Support\HomepageFounder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class HomepageFounderUploadController extends Controller
{
    public const CHUNK_SIZE = 400 * 1024;
    public const MAX_SIZE = 10 * 1024 * 1024;

    private static function root(): string
    {
        return Storage::disk('local')->path('homepage-founder-uploads');
    }

    /** One active upload per administrator. A file lock serializes retries and completion. */
    private static function locked(string $directory, callable $action): mixed
    {
        File::ensureDirectoryExists($directory, 0700, true);
        $lock = fopen($directory.'/lock', 'c+');
        abort_unless($lock !== false, 507, 'Unable to open upload storage.');

        try {
            abort_unless(flock($lock, LOCK_EX), 507, 'Unable to lock upload storage.');

            return $action($directory);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function forUser(Request $request, callable $action): mixed
    {
        abort_unless($request->user()?->is_admin === true, 403);

        return self::locked(self::root().'/'.$request->user()->getAuthIdentifier(), $action);
    }

    private static function read(string $directory): ?array
    {
        $path = $directory.'/state.json';

        return is_file($path) ? json_decode(File::get($path), true) : null;
    }

    private static function write(string $directory, array $state): void
    {
        $state['expires'] = time() + 3600;
        File::replace($directory.'/state.json', json_encode($state, JSON_THROW_ON_ERROR));
    }

    private static function current(string $directory, string $id): array
    {
        $state = self::read($directory);
        abort_unless($state && hash_equals($state['id'], $id) && $state['expires'] >= time(), 410, 'Upload expired. Choose the photo again.');

        return $state;
    }

    public function start(Request $request): JsonResponse
    {
        abort_unless($request->user()?->is_admin === true, 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'size' => ['required', 'integer', 'min:1', 'max:'.self::MAX_SIZE]]);

        return $this->forUser($request, function ($directory) use ($data) {
            File::delete($directory.'/image.part');
            $state = ['id' => (string) Str::uuid(), 'size' => (int) $data['size'], 'received' => 0, 'media_id' => null];
            self::write($directory, $state);

            return response()->json(['id' => $state['id'], 'chunk_size' => self::CHUNK_SIZE], 201);
        });
    }

    public function chunk(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()?->is_admin === true, 403);
        $data = $request->validate([
            'chunk' => ['required', 'file', 'max:400'],
            'offset' => ['required', 'integer', 'min:0', 'max:'.self::MAX_SIZE],
            'sha256' => ['required', 'regex:/^[a-f0-9]{64}$/'],
        ]);

        return $this->forUser($request, function ($directory) use ($id, $data) {
            $state = self::current($directory, $id);
            abort_if($state['media_id'] !== null, 409, 'Upload already completed.');
            $offset = (int) $data['offset'];
            $expected = min(self::CHUNK_SIZE, $state['size'] - $offset);
            $part = $data['chunk'];
            abort_unless($offset % self::CHUNK_SIZE === 0 && $expected > 0 && $part->getSize() === $expected
                && hash_equals($data['sha256'], hash_file('sha256', $part->getRealPath())), 422, 'Invalid chunk or checksum.');
            abort_if($offset > $state['received'], 409, 'A previous chunk is missing.');

            $stream = fopen($directory.'/image.part', 'c+b');
            abort_unless($stream !== false, 507, 'Unable to open temporary photo.');
            try {
                abort_unless(fstat($stream)['size'] >= $state['received'] && fseek($stream, $offset) === 0, 409, 'Temporary upload lost.');
                if ($offset < $state['received']) {
                    abort_unless(hash_equals($data['sha256'], hash('sha256', (string) fread($stream, $expected))), 409, 'Chunk differs from the original.');
                    return response()->json(['received' => $offset + $expected]);
                }
                $input = fopen($part->getRealPath(), 'rb');
                abort_unless($input !== false, 507, 'Unable to read chunk.');
                try {
                    abort_unless(ftruncate($stream, $offset) && stream_copy_to_stream($input, $stream) === $expected && fflush($stream), 507, 'Unable to store chunk.');
                } finally {
                    fclose($input);
                }
            } finally {
                fclose($stream);
            }

            $state['received'] = $offset + $expected;
            self::write($directory, $state);

            return response()->json(['received' => $state['received']]);
        });
    }

    public function complete(Request $request, string $id): JsonResponse
    {
        return $this->forUser($request, function ($directory) use ($id) {
            $state = self::current($directory, $id);
            if ($state['media_id'] !== null) {
                return response()->json(['media_id' => $state['media_id']]);
            }

            $path = $directory.'/image.part';
            abort_unless($state['received'] === $state['size'] && is_file($path) && filesize($path) === $state['size'], 409, 'Photo is incomplete.');
            $image = @getimagesize($path);
            $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
            abort_unless($image && isset($types[$image[2]]) && $image[0] * $image[1] <= 20000000
                && $image[0] <= 7000 && $image[1] <= 7000
                && in_array((new \finfo(FILEINFO_MIME_TYPE))->file($path), ['image/jpeg', 'image/png', 'image/webp'], true),
                422, 'Choose a JPG, PNG or WebP up to 10 MB, 20 megapixels and 7000 pixels per side.');

            $media = null;
            try {
                $media = HomepageFounder::mediaOwner()->addMedia($path)->preservingOriginal()
                    ->usingFileName(Str::uuid().'.'.$types[$image[2]])
                    ->usingName('Homepage founder photo')->toMediaCollection(HomepageFounder::COLLECTION);
                if (! HomepageFounder::photo((int) $media->id)) {
                    throw new \RuntimeException('WebP conversion missing.');
                }

                foreach ([640, 1200, 1800] as $width) {
                    $dimensions = @getimagesize($media->getPath('founder-'.$width));
                    if (! $dimensions) {
                        throw new \RuntimeException('Invalid WebP conversion.');
                    }
                    $media->setCustomProperty('founder_width_'.$width, $dimensions[0]);
                }
                $media->save();

                $state['media_id'] = (int) $media->id;
                self::write($directory, $state);
            } catch (Throwable $exception) {
                $media?->delete();
                report($exception);
                abort(422, 'The photo could not be optimized. Try another image.');
            }
            File::delete($path);

            return response()->json(['media_id' => $state['media_id']]);
        });
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        return $this->forUser($request, function ($directory) use ($id) {
            $state = self::current($directory, $id);
            if ($state['media_id'] === null) {
                File::delete([$directory.'/image.part', $directory.'/state.json']);
            }

            return response()->json(['cancelled' => true]);
        });
    }

    public static function prune(): void
    {
        if (! is_dir(self::root())) {
            return;
        }

        foreach (File::directories(self::root()) as $directory) {
            self::locked($directory, function ($directory) {
                $state = self::read($directory);
                if (! $state || $state['expires'] < time()) {
                    File::delete([$directory.'/image.part', $directory.'/state.json']);
                }
            });
        }
    }
}
