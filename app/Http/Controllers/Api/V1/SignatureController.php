<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Signature\CreateSignatureAction;
use App\Actions\Signature\DeleteSignatureAction;
use App\Actions\Signature\GetSignatureAction;
use App\Actions\Signature\ListSignaturesAction;
use App\Actions\Signature\UpdateSignatureAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Signature\CreateSignatureRequest;
use App\Http\Requests\Signature\ListSignaturesRequest;
use App\Http\Requests\Signature\UpdateSignatureRequest;
use App\Http\Resources\SignatureResource;
use App\Models\Signature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SignatureController extends Controller
{
    /**
     * List the signatures of the authenticated user, and those they deleted
     */
    public function index(
        ListSignaturesRequest $request,
        ListSignaturesAction $action
    ): AnonymousResourceCollection {
        /** @var array{per_page?: int, search?: string} $validated */
        $validated = $request->validated();
        $userId = $this->userId($request);

        return SignatureResource::collection($action->execute($userId, $validated))->additional([
            'deleted_client_ids' => Signature::onlyTrashed()
                ->where('user_id', $userId)
                ->whereNotNull('client_id')
                ->pluck('client_id'),
        ]);
    }

    /**
     * Get a specific signature
     */
    public function show(Request $request, string $id, GetSignatureAction $find): SignatureResource
    {
        return new SignatureResource($find->execute($this->userId($request), $id));
    }

    /**
     * Send the signed image, or the photo alone, to its owner
     */
    public function file(Request $request, string $id, string $file, GetSignatureAction $find): StreamedResponse
    {
        $signature = $find->execute($this->userId($request), $id);
        $path = $file === 'photo' ? $signature->photo_path : $signature->image_path;

        abort_if(! $path || ! Storage::exists($path), 404);

        return Storage::response($path);
    }

    /**
     * Create a new signature
     */
    public function store(CreateSignatureRequest $request, CreateSignatureAction $action): JsonResponse
    {
        /** @var array{client_id?: string, name?: string|null, description?: string|null, drawing?: string|null, capture_date?: string|null, image: \Illuminate\Http\UploadedFile, photo?: \Illuminate\Http\UploadedFile|null} $validated */
        $validated = $request->validated();

        return (new SignatureResource($action->execute($this->userId($request), $validated)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update an existing signature
     */
    public function update(
        string $id,
        UpdateSignatureRequest $request,
        GetSignatureAction $find,
        UpdateSignatureAction $action
    ): SignatureResource {
        /** @var array{name?: string|null, description?: string|null, drawing?: string|null, image?: \Illuminate\Http\UploadedFile} $validated */
        $validated = $request->validated();

        return new SignatureResource(
            $action->execute($find->execute($this->userId($request), $id), $validated)
        );
    }

    /**
     * Delete a signature
     */
    public function destroy(
        Request $request,
        string $id,
        GetSignatureAction $find,
        DeleteSignatureAction $action
    ): JsonResponse {
        return response()->json(
            $action->execute($find->execute($this->userId($request), $id))
        );
    }

    private function userId(Request $request): string
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        return $user->id;
    }
}
