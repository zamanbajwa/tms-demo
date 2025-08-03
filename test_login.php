<?php

require_once 'vendor/autoload.php';

use App\Models\User;
use App\Services\AuthService;

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Test login functionality
$authService = new AuthService();

// Get a user
$user = User::where('email', 'admin@example.com')->first();

if (!$user) {
    echo "User not found. Please run: php artisan db:seed\n";
    exit(1);
}

echo "Testing login functionality...\n";
echo "User: {$user->email}\n";

// Create a token
$tokenData = $authService->createToken($user, 'Test Device', ['*'], now()->addDays(30));

echo "Token created successfully!\n";
echo "Raw Token: " . substr($tokenData['rawToken'], 0, 20) . "...\n";

// Test token validation
$validatedToken = $authService->validateToken($tokenData['rawToken']);

if ($validatedToken) {
    echo "Token validation: SUCCESS\n";
    echo "User: {$validatedToken->user->email}\n";
} else {
    echo "Token validation: FAILED\n";
}

// Test getUserFromToken
$userFromToken = $authService->getUserFromToken($tokenData['rawToken']);

if ($userFromToken) {
    echo "getUserFromToken: SUCCESS\n";
    echo "User: {$userFromToken->email}\n";
} else {
    echo "getUserFromToken: FAILED\n";
}

echo "\nTest completed!\n"; 