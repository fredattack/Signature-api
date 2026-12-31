<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class FacebookService extends BrowserLoginService
{
    public function provider(): string
    {
        return 'facebook';
    }

    /**
     * The address is not asked: Facebook does not say whether it was verified
     */
    protected function authorizeQuery(): array
    {
        return ['client_id' => $this->setting('key'), 'scope' => 'public_profile'];
    }

    /**
     * The code gives a token, and the token tells who the person is
     */
    protected function identify(string $code): ?string
    {
        // Sent in the body, so that the secret never shows in an address
        $response = Http::asForm()->timeout(10)->post($this->setting('token_url'), [
            'client_id' => $this->setting('key'),
            'client_secret' => $this->setting('secret'),
            'code' => $code,
            'redirect_uri' => $this->callbackUrl(),
        ]);
        $token = $response->successful() ? $this->textOrNull($response->json('access_token')) : null;

        if (! $token) {
            return null;
        }

        $person = Http::withToken($token)->timeout(10)->get($this->setting('person_url'), [
            'fields' => 'id',
            'appsecret_proof' => hash_hmac('sha256', $token, $this->setting('secret')),
        ]);

        return $person->successful() ? $this->textOrNull($person->json('id')) : null;
    }
}
