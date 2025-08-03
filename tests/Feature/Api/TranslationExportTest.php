<?php

namespace Tests\Feature\Api;

use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed basic data
        $this->seed(LocaleSeeder::class);
        $this->seed(TranslationTagSeeder::class);
    }

    public function test_export_all_translations(): void
    {
        // Create test data
        $enLocale = Locale::where('code', 'en')->first();
        $frLocale = Locale::where('code', 'fr')->first();
        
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

        // Create translations for both locales
        TranslationValue::create([
            'translation_key_id' => $key1->id,
            'locale_id' => $enLocale->id,
            'value' => 'Welcome',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key1->id,
            'locale_id' => $frLocale->id,
            'value' => 'Bienvenue',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key2->id,
            'locale_id' => $enLocale->id,
            'value' => 'Save',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key2->id,
            'locale_id' => $frLocale->id,
            'value' => 'Enregistrer',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations/export');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'en' => [
                    'welcome.message',
                    'button.save',
                ],
                'fr' => [
                    'welcome.message',
                    'button.save',
                ],
            ])
            ->assertJson([
                'en' => [
                    'welcome.message' => 'Welcome',
                    'button.save' => 'Save',
                ],
                'fr' => [
                    'welcome.message' => 'Bienvenue',
                    'button.save' => 'Enregistrer',
                ],
            ]);
    }

    public function test_export_specific_locale(): void
    {
        // Create test data
        $enLocale = Locale::where('code', 'en')->first();
        $frLocale = Locale::where('code', 'fr')->first();
        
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

        // Create translations for both locales
        TranslationValue::create([
            'translation_key_id' => $key1->id,
            'locale_id' => $enLocale->id,
            'value' => 'Welcome',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key1->id,
            'locale_id' => $frLocale->id,
            'value' => 'Bienvenue',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key2->id,
            'locale_id' => $enLocale->id,
            'value' => 'Save',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key2->id,
            'locale_id' => $frLocale->id,
            'value' => 'Enregistrer',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations/export?locale=en');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'welcome.message',
                'button.save',
            ])
            ->assertJson([
                'welcome.message' => 'Welcome',
                'button.save' => 'Save',
            ])
            ->assertJsonMissing([
                'welcome.message' => 'Bienvenue',
                'button.save' => 'Enregistrer',
            ]);
    }

    public function test_export_nonexistent_locale(): void
    {
        $response = $this->getJson('/api/translations/export?locale=xx');

        $response->assertStatus(404)
            ->assertJson([
                'error' => 'Locale not found or inactive',
            ]);
    }

    public function test_export_inactive_locale(): void
    {
        // Create an inactive locale
        $inactiveLocale = Locale::create([
            'code' => 'xx',
            'name' => 'Test Language',
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/translations/export?locale=xx');

        $response->assertStatus(404)
            ->assertJson([
                'error' => 'Locale not found or inactive',
            ]);
    }

    public function test_export_only_active_translations(): void
    {
        // Create test data
        $enLocale = Locale::where('code', 'en')->first();
        
        $activeKey = TranslationKey::create([
            'key' => 'active.message',
            'group' => 'general',
            'is_active' => true,
        ]);

        $inactiveKey = TranslationKey::create([
            'key' => 'inactive.message',
            'group' => 'general',
            'is_active' => false,
        ]);

        // Create active translation
        TranslationValue::create([
            'translation_key_id' => $activeKey->id,
            'locale_id' => $enLocale->id,
            'value' => 'Active message',
            'is_active' => true,
        ]);

        // Create inactive translation
        TranslationValue::create([
            'translation_key_id' => $inactiveKey->id,
            'locale_id' => $enLocale->id,
            'value' => 'Inactive message',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/translations/export?locale=en');

        $response->assertStatus(200)
            ->assertJson([
                'active.message' => 'Active message',
            ])
            ->assertJsonMissing([
                'inactive.message' => 'Inactive message',
            ]);
    }

    public function test_export_only_active_translation_values(): void
    {
        // Create test data
        $enLocale = Locale::where('code', 'en')->first();
        
        $key = TranslationKey::create([
            'key' => 'test.message',
            'group' => 'general',
            'is_active' => true,
        ]);

        // Create active translation value
        TranslationValue::create([
            'translation_key_id' => $key->id,
            'locale_id' => $enLocale->id,
            'value' => 'Active value',
            'is_active' => true,
        ]);

        // Create inactive translation value
        TranslationValue::create([
            'translation_key_id' => $key->id,
            'locale_id' => $enLocale->id,
            'value' => 'Inactive value',
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/translations/export?locale=en');

        $response->assertStatus(200)
            ->assertJson([
                'test.message' => 'Active value',
            ])
            ->assertJsonMissing([
                'test.message' => 'Inactive value',
            ]);
    }

    public function test_export_performance_with_large_dataset(): void
    {
        // Create 1000 translation keys for performance testing
        $enLocale = Locale::where('code', 'en')->first();
        
        for ($i = 1; $i <= 1000; $i++) {
            $key = TranslationKey::create([
                'key' => "performance.test.{$i}",
                'group' => 'general',
                'is_active' => true,
            ]);

            TranslationValue::create([
                'translation_key_id' => $key->id,
                'locale_id' => $enLocale->id,
                'value' => "Value {$i}",
                'is_active' => true,
            ]);
        }

        $startTime = microtime(true);
        $response = $this->getJson('/api/translations/export?locale=en');
        $endTime = microtime(true);

        $response->assertStatus(200);
        
        $duration = ($endTime - $startTime) * 1000;
        $this->assertLessThan(2000, $duration, "Export took {$duration}ms, expected < 2000ms");

        // Verify response structure
        $data = $response->json();
        $this->assertCount(1000, $data);
        $this->assertArrayHasKey('performance.test.1', $data);
        $this->assertArrayHasKey('performance.test.1000', $data);
    }

    public function test_export_response_structure(): void
    {
        // Create test data
        $enLocale = Locale::where('code', 'en')->first();
        $frLocale = Locale::where('code', 'fr')->first();
        
        $key = TranslationKey::create([
            'key' => 'test.message',
            'group' => 'general',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key->id,
            'locale_id' => $enLocale->id,
            'value' => 'English message',
            'is_active' => true,
        ]);

        TranslationValue::create([
            'translation_key_id' => $key->id,
            'locale_id' => $frLocale->id,
            'value' => 'French message',
            'is_active' => true,
        ]);

        // Test export all
        $response = $this->getJson('/api/translations/export');
        $response->assertStatus(200);

        $data = $response->json();
        $this->assertIsArray($data);
        $this->assertArrayHasKey('en', $data);
        $this->assertArrayHasKey('fr', $data);
        $this->assertArrayHasKey('test.message', $data['en']);
        $this->assertArrayHasKey('test.message', $data['fr']);

        // Test export specific locale
        $response = $this->getJson('/api/translations/export?locale=en');
        $response->assertStatus(200);

        $data = $response->json();
        $this->assertIsArray($data);
        $this->assertArrayHasKey('test.message', $data);
        $this->assertEquals('English message', $data['test.message']);
    }
} 