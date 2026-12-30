<?php

namespace App\Actions\Signature;

use App\Models\Signature;
use App\Services\SignatureFileService;

class DeleteSignatureAction
{
    public function __construct(
        private readonly SignatureFileService $files
    ) {}

    /**
     * Delete a signature and its files
     *
     * The emptied row stays, to tell the other phones of the person.
     *
     * @return array{message: string}
     */
    public function execute(Signature $signature): array
    {
        $this->files->deleteFiles($signature);

        $signature->fill([
            'name' => null,
            'description' => null,
            'image_path' => null,
            'photo_path' => null,
            'drawing' => null,
        ]);
        $signature->delete();

        return [
            'message' => 'Signature deleted successfully.',
        ];
    }
}
