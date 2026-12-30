<?php

namespace App\Actions\Signature;

use App\Models\Signature;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

class GetSignatureAction
{
    /**
     * Get a signature of this user, by its id or by the id its phone gave it
     *
     * @throws ModelNotFoundException
     */
    public function execute(string $userId, string $id): Signature
    {
        return Signature::where('user_id', $userId)
            ->where(Str::isUuid($id) ? 'id' : 'client_id', $id)
            ->firstOrFail();
    }
}
