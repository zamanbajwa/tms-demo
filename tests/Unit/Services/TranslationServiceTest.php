<?php

namespace Tests\Unit\Services;

use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use App\Models\TranslationTag;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    use RefreshDatabase;

    private TranslationService $translationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->translationService = app(TranslationService::class);
        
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

        // Test getting translations
        $translations = $this->translationService->getTranslationsForLocale('en');

        $this->assertIsArray($translations);
        $this->assertArrayHasKey('test.message', $translations);
        $this->assertEquals('Hello World', $translations['test.message']);
    }

    public function test_get_translations_for_locale_with_group_filter(): void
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

        // Test getting translations with group filter
        $translations = $this->translationService->getTranslationsForLocale('en', 'buttons');

        $this->assertArrayHasKey('button.save', $translations);
        $this->assertArrayNotHasKey('welcome.message', $translations);
        $this->assertEquals('Save', $translations['button.save']);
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

        $translationKey = $this->translationService->createTranslationKey($data);

        $this->assertInstanceOf(TranslationKey::class, $translationKey);
        $this->assertEquals('new.message', $translationKey->key);
        $this->assertEquals('New test message', $translationKey->description);
        $this->assertEquals('general', $translationKey->group);
        $this->assertTrue($translationKey->is_active);

        // Check translation values were created
        $this->assertCount(2, $translationKey->translationValues);
        
        $enValue = $translationKey->translationValues->where('locale.code', 'en')->first();
        $frValue = $translationKey->translationValues->where('locale.code', 'fr')->first();
        
        $this->assertEquals('Hello', $enValue->value);
        $this->assertEquals('Bonjour', $frValue->value);

        // Check tags were attached
        $this->assertCount(2, $translationKey->tags);
        $tagNames = $translationKey->tags->pluck('name')->toArray();
        $this->assertContains('web', $tagNames);
        $this->assertContains('public', $tagNames);
    }

    public function test_update_translation_key(): void
    {
        // Create existing translation key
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

        $updatedKey = $this->translationService->updateTranslationKey($key, $updateData);

        $this->assertEquals('Updated description', $updatedKey->description);
        
        // Check translation values were updated
        $enValue = $updatedKey->translationValues->where('locale.code', 'en')->first();
        $frValue = $updatedKey->translationValues->where('locale.code', 'fr')->first();
        
        $this->assertEquals('Updated value', $enValue->value);
        $this->assertEquals('Valeur mise à jour', $frValue->value);

        // Check tags were updated
        $this->assertCount(2, $updatedKey->tags);
        $tagNames = $updatedKey->tags->pluck('name')->toArray();
        $this->assertContains('web', $tagNames);
        $this->assertContains('mobile', $tagNames);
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

        $results = $this->translationService->searchTranslations(['key' => 'welcome']);

        $this->assertCount(1, $results);
        $this->assertEquals('welcome.message', $results->first()->key);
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

        $results = $this->translationService->searchTranslations(['group' => 'buttons']);

        $this->assertCount(1, $results);
        $this->assertEquals('button.save', $results->first()->key);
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

        $results = $this->translationService->searchTranslations(['tags' => ['web']]);

        $this->assertCount(1, $results);
        $this->assertEquals('button.save', $results->first()->key);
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

        $results = $this->translationService->searchTranslations(['content' => 'Welcome']);

        $this->assertCount(1, $results);
        $this->assertEquals('welcome.message', $results->first()->key);
    }

    public function test_get_active_locales(): void
    {
        $locales = $this->translationService->getActiveLocales();

        $this->assertCount(4, $locales); // en, fr, es, de
        $this->assertTrue($locales->where('code', 'en')->first()->is_active);
        $this->assertTrue($locales->where('code', 'fr')->first()->is_active);
    }

    public function test_get_active_tags(): void
    {
        $tags = $this->translationService->getActiveTags();

        $this->assertCount(5, $tags); // mobile, desktop, web, admin, public
        $this->assertTrue($tags->where('name', 'web')->first()->is_active);
        $this->assertTrue($tags->where('name', 'mobile')->first()->is_active);
    }

    public function test_cache_invalidation_on_translation_creation(): void
    {
        // Prime the cache
        $this->translationService->getTranslationsForLocale('en');
        
        // Verify cache exists
        $this->assertTrue(Cache::has('translations_en'));

        // Create new translation
        $data = [
            'key' => 'cache.test',
            'translations' => ['en' => 'Cache test'],
        ];

        $this->translationService->createTranslationKey($data);

        // Verify cache was cleared
        $this->assertFalse(Cache::has('translations_en'));
    }

    public function test_cache_invalidation_on_translation_update(): void
    {
        // Create translation and prime cache
        $key = TranslationKey::create([
            'key' => 'cache.test',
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

        $this->translationService->getTranslationsForLocale('en');
        $this->assertTrue(Cache::has('translations_en'));

        // Update translation
        $this->translationService->updateTranslationKey($key, [
            'translations' => ['en' => 'Updated value'],
        ]);

        // Verify cache was cleared
        $this->assertFalse(Cache::has('translations_en'));
    }
} 