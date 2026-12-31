<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\Fans\PostImageService;
use App\Services\SignatureFileService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DeleteAccountAction
{
    public function __construct(
        private readonly SignatureFileService $files,
        private readonly PostImageService $posts,
    ) {}

    /**
     * Delete an account for good, with its sessions, signatures and files
     *
     * @param  array{password?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function execute(User $user, array $data): void
    {
        if ($user->password_hash && ! Hash::check($data['password'] ?? '', $user->password_hash)) {
            throw ValidationException::withMessages([
                'password' => ['The password is incorrect.'],
            ]);
        }

        DB::transaction(function () use ($user): void {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            // The other tables follow through their foreign keys
            $user->forceDelete();
        });

        $this->files->deleteAllOf($user->id);
        $this->posts->deleteAllOf($user->id);
    }
}
