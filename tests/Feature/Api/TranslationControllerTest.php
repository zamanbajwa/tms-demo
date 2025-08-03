<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use App\Models\TranslationTag;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TranslationControllerTest extends TestCase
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

    public function test_get_translations_for_locale(): void
    {
        // Create test data
        $locale = Locale::where('code', 'en')->first();
        $key = TranslationKey::create([
            'key' => 'test.message',
            'description' => 'Test message',
            'group' => 'general',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key->id,
            'locale_id' => $locale->id,
            'value' => 'Hello World',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations/en');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'locale',
                'group',
                'translations',
                'timestamp',
            ])
            ->assertJson([
                'locale' => 'en',
                'translations' => [
                    'test.message' => 'Hello World',
                ],
            ]);
    }

    public function test_get_translations_with_group_filter(): void
    {
        // Create test data
        $locale = Locale::where('code', 'en')->first();
        
        $key1 = TranslationKey::create([
            'key' => 'button.save',
            'group' => 'buttons',
            'is_active' => true,
        ]);

        $key2 = TranslationKey::create([
            'key' => 'welcome.message',
            'group' => 'general',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key1->id,
            'locale_id' => $locale->id,
            'value' => 'Save',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key2->id,
            'locale_id' => $locale->id,
            'value' => 'Welcome',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations/en?group=buttons');

        $response->assertStatus(200)
            ->assertJson([
                'translations' => [
                    'button.save' => 'Save',
                ],
            ])
            ->assertJsonMissing([
                'translations' => [
                    'welcome.message' => 'Welcome',
                ],
            ]);
    }

    public function test_create_translation_key(): void
    {
        $data = [
            'key' => 'new.message',
            'description' => 'New test message',
            'group' => 'general',
            'translations' => [
                'en' => 'Hello',
                'fr' => 'Bonjour',
            ],
            'tags' => ['web', 'public'],
            'is_active' => true,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/translations', $data);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'key',
                    'description',
                    'group',
                    'is_active',
                    'translation_values',
                    'tags',
                ],
            ]);

        $this->assertDatabaseHas('translation_keys', [
            'key' => 'new.message',
            'description' => 'New test message',
        ]);

        $this->assertDatabaseHas('translation_values', [
            'value' => 'Hello',
        ]);

        $this->assertDatabaseHas('translation_values', [
            'value' => 'Bonjour',
        ]);
    }

    public function test_create_translation_key_with_validation_errors(): void
    {
        $data = [
            'key' => '', // Invalid: empty key
            'translations' => [], // Invalid: empty translations
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/translations', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['key', 'translations']);
    }

    public function test_create_translation_key_without_authentication(): void
    {
        $data = [
            'key' => 'new.message',
            'translations' => ['en' => 'Hello'],
        ];

        $response = $this->postJson('/api/translations', $data);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthorized',
                'message' => 'API token is required',
            ]);
    }

    public function test_update_translation_key(): void
    {
        // Create existing translation
        $key = TranslationKey::create([
            'key' => 'update.test',
            'description' => 'Original description',
            'group' => 'general',
            'is_active' => true,
        ]);

        $locale = Locale::where('code', 'en')->first();
        TranslationValue::create([
            'translation_key_id' => $key->id,
            'locale_id' => $locale->id,
            'value' => 'Original value',
            'is_active' => true,
        ]);

        $updateData = [
            'description' => 'Updated description',
            'translations' => [
                'en' => 'Updated value',
                'fr' => 'Valeur mise à jour',
            ],
            'tags' => ['web', 'mobile'],
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/translations/{$key->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Translation key updated successfully',
            ]);

        $this->assertDatabaseHas('translation_keys', [
            'id' => $key->id,
            'description' => 'Updated description',
        ]);

        $this->assertDatabaseHas('translation_values', [
            'translation_key_id' => $key->id,
            'value' => 'Updated value',
        ]);
    }

    public function test_update_nonexistent_translation_key(): void
    {
        $updateData = [
            'description' => 'Updated description',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson('/api/translations/999', $updateData);

        $response->assertStatus(404);
    }

    public function test_show_translation_key(): void
    {
        $key = TranslationKey::create([
            'key' => 'show.test',
            'description' => 'Test description',
            'group' => 'general',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/translations/{$key->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'key',
                    'description',
                    'group',
                    'is_active',
                    'translation_values',
                    'tags',
                ],
            ]);
    }

    public function test_delete_translation_key(): void
    {
        $key = TranslationKey::create([
            'key' => 'delete.test',
            'description' => 'Test description',
            'group' => 'general',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson("/api/translations/{$key->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Translation key deleted successfully',
            ]);

        $this->assertDatabaseMissing('translation_keys', ['id' => $key->id]);
    }

    public function test_search_translations_by_key(): void
    {
        // Create test data
        $key1 = TranslationKey::create([
            'key' => 'welcome.message',
            'group' => 'general',
            'is_active' => true,
        ]);

        $key2 = TranslationKey::create([
            'key' => 'button.save',
            'group' => 'buttons',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations?key=welcome');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'total',
            ])
            ->assertJson([
                'total' => 1,
            ]);
    }

    public function test_search_translations_by_group(): void
    {
        // Create test data
        $key1 = TranslationKey::create([
            'key' => 'button.save',
            'group' => 'buttons',
            'is_active' => true,
        ]);

        $key2 = TranslationKey::create([
            'key' => 'welcome.message',
            'group' => 'general',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations?group=buttons');

        $response->assertStatus(200)
            ->assertJson([
                'total' => 1,
            ]);
    }

    public function test_search_translations_by_tags(): void
    {
        // Create test data
        $key1 = TranslationKey::create([
            'key' => 'button.save',
            'group' => 'buttons',
            'is_active' => true,
        ]);

        $key2 = TranslationKey::create([
            'key' => 'welcome.message',
            'group' => 'general',
            'is_active' => true,
        ]);

        $webTag = TranslationTag::where('name', 'web')->first();
        $key1->tags()->attach($webTag->id);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations?tags[]=web');

        $response->assertStatus(200)
            ->assertJson([
                'total' => 1,
            ]);
    }

    public function test_search_translations_by_content(): void
    {
        // Create test data
        $locale = Locale::where('code', 'en')->first();
        
        $key1 = TranslationKey::create([
            'key' => 'welcome.message',
            'group' => 'general',
            'is_active' => true,
        ]);

        $key2 = TranslationKey::create([
            'key' => 'button.save',
            'group' => 'buttons',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key1->id,
            'locale_id' => $locale->id,
            'value' => 'Welcome message',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key2->id,
            'locale_id' => $locale->id,
            'value' => 'Save button',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations?content=Welcome');

        $response->assertStatus(200)
            ->assertJson([
                'total' => 1,
            ]);
    }

    public function test_get_locales(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations/locales');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'code',
                        'name',
                        'is_active',
                        'is_default',
                    ],
                ],
            ]);

        $this->assertCount(4, $response->json('data')); // en, fr, es, de
    }

    public function test_get_tags(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations/tags');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'description',
                        'is_active',
                    ],
                ],
            ]);

        $this->assertCount(5, $response->json('data')); // mobile, desktop, web, admin, public
    }

    public function test_cache_functionality(): void
    {
        // Create test data
        $locale = Locale::where('code', 'en')->first();
        $key = TranslationKey::create([
            'key' => 'cache.test',
            'group' => 'general',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key->id,
            'locale_id' => $locale->id,
            'value' => 'Cached value',
            'is_active' => true,
        ]);

        // First request - should populate cache
        $response1 = $this->getJson('/api/translations/en');
        $response1->assertStatus(200);

        // Verify cache exists
        $this->assertTrue(Cache::has('translations_en'));

        // Second request - should use cache
        $response2 = $this->getJson('/api/translations/en');
        $response2->assertStatus(200);

        // Both responses should be identical
        $this->assertEquals($response1->json(), $response2->json());
    }

    public function test_cache_invalidation_on_update(): void
    {
        // Create test data and prime cache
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

        // Update the translation
        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/translations/{$key->id}", [
            'translations' => ['en' => 'Updated value'],
        ]);

        // Cache should be cleared
        $this->assertFalse(Cache::has('translations_en'));
    }

    public function test_performance_with_large_dataset(): void
    {
        // Create 100 translation keys for performance testing
        $locale = Locale::where('code', 'en')->first();
        
        for ($i = 1; $i <= 100; $i++) {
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

        // Test performance of getting translations
        $startTime = microtime(true);
        $response = $this->getJson('/api/translations/en');
        $endTime = microtime(true);

        $response->assertStatus(200);
        
        $duration = ($endTime - $startTime) * 1000; // Convert to milliseconds
        $this->assertLessThan(500, $duration, "Translation retrieval took {$duration}ms, expected < 500ms");

        // Test performance of search
        $startTime = microtime(true);
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/translations?key=performance');
        $endTime = microtime(true);

        $response->assertStatus(200);
        
        $duration = ($endTime - $startTime) * 1000;
        $this->assertLessThan(1000, $duration, "Search took {$duration}ms, expected < 1000ms");
    }

    public function test_concurrent_requests(): void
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

        // Simulate concurrent requests
        $responses = [];
        for ($i = 0; $i < 10; $i++) {
            $responses[] = $this->getJson('/api/translations/en');
        }

        // All responses should be successful and identical
        foreach ($responses as $response) {
            $response->assertStatus(200);
        }

        $firstResponse = $responses[0]->json();
        foreach ($responses as $response) {
            $this->assertEquals($firstResponse, $response->json());
        }
    }
} 