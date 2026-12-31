<?php

namespace App\Actions\Signature;

use App\Models\Signature;
use App\Services\SignatureFileService;
use App\Support\Drawing;
use Illuminate\Http\UploadedFile;

class CreateSignatureAction
{
    public function __construct(
        private readonly SignatureFileService $files
    ) {}

    /**
     * Save a signature of the phone
     *
     * Sending the same client_id again replaces the first copy, so that a
     * phone can retry after a lost connection.
     *
     * @param  array{client_id?: string, name?: string|null, description?: string|null, drawing?: string|null, capture_date?: string|null, image: UploadedFile, photo?: UploadedFile|null}  $data
     */
    public function execute(string $userId, array $data): Signature
    {
        $clientId = $data['client_id'] ?? null;
        $signature = $clientId
            ? Signature::withTrashed()->firstOrNew(['user_id' => $userId, 'client_id' => $clientId])
            : new Signature(['user_id' => $userId]);

        // Deleted on another phone: a late copy must not bring it back
        if ($signature->trashed()) {
            return $signature;
        }

        $replaced = clone $signature;

        $signature->fill([
            ...$this->files->storeImage($data['image'], $userId),
            'photo_path' => isset($data['photo']) ? $this->files->store($data['photo'], $userId) : null,
            'name' => $data['name'] ?? null,
            'description' => $data['description'] ?? null,
            'drawing' => isset($data['drawing']) ? Drawing::fromPhone($data['drawing']) : null,
            'capture_date' => $data['capture_date'] ?? now(),
        ])->save();

        $this->files->deleteFiles($replaced);

        return $signature;
    }
}
