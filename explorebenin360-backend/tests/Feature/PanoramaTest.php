<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use App\Services\MediaStorage\CloudinaryStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PanoramaTest extends TestCase
{
    use RefreshDatabase;

    private function image(int $width): UploadedFile
    {
        $chunk = fn ($type, $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $png = "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, 1, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress(str_repeat("\0", 1 + 3 * $width)))
            .$chunk('IEND', '');

        return UploadedFile::fake()->createWithContent('test.png', $png);
    }

    public function test_only_valid_panoramas_on_published_places_are_public(): void
    {
        Storage::fake('public');
        config(['media.provider' => 'local']);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $place = Place::factory()->create(['status' => 'draft']);
        $params = ['model_id' => $place->id, 'type' => 'panorama'];
        $this->actingAs(User::factory()->create())->postJson('/api/v1/media', $params + ['file' => $this->image(2)])->assertForbidden();
        $this->actingAs($admin)->postJson('/api/v1/media', $params + ['file' => $this->image(1)])->assertUnprocessable();
        $response = $this->postJson('/api/v1/media', $params + ['file' => $this->image(2)])
            ->assertCreated()->assertJsonPath('0.width', 2)->assertJsonPath('0.provider', 'local');
        Storage::disk('public')->assertExists($response->json('0.metadata_json.path'));
        $this->assertStringStartsWith(config('app.frontend_url').'/storage/', $response->json('0.url'));
        $this->getJson('/api/v1/panorama')->assertOk()->assertJsonPath('data', null);
        $place->update(['status' => 'published']);
        $this->getJson('/api/v1/panorama')->assertJsonPath('data.slug', $place->slug);
        $this->getJson('/api/v1/panorama?place_id='.$place->id)->assertJsonPath('data.url', $response->json('0.url'));
        $this->getJson('/api/v1/panorama?place_id=999')->assertJsonPath('data', null);
        $this->deleteJson('/api/v1/media/'.$response->json('0.id'))->assertOk();
        $this->getJson('/api/v1/panorama')->assertJsonPath('data', null);
    }

    public function test_cloudinary_signature_matches_transmitted_fields(): void
    {
        config(['media.cloudinary' => [
            'cloud_name' => 'example', 'api_key' => 'test', 'api_secret' => 'test-secret', 'folder' => 'test-folder',
        ]]);
        Http::preventStrayRequests();
        Http::fake(['https://api.cloudinary.com/v1_1/example/auto/upload' => Http::response([
            'secure_url' => 'https://res.cloudinary.com/example/image/upload/test.png', 'public_id' => 'test',
        ])]);
        $result = (new CloudinaryStorage())->upload($this->image(2));
        $this->assertSame('cloudinary', $result['provider']);
        Http::assertSent(function ($request) {
            $params = collect($request->data())->pluck('contents', 'name');
            $expected = sha1('folder=test-folder&timestamp='.$params['timestamp'].'test-secret');
            return $expected === $params['signature'] && $params['folder'] === 'test-folder';
        });
    }
}
