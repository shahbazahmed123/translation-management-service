<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationCrudValidationTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(): array
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);
        $token = $user->createToken('test')->plainTextToken;
        return ['Authorization' => 'Bearer ' . $token];
    }

    public function test_store_requires_unique_tkey_locale(): void
    {
        $headers = $this->authHeaders();
        Tag::factory()->create(['name' => 'web']);

        $payload = [
            't_key' => 'dashboard.title',
            'locale' => 'en',
            'content' => 'Dashboard: Title',
            'tags' => ['web']
        ];

        $this->postJson('/api/translations', $payload, $headers)->assertCreated();

        $this->postJson('/api/translations', $payload, $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['t_key']);
    }

    public function test_update_duplicate_pair_returns_422(): void
    {
        $headers = $this->authHeaders();
        $a = Translation::factory()->create(['t_key' => 'dashboard.title', 'locale' => 'en']);
        $b = Translation::factory()->create(['t_key' => 'dashboard.subtitle', 'locale' => 'en']);

        $this->patchJson("/api/translations/{$b->id}", [
            't_key' => 'dashboard.title',
            'locale' => 'en',
        ], $headers)->assertStatus(422);
    }

    public function test_update_without_tags_does_not_change_existing_tags(): void
    {
        $headers = $this->authHeaders();
        $t = Translation::factory()->create(['t_key' => 'dashboard.title', 'locale' => 'en']);
        $web = Tag::factory()->create(['name' => 'web']);
        $t->tags()->sync([$web->id]);

        $this->patchJson("/api/translations/{$t->id}", [
            'content' => 'Dashboard: Updated'
        ], $headers)->assertOk();

        $this->getJson("/api/translations/{$t->id}", $headers)
            ->assertOk()
            ->assertJsonFragment(['name' => 'web']);
    }

    public function test_update_with_tags_replaces_tags(): void
    {
        $headers = $this->authHeaders();
        $t = Translation::factory()->create(['t_key' => 'dashboard.title', 'locale' => 'en']);
        Tag::factory()->create(['name' => 'web']);
        Tag::factory()->create(['name' => 'desktop']);
        $t->tags()->sync([Tag::where('name','web')->first()->id]);

        $this->patchJson("/api/translations/{$t->id}", [
            'tags' => ['desktop']
        ], $headers)->assertOk();

        $this->getJson("/api/translations/{$t->id}", $headers)
            ->assertOk()
            ->assertJsonMissing(['name' => 'web'])
            ->assertJsonFragment(['name' => 'desktop']);
    }

    public function test_delete_then_show_returns_404(): void
    {
        $headers = $this->authHeaders();
        $t = Translation::factory()->create(['t_key' => 'dashboard.title', 'locale' => 'en']);

        $this->deleteJson("/api/translations/{$t->id}", [], $headers)->assertNoContent();
        $this->getJson("/api/translations/{$t->id}", $headers)->assertNotFound();
    }
}
