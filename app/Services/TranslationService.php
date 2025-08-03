<?php

namespace App\Services;

use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use App\Models\TranslationTag;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class TranslationService
{
    /**
     * Get all translations for a specific locale with caching.
     */
    public function getTranslationsForLocale(string $localeCode, ?string $group = null): array
    {
        $cacheKey = "translations_{$localeCode}" . ($group ? "_{$group}" : '');
        
        return Cache::remember($cacheKey, 3600, function () use ($localeCode, $group) {
            $query = TranslationKey::active()
                ->with(['translationValues' => function ($query) use ($localeCode) {
                    $query->whereHas('locale', function ($q) use ($localeCode) {
                        $q->where('code', $localeCode)->where('is_active', true);
                    })->where('is_active', true);
                }]);

            if ($group) {
                $query->byGroup($group);
            }

            $translations = $query->get();

            $result = [];
            foreach ($translations as $key) {
                $value = $key->translationValues->first();
                if ($value) {
                    $result[$key->key] = $value->value;
                }
            }

            return $result;
        });
    }

    /**
     * Create a new translation key with values.
     */
    public function createTranslationKey(array $data): TranslationKey
    {
        return DB::transaction(function () use ($data) {
            $key = TranslationKey::create([
                'key' => $data['key'],
                'description' => $data['description'] ?? null,
                'group' => $data['group'] ?? 'general',
                'is_active' => $data['is_active'] ?? true,
            ]);

            // Create translation values for each locale
            if (isset($data['translations'])) {
                foreach ($data['translations'] as $localeCode => $value) {
                    $locale = Locale::where('code', $localeCode)->where('is_active', true)->first();
                    if ($locale) {
                        TranslationValue::create([
                            'translation_key_id' => $key->id,
                            'locale_id' => $locale->id,
                            'value' => $value,
                            'is_active' => true,
                        ]);
                    }
                }
            }

            // Attach tags if provided
            if (isset($data['tags']) && is_array($data['tags'])) {
                $tagIds = TranslationTag::whereIn('name', $data['tags'])
                    ->where('is_active', true)
                    ->pluck('id');
                $key->tags()->attach($tagIds);
            }

            $this->clearTranslationCache();
            return $key->load(['translationValues.locale', 'tags']);
        });
    }

    /**
     * Update a translation key.
     */
    public function updateTranslationKey(TranslationKey $key, array $data): TranslationKey
    {
        return DB::transaction(function () use ($key, $data) {
            $key->update([
                'description' => $data['description'] ?? $key->description,
                'group' => $data['group'] ?? $key->group,
                'is_active' => $data['is_active'] ?? $key->is_active,
            ]);

            // Update translation values
            if (isset($data['translations'])) {
                foreach ($data['translations'] as $localeCode => $value) {
                    $locale = Locale::where('code', $localeCode)->where('is_active', true)->first();
                    if ($locale) {
                        TranslationValue::updateOrCreate(
                            [
                                'translation_key_id' => $key->id,
                                'locale_id' => $locale->id,
                            ],
                            [
                                'value' => $value,
                                'is_active' => true,
                            ]
                        );
                    }
                }
            }

            // Update tags
            if (isset($data['tags'])) {
                $tagIds = TranslationTag::whereIn('name', $data['tags'])
                    ->where('is_active', true)
                    ->pluck('id');
                $key->tags()->sync($tagIds);
            }

            $this->clearTranslationCache();
            return $key->load(['translationValues.locale', 'tags']);
        });
    }

    /**
     * Search translations by various criteria.
     */
    public function searchTranslations(array $filters): Collection
    {
        $query = $this->buildSearchQuery($filters);
        return $query->get();
    }

    /**
     * Search translations with pagination.
     */
    public function searchTranslationsPaginated(array $filters, int $page = 1, int $perPage = 20): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = $this->buildSearchQuery($filters);
        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Build search query with filters.
     */
    private function buildSearchQuery(array $filters)
    {
        $query = TranslationKey::active()
            ->with(['translationValues.locale', 'tags']);

        // Global search across key, description, value, and tags
        if (!empty($filters['key']) || !empty($filters['search'])) {
            $searchTerm = $filters['key'] ?? $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                // Search in key
                $q->where('key', 'like', "%{$searchTerm}%")
                  // Search in description
                  ->orWhere('description', 'like', "%{$searchTerm}%")
                  // Search in translation values
                  ->orWhereHas('translationValues', function ($subQ) use ($searchTerm) {
                      $subQ->where('value', 'like', "%{$searchTerm}%");
                  })
                  // Search in tags
                  ->orWhereHas('tags', function ($subQ) use ($searchTerm) {
                      $subQ->where('name', 'like', "%{$searchTerm}%")->where('is_active', true);
                  });
            });
        }

        // Filter by group
        if (!empty($filters['group'])) {
            $query->byGroup($filters['group']);
        }

        // Filter by tags (specific tag filtering)
        if (!empty($filters['tags'])) {
            $tagNames = is_array($filters['tags']) ? $filters['tags'] : [$filters['tags']];
            $query->whereHas('tags', function ($q) use ($tagNames) {
                $q->whereIn('name', $tagNames)->where('is_active', true);
            });
        }

        // Filter by locale
        if (!empty($filters['locale'])) {
            $query->whereHas('translationValues', function ($q) use ($filters) {
                $q->byLocale($filters['locale']);
            });
        }

        return $query;
    }

    /**
     * Get all active locales.
     */
    public function getActiveLocales(): Collection
    {
        return Locale::active()->get();
    }

    /**
     * Get all active tags.
     */
    public function getActiveTags(): Collection
    {
        return TranslationTag::active()->get();
    }

    /**
     * Clear translation cache.
     */
    private function clearTranslationCache(): void
    {
        $locales = Locale::active()->pluck('code');
        foreach ($locales as $locale) {
            Cache::forget("translations_{$locale}");
            Cache::forget("translations_{$locale}_general");
        }
    }
} 