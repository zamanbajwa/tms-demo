<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use App\Models\TranslationTag;
use App\Models\ApiToken;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test user
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create API token
        $authService = app(AuthService::class);
        $apiToken = $authService->createToken($this->user, 'Test Device');
        $this->token = $apiToken->token;

        // Seed locales and tags
        $this->seed(LocaleSeeder::class);
        $this->seed(TranslationTagSeeder::class);
    }

    public function test_can_get_translations_for_locale(): void
    {
        // Create sample translation
        $key = TranslationKey::create([
            'key' => 'test.message',
            'description' => 'Test message',
            'group' => 'general',
            'is_active' => true,
        ]);

        $locale = Locale::where('code', 'en')->first();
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

    public function test_can_get_translations_by_group(): void
    {
        // Create sample translations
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

        $locale = Locale::where('code', 'en')->first();
        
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

    public function test_can_create_translation_key(): void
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
            'group' => 'general',
        ]);

        $this->assertDatabaseHas('translation_values', [
            'value' => 'Hello',
        ]);

        $this->assertDatabaseHas('translation_values', [
            'value' => 'Bonjour',
        ]);
    }

    public function test_can_update_translation_key(): void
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

    public function test_can_search_translations(): void
    {
        // Create sample translations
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

        $locale = Locale::where('code', 'en')->first();
        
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

    public function test_can_get_locales(): void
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
    }

    public function test_can_get_tags(): void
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
    }

    public function test_requires_authentication_for_protected_endpoints(): void
    {
        $response = $this->postJson('/api/translations', []);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthorized',
                'message' => 'API token is required',
            ]);
    }

    public function test_invalid_token_returns_unauthorized(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid_token',
        ])->getJson('/api/translations/locales');

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthorized',
                'message' => 'Invalid or expired API token',
            ]);
    }
} 