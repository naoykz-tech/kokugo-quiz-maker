<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_log_in_and_see_own_profile(): void
    {
        $user = User::factory()->create([
            'email' => 'teacher@example.com',
            'password' => 'secret-password',
        ]);

        $this->withHeader('Referer', 'http://localhost')
            ->postJson('/api/login', [
                'email' => 'teacher@example.com',
                'password' => 'secret-password',
            ])
            ->assertOk()
            ->assertJsonPath('data.email', 'teacher@example.com');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'teacher@example.com']);

        $this->withHeader('Referer', 'http://localhost')
            ->postJson('/api/login', [
                'email' => 'teacher@example.com',
                'password' => 'wrong-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_profile_requires_login(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_logged_in_teacher_can_see_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }
}
