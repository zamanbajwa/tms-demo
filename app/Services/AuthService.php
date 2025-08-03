<?php

namespace App\Services;

use App\Models\User;
use App\Models\ApiToken;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Create a new API token for a user.
     */
    public function createToken(User $user, string $name, array $abilities = ['*'], ?string $expiresAt = null): array
    {
        $rawToken = Str::random(64);
        
        $apiToken = $user->apiTokens()->create([
            'name' => $name,
            'token' => Hash::make($rawToken),
            'abilities' => $abilities,
            'expires_at' => $expiresAt,
        ]);

        return [
            'apiToken' => $apiToken,
            'rawToken' => $rawToken,
        ];
    }

    /**
     * Validate an API token.
     */
    public function validateToken(string $token): ?ApiToken
    {
        $apiToken = ApiToken::valid()
            ->with('user')
            ->get()
            ->first(function ($apiToken) use ($token) {
                return Hash::check($token, $apiToken->token);
            });

        if ($apiToken && !$apiToken->isExpired()) {
            $apiToken->update(['last_used_at' => now()]);
            return $apiToken;
        }

        return null;
    }

    /**
     * Revoke an API token.
     */
    public function revokeToken(ApiToken $token): bool
    {
        return $token->delete();
    }

    /**
     * Revoke all tokens for a user.
     */
    public function revokeAllTokens(User $user): int
    {
        return $user->apiTokens()->delete();
    }

    /**
     * Get user from token.
     */
    public function getUserFromToken(string $token): ?User
    {
        $apiToken = $this->validateToken($token);
        return $apiToken?->user;
    }
} 