<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Models\ApiToken;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authService = app(AuthService::class);
    }

    public function test_create_token(): void
    {
        $user = User::factory()->create();

        $token = $this->authService->createToken(
            $user,
            'Test Device',
            ['read', 'write'],
            now()->addDays(30)
        );

        $this->assertInstanceOf(ApiToken::class, $token);
        $this->assertEquals($user->id, $token->user_id);
        $this->assertEquals('Test Device', $token->name);
        $this->assertEquals(['read', 'write'], $token->abilities);
        $this->assertNotNull($token->expires_at);
        $this->assertFalse($token->isExpired());
    }

    public function test_create_token_with_default_abilities(): void
    {
        $user = User::factory()->create();

        $token = $this->authService->createToken($user, 'Test Device');

        $this->assertEquals(['*'], $token->abilities);
        $this->assertNull($token->expires_at);
    }

    public function test_validate_token(): void
    {
        $user = User::factory()->create();
        $token = $this->authService->createToken($user, 'Test Device');

        // Get the raw token value (we need to store it before hashing)
        $rawToken = $token->getRawOriginal('token');
        
        $validatedToken = $this->authService->validateToken($rawToken);

        $this->assertInstanceOf(ApiToken::class, $validatedToken);
        $this->assertEquals($token->id, $validatedToken->id);
        $this->assertNotNull($validatedToken->last_used_at);
    }

    public function test_validate_invalid_token(): void
    {
        $result = $this->authService->validateToken('invalid_token');

        $this->assertNull($result);
    }

    public function test_validate_expired_token(): void
    {
        $user = User::factory()->create();
        $token = $this->authService->createToken(
            $user,
            'Test Device',
            ['*'],
            now()->subDay() // Expired yesterday
        );

        $rawToken = $token->getRawOriginal('token');
        $result = $this->authService->validateToken($rawToken);

        $this->assertNull($result);
    }

    public function test_revoke_token(): void
    {
        $user = User::factory()->create();
        $token = $this->authService->createToken($user, 'Test Device');

        $result = $this->authService->revokeToken($token);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('api_tokens', ['id' => $token->id]);
    }

    public function test_revoke_all_tokens(): void
    {
        $user = User::factory()->create();
        
        // Create multiple tokens
        $token1 = $this->authService->createToken($user, 'Device 1');
        $token2 = $this->authService->createToken($user, 'Device 2');
        $token3 = $this->authService->createToken($user, 'Device 3');

        $count = $this->authService->revokeAllTokens($user);

        $this->assertEquals(3, $count);
        $this->assertDatabaseMissing('api_tokens', ['user_id' => $user->id]);
    }

    public function test_get_user_from_token(): void
    {
        $user = User::factory()->create();
        $token = $this->authService->createToken($user, 'Test Device');

        $rawToken = $token->getRawOriginal('token');
        $retrievedUser = $this->authService->getUserFromToken($rawToken);

        $this->assertInstanceOf(User::class, $retrievedUser);
        $this->assertEquals($user->id, $retrievedUser->id);
    }

    public function test_get_user_from_invalid_token(): void
    {
        $result = $this->authService->getUserFromToken('invalid_token');

        $this->assertNull($result);
    }

    public function test_token_can_perform_ability(): void
    {
        $user = User::factory()->create();
        $token = $this->authService->createToken($user, 'Test Device', ['read', 'write']);

        $this->assertTrue($token->can('read'));
        $this->assertTrue($token->can('write'));
        $this->assertFalse($token->can('delete'));
    }

    public function test_token_with_wildcard_ability(): void
    {
        $user = User::factory()->create();
        $token = $this->authService->createToken($user, 'Test Device', ['*']);

        $this->assertTrue($token->can('read'));
        $this->assertTrue($token->can('write'));
        $this->assertTrue($token->can('delete'));
        $this->assertTrue($token->can('any_ability'));
    }

    public function test_token_expiration(): void
    {
        $user = User::factory()->create();
        
        // Token with expiration
        $expiredToken = $this->authService->createToken(
            $user,
            'Expired Device',
            ['*'],
            now()->subDay()
        );

        // Token without expiration
        $permanentToken = $this->authService->createToken($user, 'Permanent Device');

        $this->assertTrue($expiredToken->isExpired());
        $this->assertFalse($permanentToken->isExpired());
    }

    public function test_token_last_used_tracking(): void
    {
        $user = User::factory()->create();
        $token = $this->authService->createToken($user, 'Test Device');

        $initialLastUsed = $token->last_used_at;

        // Simulate token usage
        $rawToken = $token->getRawOriginal('token');
        $this->authService->validateToken($rawToken);

        $token->refresh();
        $this->assertNotNull($token->last_used_at);
        $this->assertNotEquals($initialLastUsed, $token->last_used_at);
    }
} 