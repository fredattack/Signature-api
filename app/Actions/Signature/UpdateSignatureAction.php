<?php

namespace App\Actions\Signature;

use App\Models\Signature;
use App\Services\SignatureFileService;
use App\Support\Drawing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class UpdateSignatureAction
{
    public function __construct(
        private readonly SignatureFileService $files
    ) {}

    /**
     * Update an existing signature
     *
     * @param  array{name?: string|null, description?: string|null, drawing?: string|null, image?: UploadedFile}  $data
     */
    public function execute(Signature $signature, array $data): Signature
    {
        $changes = Arr::only($data, ['name', 'description']);

        if (isset($data['drawing'])) {
            $changes['drawing'] = Drawing::fromPhone($data['drawing']);
        }

        $previousImage = null;
        if (isset($data['image'])) {
            $previousImage = $signature->image_path;
            $changes += $this->files->storeImage($data['image'], $signature->user_id);
        }

        $signature->update($changes);

        if ($previousImage) {
            Storage::delete($previousImage);
        }

        return $signature;
    }
}
