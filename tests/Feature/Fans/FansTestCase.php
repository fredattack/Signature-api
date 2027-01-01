<?php

namespace Tests\Feature\Fans;

use App\Enums\Audience;
use App\Enums\PostStatus;
use App\Models\FanLink;
use App\Models\FanPost;
use App\Models\FanProfile;
use App\Models\Signature;
use App\Models\User;
use App\Services\JwtService;
use App\Support\StarName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class FansTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['fans.enabled' => true]);
    }

    protected function plusUser(): User
    {
        return User::factory()->create(['is_premium' => true, 'premium_expires_at' => now()->addYear()]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function fan(string $username, array $attributes = []): FanProfile
    {
        return FanProfile::create([
            'user_id' => $this->plusUser()->id,
            'username' => $username,
            'birth_date' => '1990-05-01',
            'invite_code' => Str::upper(Str::random(8)),
            'rules_version' => 1,
            ...$attributes,
        ]);
    }

    protected function minor(string $username): FanProfile
    {
        return $this->fan($username, [
            'birth_date' => today()->subYears(15),
            'audience' => Audience::Accepted,
            'is_searchable' => false,
        ]);
    }

    protected function signature(FanProfile $fan, string $clientId = 'selfie-1'): Signature
    {
        $path = 'signatures/'.$fan->user_id.'/'.$clientId.'.jpg';
        Storage::put($path, (string) UploadedFile::fake()->image('selfie.jpg', 1200, 1600)->getContent());

        return Signature::create(['user_id' => $fan->user_id, 'client_id' => $clientId, 'image_path' => $path]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function share(FanProfile $fan, string $star = 'Maya Bell', array $attributes = []): FanPost
    {
        $path = 'fans/'.$fan->user_id.'/'.Str::uuid().'.jpg';
        Storage::put($path, 'picture');

        return FanPost::create([
            'profile_id' => $fan->id,
            'signature_id' => $this->signature($fan, (string) Str::uuid())->id,
            'star_name' => $star,
            'star_key' => StarName::key($star),
            'city' => 'Liège',
            'image_path' => $path,
            'image_width' => 1080,
            'image_height' => 1440,
            'status' => PostStatus::Visible,
            'published_at' => now(),
            ...$attributes,
        ]);
    }

    protected function accept(FanProfile $owner, FanProfile $requester): void
    {
        FanLink::create(['owner_id' => $owner->id, 'requester_id' => $requester->id, 'accepted_at' => now()]);
    }

    protected function as(FanProfile $fan): static
    {
        return $this->withToken(app(JwtService::class)->generateAccessToken($fan->user));
    }

    /**
     * @return array<int, string>
     */
    protected function feedOf(FanProfile $fan): array
    {
        return $this->as($fan)->getJson('/api/v1/fans/posts')->assertOk()->json('data.*.id');
    }
}
