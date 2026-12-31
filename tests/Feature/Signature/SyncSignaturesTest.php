<?php

namespace Tests\Feature\Signature;

use App\Models\Signature;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SyncSignaturesTest extends TestCase
{
    use RefreshDatabase;

    private const PLACE = ['city' => 'Liège', 'country' => 'Belgique', 'latitude' => 50.6, 'longitude' => 5.5];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_a_second_phone_gets_back_exactly_what_the_first_one_sent(): void
    {
        $user = User::factory()->create();
        $image = UploadedFile::fake()->image('signed.jpg', 600, 800);
        $photo = UploadedFile::fake()->image('photo.jpg', 600, 800);
        $sent = [(string) $image->get(), (string) $photo->get()];

        $this->send($user, 'sig_1', ['image' => $image, 'photo' => $photo])->assertCreated();

        $signature = $this->actingWith($user)->getJson('/api/v1/signatures')
            ->assertOk()
            ->assertJsonPath('data.0.client_id', 'sig_1')
            ->assertJsonPath('data.0.drawing.paths', [[1, 2]])
            ->assertJsonPath('data.0.has_photo', true)
            ->json('data.0');

        $this->assertSame($sent[0], $this->get("/api/v1/signatures/{$signature['id']}/image")->assertOk()->streamedContent());
        $this->assertSame($sent[1], $this->get("/api/v1/signatures/{$signature['id']}/photo")->assertOk()->streamedContent());
    }

    public function test_sending_a_signature_twice_keeps_one_copy(): void
    {
        $user = User::factory()->create();

        $this->send($user, 'sig_1', ['name' => 'First'])->assertCreated();
        $this->send($user, 'sig_1', ['name' => 'Second'])->assertCreated();

        $this->assertSame(['Second'], Signature::pluck('name')->all());
        $this->assertCount(1, Storage::allFiles('signatures'));
    }

    public function test_a_deleted_signature_is_announced_and_does_not_come_back(): void
    {
        $user = User::factory()->create();
        $this->send($user, 'sig_1')->assertCreated();

        $this->actingWith($user)->deleteJson('/api/v1/signatures/sig_1')->assertOk();
        $this->send($user, 'sig_1');

        $this->actingWith($user)->getJson('/api/v1/signatures')
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('deleted_client_ids', ['sig_1']);
        $this->assertSame([], Storage::allFiles('signatures'));
    }

    public function test_nobody_reaches_the_signature_of_someone_else(): void
    {
        $owner = User::factory()->create();
        $id = $this->send($owner, 'sig_1')->json('data.id');
        $other = User::factory()->create();

        $this->actingWith($other);
        $this->getJson("/api/v1/signatures/{$id}")->assertNotFound();
        $this->getJson("/api/v1/signatures/{$id}/image")->assertNotFound();
        $this->getJson('/api/v1/signatures?user_id='.$owner->id)->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/signatures/{$id}", ['name' => 'Mine'])->assertNotFound();
        $this->deleteJson('/api/v1/signatures/sig_1')->assertNotFound();
        $this->send($other, 'sig_1')->assertCreated();

        $this->assertSame(1, $owner->signatures()->count());
    }

    public function test_files_are_closed_to_visitors(): void
    {
        $id = $this->send(User::factory()->create(), 'sig_1')->json('data.id');

        $this->flushHeaders()->getJson("/api/v1/signatures/{$id}/image")->assertUnauthorized();
    }

    public function test_only_the_city_and_the_country_of_the_place_are_kept(): void
    {
        $user = User::factory()->create();
        $drawing = json_encode(['paths' => [[1, 2]], 'location' => self::PLACE]);

        $id = $this->send($user, 'sig_1', ['drawing' => $drawing])
            ->assertJsonPath('data.drawing.location', ['city' => 'Liège', 'country' => 'Belgique'])
            ->json('data.id');

        $this->actingWith($user)->postJson("/api/v1/signatures/{$id}", ['drawing' => $drawing])
            ->assertOk()
            ->assertJsonPath('data.drawing.location', ['city' => 'Liège', 'country' => 'Belgique']);
    }

    public function test_the_positions_already_saved_are_removed_only_when_asked(): void
    {
        $id = $this->send(User::factory()->create(), 'sig_1')->json('data.id');
        $other = $this->send(User::factory()->create(), 'sig_2')->json('data.id');
        $drawing = json_encode(['paths' => [[1.5, 2]], 'edit' => (object) [], 'location' => self::PLACE]);
        DB::table('signatures')->where('id', $id)->update(['drawing' => $drawing, 'updated_at' => '2026-01-01 00:00:00']);
        $untouched = DB::table('signatures')->where('id', $other)->first();

        $this->artisan('signatures:forget-coordinates')->expectsOutputToContain('1 exact positions found');
        $this->assertJsonStringEqualsJsonString($drawing, DB::table('signatures')->where('id', $id)->value('drawing'));

        $this->artisan('signatures:forget-coordinates --force')->expectsOutputToContain('1 exact positions removed');
        $saved = DB::table('signatures')->where('id', $id)->first();
        $this->assertJsonStringEqualsJsonString(
            '{"paths":[[1.5,2]],"edit":{},"location":{"city":"Liège","country":"Belgique"}}',
            $saved->drawing
        );
        $this->assertStringStartsWith('2026-01-01 00:00:00', $saved->updated_at);
        $this->assertEquals($untouched, DB::table('signatures')->where('id', $other)->first());

        $this->artisan('signatures:forget-coordinates')->expectsOutputToContain('0 exact positions found');
    }

    private function actingWith(User $user): static
    {
        return $this->withToken(app(JwtService::class)->generateAccessToken($user));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function send(User $user, string $clientId, array $data = []): TestResponse
    {
        return $this->actingWith($user)->postJson('/api/v1/signatures', [
            'client_id' => $clientId,
            'drawing' => json_encode(['paths' => [[1, 2]]]),
            'image' => UploadedFile::fake()->image('signed.jpg', 60, 80),
            ...$data,
        ]);
    }
}
