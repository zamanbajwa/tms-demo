<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ApiTokenMiddleware
{
    public function __construct(
        private AuthService $authService
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'API token is required'
            ], SymfonyResponse::HTTP_UNAUTHORIZED);
        }

        $user = $this->authService->getUserFromToken($token);
        if (!$user) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Invalid or expired API token'
            ], SymfonyResponse::HTTP_UNAUTHORIZED);
        }

        // Add user to request for use in controllers
        $request->merge(['user' => $user]);

        return $next($request);
    }
} 