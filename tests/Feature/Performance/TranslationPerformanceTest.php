<?php

namespace Tests\Feature\Performance;

use App\Models\User;
use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use App\Models\TranslationTag;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TranslationPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private AuthService $authService;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authService = app(AuthService::class);
        
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create API token
        $apiToken = $this->authService->createToken($this->user, 'Test Device');
        $this->token = $apiToken->getRawOriginal('token');

        // Seed basic data
        $this->seed(LocaleSeeder::class);
        $this->seed(TranslationTagSeeder::class);
    }

    public function test_translation_retrieval_performance(): void
    {
        // Create 1000 translation keys for performance testing
        $locale = Locale::where('code', 'en')->first();
        
        for ($i = 1; $i <= 1000; $i++) {
            $key = TranslationKey::create([
                'key' => "performance.test.{$i}",
                'group' => 'general',
                'is_active' => true,
            ]);

            TranslationValue::create([
                'translation_key_id' => $key->id,
                'locale_id' => $locale->id,
                'value' => "Value {$i}",
                'is_active' => true,
            ]);
        }

        // Test uncached performance
        $startTime = microtime(true);
        $response = $this->getJson('/api/translations/en');
        $endTime = microtime(true);

        $response->assertStatus(200);
        
        $uncachedDuration = ($endTime - $startTime) * 1000;
        $this->assertLessThan(2000, $uncachedDuration, "Uncached retrieval took {$uncachedDuration}ms, expected < 2000ms");

        // Test cached performance
        $startTime = microtime(true);
        $response = $this->getJson('/api/translations/en');
        $endTime = microtime(true);

        $response->assertStatus(200);
        
        $cachedDuration = ($endTime - $startTime) * 1000;
        $this->assertLessThan(100, $cachedDuration, "Cached retrieval took {$cachedDuration}ms, expected < 100ms");

        // Verify cache is working
        $this->assertTrue(Cache::has('translations_en'));
    }

    public function test_search_performance(): void
    {
        // Create 5000 translation keys for search performance testing
        $locale = Locale::where('code', 'en')->first();
        
        for ($i = 1; $i <= 5000; $i++) {
            $key = TranslationKey::create([
                'key' => "search.test.{$i}",
                'group' => 'general',
                'is_active' => true,
            ]);

            TranslationValue::create([
                'translation_key_id' => $key->id,
                'locale_id' => $locale->id,
                'value' => "Search value {$i}",
                'is_active' => true,
            ]);
        }

        // Test search by key performance
        $startTime = microtime(true);
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations?key=search');
        $endTime = microtime(true);

        $response->assertStatus(200);
        
        $searchDuration = ($endTime - $startTime) * 1000;
        $this->assertLessThan(1000, $searchDuration, "Search by key took {$searchDuration}ms, expected < 1000ms");

        // Test search by content performance
        $startTime = microtime(true);
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations?content=Search');
        $endTime = microtime(true);

        $response->assertStatus(200);
        
        $contentSearchDuration = ($endTime - $startTime) * 1000;
        $this->assertLessThan(1500, $contentSearchDuration, "Search by content took {$contentSearchDuration}ms, expected < 1500ms");
    }

    public function test_concurrent_access_performance(): void
    {
        // Create test data
        $locale = Locale::where('code', 'en')->first();
        $key = TranslationKey::create([
            'key' => 'concurrent.test',
            'group' => 'general',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key->id,
            'locale_id' => $locale->id,
            'value' => 'Concurrent value',
            'is_active' => true,
        ]);

        // Simulate 50 concurrent requests
        $startTime = microtime(true);
        $responses = [];
        
        for ($i = 0; $i < 50; $i++) {
            $responses[] = $this->getJson('/api/translations/en');
        }
        
        $endTime = microtime(true);

        // All responses should be successful
        foreach ($responses as $response) {
            $response->assertStatus(200);
        }

        $totalDuration = ($endTime - $startTime) * 1000;
        $averageDuration = $totalDuration / 50;
        
        $this->assertLessThan(5000, $totalDuration, "Total concurrent requests took {$totalDuration}ms, expected < 5000ms");
        $this->assertLessThan(100, $averageDuration, "Average request took {$averageDuration}ms, expected < 100ms");
    }

    public function test_cache_invalidation_performance(): void
    {
        // Create test data
        $locale = Locale::where('code', 'en')->first();
        $key = TranslationKey::create([
            'key' => 'cache.invalidation',
            'group' => 'general',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key->id,
            'locale_id' => $locale->id,
            'value' => 'Original value',
            'is_active' => true,
        ]);

        // Prime the cache
        $this->getJson('/api/translations/en');
        $this->assertTrue(Cache::has('translations_en'));

        // Test cache invalidation performance
        $startTime = microtime(true);
        
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/translations/{$key->id}", [
            'translations' => ['en' => 'Updated value'],
        ]);
        
        $endTime = microtime(true);

        $invalidationDuration = ($endTime - $startTime) * 1000;
        $this->assertLessThan(500, $invalidationDuration, "Cache invalidation took {$invalidationDuration}ms, expected < 500ms");

        // Verify cache was cleared
        $this->assertFalse(Cache::has('translations_en'));
    }

    public function test_authentication_performance(): void
    {
        // Test authentication performance
        $startTime = microtime(true);
        
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password',
            'device_name' => 'Performance Test',
        ]);
        
        $endTime = microtime(true);

        $response->assertStatus(200);
        
        $authDuration = ($endTime - $startTime) * 1000;
        $this->assertLessThan(500, $authDuration, "Authentication took {$authDuration}ms, expected < 500ms");
    }

    public function test_database_query_performance(): void
    {
        // Create 10000 translation keys to test database performance
        $locale = Locale::where('code', 'en')->first();
        
        for ($i = 1; $i <= 10000; $i++) {
            $key = TranslationKey::create([
                'key' => "db.test.{$i}",
                'group' => 'general',
                'is_active' => true,
            ]);

            TranslationValue::create([
                'translation_key_id' => $key->id,
                'locale_id' => $locale->id,
                'value' => "Database value {$i}",
                'is_active' => true,
            ]);
        }

        // Test database query performance
        $startTime = microtime(true);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations?key=db');
        
        $endTime = microtime(true);

        $response->assertStatus(200);
        
        $queryDuration = ($endTime - $startTime) * 1000;
        $this->assertLessThan(2000, $queryDuration, "Database query took {$queryDuration}ms, expected < 2000ms");
    }

    public function test_memory_usage_performance(): void
    {
        // Test memory usage with large dataset
        $initialMemory = memory_get_usage();
        
        // Create 5000 translation keys
        $locale = Locale::where('code', 'en')->first();
        
        for ($i = 1; $i <= 5000; $i++) {
            $key = TranslationKey::create([
                'key' => "memory.test.{$i}",
                'group' => 'general',
                'is_active' => true,
            ]);

            TranslationValue::create([
                'translation_key_id' => $key->id,
                'locale_id' => $locale->id,
                'value' => "Memory value {$i}",
                'is_active' => true,
            ]);
        }

        $memoryAfterCreation = memory_get_usage();
        $creationMemoryIncrease = $memoryAfterCreation - $initialMemory;

        // Test retrieval memory usage
        $response = $this->getJson('/api/translations/en');
        $response->assertStatus(200);

        $finalMemory = memory_get_usage();
        $totalMemoryIncrease = $finalMemory - $initialMemory;

        // Memory increase should be reasonable (less than 50MB)
        $this->assertLessThan(50 * 1024 * 1024, $totalMemoryIncrease, 
            "Memory usage increased by " . round($totalMemoryIncrease / 1024 / 1024, 2) . "MB, expected < 50MB");
    }

    public function test_response_size_performance(): void
    {
        // Create test data
        $locale = Locale::where('code', 'en')->first();
        
        for ($i = 1; $i <= 1000; $i++) {
            $key = TranslationKey::create([
                'key' => "size.test.{$i}",
                'group' => 'general',
                'is_active' => true,
            ]);

            TranslationValue::create([
                'translation_key_id' => $key->id,
                'locale_id' => $locale->id,
                'value' => str_repeat('A', 100), // 100 character value
                'is_active' => true,
            ]);
        }

        $response = $this->getJson('/api/translations/en');
        $response->assertStatus(200);

        $responseSize = strlen($response->getContent());
        
        // Response size should be reasonable (less than 1MB)
        $this->assertLessThan(1024 * 1024, $responseSize, 
            "Response size is " . round($responseSize / 1024, 2) . "KB, expected < 1MB");
    }
} 