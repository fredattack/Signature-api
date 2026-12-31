<?php

namespace App\Services\Fans;

use App\Models\FanPost;
use App\Models\Signature;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;

class PostImageService
{
    private const WIDTH = 1080;

    private const HEIGHT = 1440;

    private const QUALITY = 82;

    /**
     * A smaller copy, drawn again: nothing of the phone nor of the place stays
     * in the file.
     *
     * @return array{image_path: string, image_width: int, image_height: int}
     *
     * @throws ValidationException
     */
    public function copy(Signature $signature): array
    {
        $original = $signature->image_path ? Storage::get($signature->image_path) : null;

        if ($original === null) {
            throw ValidationException::withMessages(['signature_id' => ['The picture is not saved yet.']]);
        }

        $image = (new ImageManager(new Driver))->read($original)->scaleDown(self::WIDTH, self::HEIGHT);
        $path = 'fans/'.$signature->user_id.'/'.Str::uuid().'.jpg';

        if (! Storage::put($path, (string) $image->toJpeg(self::QUALITY))) {
            throw new RuntimeException('The picture of the post could not be stored.');
        }

        return ['image_path' => $path, 'image_width' => $image->width(), 'image_height' => $image->height()];
    }

    public function delete(FanPost $post): void
    {
        Storage::delete($post->image_path);
    }

    public function deleteAllOf(string $userId): void
    {
        Storage::deleteDirectory('fans/'.$userId);
    }
}
