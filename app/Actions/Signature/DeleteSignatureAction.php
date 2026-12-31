<?php

namespace App\Actions\Signature;

use App\Actions\Fan\DeletePostAction;
use App\Models\FanPost;
use App\Models\Signature;
use App\Services\SignatureFileService;

class DeleteSignatureAction
{
    public function __construct(
        private readonly SignatureFileService $files,
        private readonly DeletePostAction $deletePost,
    ) {}

    /**
     * Delete a signature, its files, and what the other fans saw of it
     *
     * The emptied row stays, to tell the other phones of the person.
     *
     * @return array{message: string}
     */
    public function execute(Signature $signature): array
    {
        if ($post = FanPost::firstWhere('signature_id', $signature->id)) {
            $this->deletePost->execute($post);
        }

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
