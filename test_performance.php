<?php

/**
 * Performance Testing Script for Translation Management Service
 * 
 * This script tests the API performance with large datasets.
 * Make sure the Laravel server is running: php artisan serve
 */

$baseUrl = 'http://localhost:8000/api';

echo "=== Translation Management Service Performance Test ===\n\n";

// Test 1: Get translations for English locale (cached)
echo "1. Testing GET /api/translations/en (cached response)\n";
$startTime = microtime(true);
$response = file_get_contents($baseUrl . '/translations/en');
$endTime = microtime(true);
$duration = round(($endTime - $startTime) * 1000, 2);

$data = json_decode($response, true);
if ($data) {
    echo "✅ Success: Retrieved " . count($data['translations']) . " translations in {$duration}ms\n";
} else {
    echo "❌ Failed to get translations\n";
}

// Test 2: Get translations by group (cached)
echo "\n2. Testing GET /api/translations/en?group=buttons (cached response)\n";
$startTime = microtime(true);
$response = file_get_contents($baseUrl . '/translations/en?group=buttons');
$endTime = microtime(true);
$duration = round(($endTime - $startTime) * 1000, 2);

$data = json_decode($response, true);
if ($data) {
    echo "✅ Success: Retrieved " . count($data['translations']) . " button translations in {$duration}ms\n";
} else {
    echo "❌ Failed to get button translations\n";
}

// Test 3: Get translations by group (cached)
echo "\n3. Testing GET /api/translations/en?group=errors (cached response)\n";
$startTime = microtime(true);
$response = file_get_contents($baseUrl . '/translations/en?group=errors');
$endTime = microtime(true);
$duration = round(($endTime - $startTime) * 1000, 2);

$data = json_decode($response, true);
if ($data) {
    echo "✅ Success: Retrieved " . count($data['translations']) . " error translations in {$duration}ms\n";
} else {
    echo "❌ Failed to get error translations\n";
}

// Test 4: Get translations for French locale
echo "\n4. Testing GET /api/translations/fr (cached response)\n";
$startTime = microtime(true);
$response = file_get_contents($baseUrl . '/translations/fr');
$endTime = microtime(true);
$duration = round(($endTime - $startTime) * 1000, 2);

$data = json_decode($response, true);
if ($data) {
    echo "✅ Success: Retrieved " . count($data['translations']) . " French translations in {$duration}ms\n";
} else {
    echo "❌ Failed to get French translations\n";
}

// Test 5: Test authentication endpoint
echo "\n5. Testing POST /api/auth/login\n";
$startTime = microtime(true);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => json_encode([
            'email' => 'test@example.com',
            'password' => 'password',
            'device_name' => 'Performance Test'
        ])
    ]
]);

$response = file_get_contents($baseUrl . '/auth/login', false, $context);
$endTime = microtime(true);
$duration = round(($endTime - $startTime) * 1000, 2);

$data = json_decode($response, true);
if ($data && isset($data['token'])) {
    echo "✅ Success: Authentication completed in {$duration}ms\n";
    $token = $data['token'];
    
    // Test 6: Search translations with token
    echo "\n6. Testing GET /api/translations?key=button (with authentication)\n";
    $startTime = microtime(true);
    
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Authorization: Bearer {$token}\r\n"
        ]
    ]);
    
    $response = file_get_contents($baseUrl . '/translations?key=button', false, $context);
    $endTime = microtime(true);
    $duration = round(($endTime - $startTime) * 1000, 2);
    
    $data = json_decode($response, true);
    if ($data && isset($data['total'])) {
        echo "✅ Success: Found {$data['total']} translations matching 'button' in {$duration}ms\n";
    } else {
        echo "❌ Failed to search translations\n";
    }
    
    // Test 7: Get locales with token
    echo "\n7. Testing GET /api/translations/locales (with authentication)\n";
    $startTime = microtime(true);
    
    $response = file_get_contents($baseUrl . '/translations/locales', false, $context);
    $endTime = microtime(true);
    $duration = round(($endTime - $startTime) * 1000, 2);
    
    $data = json_decode($response, true);
    if ($data && isset($data['data'])) {
        echo "✅ Success: Retrieved " . count($data['data']) . " locales in {$duration}ms\n";
    } else {
        echo "❌ Failed to get locales\n";
    }
    
} else {
    echo "❌ Failed to authenticate\n";
}

echo "\n=== Performance Test Complete ===\n";
echo "Expected performance metrics:\n";
echo "- Cached responses: < 50ms\n";
echo "- Database queries: < 200ms\n";
echo "- Authentication: < 100ms\n";
echo "- Search operations: < 500ms\n\n";

echo "To run the large dataset seeder:\n";
echo "php artisan db:seed-large\n\n";
echo "To run with custom parameters:\n";
echo "php artisan db:seed-large --keys=50000 --values=200000 --attachments=150000\n"; 