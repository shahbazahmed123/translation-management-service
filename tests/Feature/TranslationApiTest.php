<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationApiTest extends TestCase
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

    public function test_crud_flow_and_search(): void
    {
        $headers = $this->authHeaders();
        Tag::factory()->count(3)->create();

        // create
        $payload = [
            't_key' => 'dashboard.title',
            'locale' => 'en',
            'content' => 'Dashboard',
            'namespace' => 'dashboard',
            'group' => 'titles',
            'tags' => ['web','desktop']
        ];
        $res = $this->postJson('/api/translations', $payload, $headers);
        $res->assertCreated()->assertJsonFragment(['t_key' => 'dashboard.title']);
        $id = $res->json('id') ?? $res->json('data.id');

        // show
        $this->getJson('/api/translations/'.$id, $headers)->assertOk()->assertJsonFragment(['t_key' => 'dashboard.title']);

        // update
        $this->patchJson('/api/translations/'.$id, ['content' => 'Main Dashboard'], $headers)
            ->assertOk()->assertJsonFragment(['content' => 'Main Dashboard']);

        // search by key and tag
        $start = microtime(true);
        $this->getJson('/api/translations?key=dashboard.&tags=web', $headers)
            ->assertOk()
            ->assertJsonFragment(['t_key' => 'dashboard.title']);
        $duration = (microtime(true) - $start) * 1000;
        $this->assertLessThan(200, $duration, 'Search endpoint took too long');

        // delete
        $this->deleteJson('/api/translations/'.$id, [], $headers)->assertNoContent();
    }

    public function test_export_stream_performance(): void
    {
        $headers = $this->authHeaders();
        // Seed some data
        Translation::factory()->count(1000)->create(['locale' => 'en']);

        $start = microtime(true);
        $resp = $this->get('/api/export/en', $headers);
        $duration = (microtime(true) - $start) * 1000;
        $resp->assertOk();
        $this->assertLessThan(500, $duration, 'Export endpoint took too long');
    }
}
