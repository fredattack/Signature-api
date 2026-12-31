<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TiktokService extends BrowserLoginService
{
    public function provider(): string
    {
        return 'tiktok';
    }

    protected function authorizeQuery(): array
    {
        return ['client_key' => $this->setting('key'), 'scope' => 'user.info.basic'];
    }

    protected function identify(string $code): ?string
    {
        $response = Http::asForm()->timeout(10)->post($this->setting('token_url'), [
            'client_key' => $this->setting('key'),
            'client_secret' => $this->setting('secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->callbackUrl(),
        ]);

        // TikTok can answer 200 with an error
        return $response->successful() ? $this->textOrNull($response->json('open_id')) : null;
    }
}
