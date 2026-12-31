<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\OauthTiktokAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OauthTiktokRequest;
use App\Http\Resources\AuthResource;
use App\Services\TiktokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TiktokController extends Controller
{
    public function __construct(
        private readonly TiktokService $tiktok
    ) {}

    /**
     * Send the browser of the phone to TikTok
     */
    public function start(Request $request): RedirectResponse
    {
        abort_unless($this->tiktok->isOpen(), 404);
        $challenge = $request->string('challenge')->toString();
        abort_unless(preg_match('/^[0-9a-f]{64}$/', $challenge) === 1, 400);

        return redirect()->away($this->tiktok->authorizeUrl($challenge));
    }

    /**
     * Back from TikTok: hand the answer over to the app
     */
    public function callback(Request $request): RedirectResponse
    {
        return redirect()->away($this->tiktok->appUrl(
            $request->string('code')->toString(),
            $request->string('state')->toString()
        ));
    }

    /**
     * Authenticate with the answer of TikTok
     */
    public function login(OauthTiktokRequest $request, OauthTiktokAction $action): AuthResource
    {
        /** @var array{code: string, state: string, verifier: string} $validated */
        $validated = $request->validated();

        return new AuthResource($action->execute($validated));
    }
}
