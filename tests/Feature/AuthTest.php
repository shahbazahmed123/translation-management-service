<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $start = microtime(true);
        $resp = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $duration = (microtime(true) - $start) * 1000; // ms

        $resp->assertOk()->assertJsonStructure(['token','user' => ['id','name','email']]);
        $this->assertLessThan(200, $duration, 'Auth endpoint took too long');
    }
}
