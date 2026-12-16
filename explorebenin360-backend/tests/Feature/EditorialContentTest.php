<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Place;
use App\Models\User;
use Database\Seeders\BeninEditorialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EditorialContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_editorial_import_preserves_edits_and_requires_publication(): void
    {
        $this->seed(BeninEditorialSeeder::class);
        $this->assertSame(8, Place::where('status', 'draft')->count());
        $this->assertSame(3, Article::where('status', 'draft')->count());
        $this->assertDatabaseCount('users', 0);
        $place = Place::where('slug', 'place-singbodji-abomey')->firstOrFail();
        $this->assertEqualsWithDelta(7.1859722, $place->lat, 0.0000001);
        $this->assertEqualsWithDelta(1.9941944, $place->lng, 0.0000001);
        $this->assertStringContainsString('listesindicatives/6512/', $place->description);
        $article = Article::firstOrFail();
        $this->getJson('/api/v1/places/'.$place->slug)->assertNotFound();
        $this->getJson('/api/v1/articles/'.$article->slug)->assertNotFound();
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin)->patchJson('/api/v1/admin/places/'.$place->id, ['status' => 'published'])->assertOk();
        $this->patchJson('/api/v1/admin/articles/'.$article->id, ['status' => 'published'])->assertOk();
        $this->assertNotNull($article->fresh()->published_at);
        $place->update(['title' => 'Titre relu']);
        Place::where('slug', 'yaka-dassa-zoume')->firstOrFail()->delete();
        $this->seed(BeninEditorialSeeder::class);
        $this->assertDatabaseCount('places', 8);
        $this->assertDatabaseCount('articles', 3);
        $this->assertSame(7, Place::count());
        $this->getJson('/api/v1/places/'.$place->slug)->assertOk()->assertJsonPath('data.title', 'Titre relu');
        $this->getJson('/api/v1/articles/'.$article->slug)->assertOk()->assertJsonPath('data.status', 'published');
    }
}
