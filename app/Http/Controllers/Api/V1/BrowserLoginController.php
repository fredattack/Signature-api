<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\BrowserLoginAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\BrowserLoginRequest;
use App\Http\Resources\AuthResource;
use App\Services\BrowserLoginService;
use App\Services\FacebookService;
use App\Services\TiktokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BrowserLoginController extends Controller
{
    /** @var array<string, class-string<BrowserLoginService>> */
    public const PROVIDERS = [
        'facebook' => FacebookService::class,
        'tiktok' => TiktokService::class,
    ];

    /**
     * Send the browser of the phone to the provider
     */
    public function start(Request $request, string $provider): RedirectResponse
    {
        $service = $this->serviceOf($provider);
        abort_unless($service->isOpen(), 404);
        $challenge = $request->string('challenge')->toString();
        abort_unless(preg_match('/^[0-9a-f]{64}$/', $challenge) === 1, 400);

        return redirect()->away($service->authorizeUrl($challenge));
    }

    /**
     * Back from the provider: hand the answer over to the app
     */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        return redirect()->away($this->serviceOf($provider)->appUrl(
            $request->string('code')->toString(),
            $request->string('state')->toString()
        ));
    }

    /**
     * Authenticate with the answer of the provider
     */
    public function login(BrowserLoginRequest $request, BrowserLoginAction $action, string $provider): AuthResource
    {
        /** @var array{code: string, state: string, verifier: string} $validated */
        $validated = $request->validated();

        return new AuthResource($action->execute($this->serviceOf($provider), $validated));
    }

    private function serviceOf(string $provider): BrowserLoginService
    {
        return app(self::PROVIDERS[$provider] ?? abort(404));
    }
}
