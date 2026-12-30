<?php

namespace App\Services;

use App\Models\Signature;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Signature files live on the private disk and are only served to their owner.
 */
class SignatureFileService
{
    /**
     * Store the file as it was sent: the phone needs back exactly what it gave
     */
    public function store(UploadedFile $file, string $userId): string
    {
        $path = $file->store('signatures/'.$userId);

        if (! $path) {
            throw new RuntimeException('The signature file could not be stored.');
        }

        return $path;
    }

    /**
     * @return array{image_path: string, image_width: int|null, image_height: int|null, file_size: int, mime_type: string|null}
     */
    public function storeImage(UploadedFile $file, string $userId): array
    {
        $size = getimagesize($file->getPathname()) ?: [null, null];

        return [
            'image_path' => $this->store($file, $userId),
            'image_width' => $size[0],
            'image_height' => $size[1],
            'file_size' => (int) $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ];
    }

    public function deleteFiles(Signature $signature): void
    {
        Storage::delete(array_filter([$signature->image_path, $signature->photo_path]));
    }

    public function deleteAllOf(string $userId): void
    {
        Storage::deleteDirectory('signatures/'.$userId);
    }
}
