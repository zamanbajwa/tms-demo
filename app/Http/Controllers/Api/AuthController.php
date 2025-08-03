<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService
    ) {}

    /**
     * Login and get API token.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $tokenData = $this->authService->createToken(
            $user,
            $request->device_name ?? 'API Client',
            ['*'],
            now()->addDays(30)
        );

        return response()->json([
            'user' => $user,
            'token' => $tokenData['rawToken'],
            'token_type' => 'Bearer',
            'expires_at' => $tokenData['apiToken']->expires_at,
        ]);
    }

    /**
     * Logout and revoke token.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        
        if ($token) {
            $apiToken = $this->authService->validateToken($token);
            if ($apiToken) {
                $this->authService->revokeToken($apiToken);
            }
        }

        return response()->json([
            'message' => 'Successfully logged out'
        ]);
    }

    /**
     * Get current user.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user
        ]);
    }
} 