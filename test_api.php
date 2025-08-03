<?php

/**
 * Simple API Test Script
 * 
 * This script tests the Translation Management Service API endpoints.
 * Make sure the Laravel server is running: php artisan serve
 */

$baseUrl = 'http://localhost:8000/api';

echo "=== Translation Management Service API Test ===\n\n";

// Test 1: Get translations for English locale
echo "1. Testing GET /api/translations/en\n";
$response = file_get_contents($baseUrl . '/translations/en');
$data = json_decode($response, true);

if ($data) {
    echo "✅ Success: Retrieved " . count($data['translations']) . " translations\n";
    echo "   Sample translations: " . json_encode(array_slice($data['translations'], 0, 3, true)) . "\n\n";
} else {
    echo "❌ Failed to get translations\n\n";
}

// Test 2: Get translations by group
echo "2. Testing GET /api/translations/en?group=buttons\n";
$response = file_get_contents($baseUrl . '/translations/en?group=buttons');
$data = json_decode($response, true);

if ($data) {
    echo "✅ Success: Retrieved " . count($data['translations']) . " button translations\n";
    echo "   Button translations: " . json_encode($data['translations']) . "\n\n";
} else {
    echo "❌ Failed to get button translations\n\n";
}

// Test 3: Get locales
echo "3. Testing GET /api/translations/locales (requires auth)\n";
$context = stream_context_create([
    'http' => [
        'header' => "Authorization: Bearer test_token\n"
    ]
]);
$response = file_get_contents($baseUrl . '/translations/locales', false, $context);
$data = json_decode($response, true);

if ($data && isset($data['error'])) {
    echo "✅ Success: Authentication working (expected 401 for invalid token)\n";
    echo "   Response: " . $data['error'] . "\n\n";
} else {
    echo "❌ Unexpected response\n\n";
}

echo "=== Test Complete ===\n";
echo "To test authenticated endpoints, you need to:\n";
echo "1. Create a user in the database\n";
echo "2. Get an API token by calling POST /api/auth/login\n";
echo "3. Use the token in Authorization header\n\n";
echo "Example curl commands:\n";
echo "curl -X POST http://localhost:8000/api/auth/login \\\n";
echo "  -H 'Content-Type: application/json' \\\n";
echo "  -d '{\"email\":\"test@example.com\",\"password\":\"password\",\"device_name\":\"Test\"}'\n\n";
echo "curl -X GET http://localhost:8000/api/translations/locales \\\n";
echo "  -H 'Authorization: Bearer YOUR_TOKEN_HERE'\n"; 