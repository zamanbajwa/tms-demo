<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Models\ApiToken;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authService = app(AuthService::class);
        
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_login_success(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password',
            'device_name' => 'Test Device',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'email',
                ],
                'token',
                'token_type',
                'expires_at',
            ]);

        $this->assertEquals('Bearer', $response->json('token_type'));
        $this->assertNotNull($response->json('token'));
    }

    public function test_login_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'wrong_password',
            'device_name' => 'Test Device',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_with_missing_fields(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            // Missing password and device_name
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password', 'device_name']);
    }

    public function test_login_with_invalid_email(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'invalid-email',
            'password' => 'password',
            'device_name' => 'Test Device',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_logout_success(): void
    {
        // Create a token for the user
        $token = $this->authService->createToken($this->user, 'Test Device');
        $rawToken = $token->getRawOriginal('token');

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken,
        ])->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Successfully logged out',
            ]);

        // Verify token was revoked
        $this->assertDatabaseMissing('api_tokens', ['id' => $token->id]);
    }

    public function test_logout_without_token(): void
    {
        $response = $this->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Successfully logged out',
            ]);
    }

    public function test_logout_with_invalid_token(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid_token',
        ])->postJson('/api/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Successfully logged out',
            ]);
    }

    public function test_me_success(): void
    {
        // Create a token for the user
        $token = $this->authService->createToken($this->user, 'Test Device');
        $rawToken = $token->getRawOriginal('token');

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken,
        ])->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'email',
                    'email_verified_at',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertEquals($this->user->id, $response->json('user.id'));
        $this->assertEquals($this->user->email, $response->json('user.email'));
    }

    public function test_me_without_token(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthorized',
                'message' => 'API token is required',
            ]);
    }

    public function test_me_with_invalid_token(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid_token',
        ])->getJson('/api/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthorized',
                'message' => 'Invalid or expired API token',
            ]);
    }

    public function test_me_with_expired_token(): void
    {
        // Create an expired token
        $token = $this->authService->createToken(
            $this->user,
            'Test Device',
            ['*'],
            now()->subDay() // Expired yesterday
        );
        $rawToken = $token->getRawOriginal('token');

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken,
        ])->getJson('/api/auth/me');

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthorized',
                'message' => 'Invalid or expired API token',
            ]);
    }

    public function test_token_expiration_handling(): void
    {
        // Create a token that expires in 1 second
        $token = $this->authService->createToken(
            $this->user,
            'Test Device',
            ['*'],
            now()->addSecond()
        );
        $rawToken = $token->getRawOriginal('token');

        // Test immediately (should work)
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken,
        ])->getJson('/api/auth/me');

        $response->assertStatus(200);

        // Wait for token to expire
        sleep(2);

        // Test after expiration (should fail)
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken,
        ])->getJson('/api/auth/me');

        $response->assertStatus(401);
    }

    public function test_multiple_tokens_for_same_user(): void
    {
        // Create multiple tokens for the same user
        $token1 = $this->authService->createToken($this->user, 'Device 1');
        $token2 = $this->authService->createToken($this->user, 'Device 2');
        $token3 = $this->authService->createToken($this->user, 'Device 3');

        $rawToken1 = $token1->getRawOriginal('token');
        $rawToken2 = $token2->getRawOriginal('token');
        $rawToken3 = $token3->getRawOriginal('token');

        // All tokens should work
        $response1 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken1,
        ])->getJson('/api/auth/me');

        $response2 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken2,
        ])->getJson('/api/auth/me');

        $response3 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken3,
        ])->getJson('/api/auth/me');

        $response1->assertStatus(200);
        $response2->assertStatus(200);
        $response3->assertStatus(200);

        // Verify all tokens exist in database
        $this->assertDatabaseHas('api_tokens', ['id' => $token1->id]);
        $this->assertDatabaseHas('api_tokens', ['id' => $token2->id]);
        $this->assertDatabaseHas('api_tokens', ['id' => $token3->id]);
    }

    public function test_token_last_used_tracking(): void
    {
        $token = $this->authService->createToken($this->user, 'Test Device');
        $rawToken = $token->getRawOriginal('token');

        $initialLastUsed = $token->last_used_at;

        // Make a request
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $rawToken,
        ])->getJson('/api/auth/me');

        // Refresh the token model
        $token->refresh();

        $this->assertNotNull($token->last_used_at);
        $this->assertNotEquals($initialLastUsed, $token->last_used_at);
    }
} 