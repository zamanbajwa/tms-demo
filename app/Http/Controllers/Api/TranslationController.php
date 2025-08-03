<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class TranslationController extends Controller
{
    public function __construct(
        private TranslationService $translationService
    ) {}

    /**
     * Get translations for a specific locale.
     */
    public function getTranslations(Request $request, string $locale): JsonResponse
    {
        $request->validate([
            'group' => 'nullable|string',
        ]);

        $group = $request->get('group');
        $translations = $this->translationService->getTranslationsForLocale($locale, $group);

        return response()->json([
            'locale' => $locale,
            'group' => $group,
            'translations' => $translations,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Create a new translation key.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'key' => 'required|string|unique:translation_keys,key',
            'description' => 'nullable|string',
            'group' => 'nullable|string|max:50',
            'translations' => 'required|array',
            'translations.*' => 'required|string',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'is_active' => 'boolean',
        ]);

        $translationKey = $this->translationService->createTranslationKey($request->all());

        return response()->json([
            'message' => 'Translation key created successfully',
            'data' => $translationKey,
        ], 201);
    }

    /**
     * Update a translation key.
     */
    public function update(Request $request, TranslationKey $translationKey): JsonResponse
    {
        $request->validate([
            'description' => 'nullable|string',
            'group' => 'nullable|string|max:50',
            'translations' => 'nullable|array',
            'translations.*' => 'string',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'is_active' => 'boolean',
        ]);

        $updatedKey = $this->translationService->updateTranslationKey($translationKey, $request->all());

        return response()->json([
            'message' => 'Translation key updated successfully',
            'data' => $updatedKey,
        ]);
    }

    /**
     * Show a specific translation key.
     */
    public function show(TranslationKey $translationKey): JsonResponse
    {
        $translationKey->load(['translationValues.locale', 'tags']);

        return response()->json([
            'data' => $translationKey,
        ]);
    }

    /**
     * Delete a translation key.
     */
    public function destroy(TranslationKey $translationKey): JsonResponse
    {
        $translationKey->delete();

        return response()->json([
            'message' => 'Translation key deleted successfully',
        ]);
    }

    /**
     * Search translations with pagination and filters.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'key' => 'nullable|string',
            'group' => 'nullable|string',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'content' => 'nullable|string',
            'locale' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
            'search' => 'nullable|string', // Global search across key, description, value, and tags
            'tag' => 'nullable|string', // Single tag filter
        ]);

        // Prepare filters
        $filters = $request->only(['key', 'group', 'tags', 'content', 'locale']);
        
        // Handle search parameter (global search)
        if ($request->filled('search')) {
            $filters['search'] = $request->search;
        }
        
        // Handle single tag parameter
        if ($request->filled('tag')) {
            $filters['tags'] = [$request->tag];
        }

        // Pagination parameters
        $page = $request->get('page', 1);
        $perPage = $request->get('per_page', 20);

        $results = $this->translationService->searchTranslationsPaginated($filters, $page, $perPage);

        return response()->json([
            'data' => $results->items(),
            'pagination' => [
                'current_page' => $results->currentPage(),
                'last_page' => $results->lastPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
                'from' => $results->firstItem(),
                'to' => $results->lastItem(),
            ],
            'filters' => $filters,
        ]);
    }

    /**
     * Get all active locales.
     */
    public function locales(): JsonResponse
    {
        $locales = $this->translationService->getActiveLocales();

        return response()->json([
            'data' => $locales,
        ]);
    }

    /**
     * Get all active tags.
     */
    public function tags(): JsonResponse
    {
        $tags = $this->translationService->getActiveTags();

        return response()->json([
            'data' => $tags,
        ]);
    }

    /**
     * Export translations for frontend applications.
     */
    public function export(Request $request): JsonResponse
    {
        $request->validate([
            'locale' => 'nullable|string|exists:locales,code',
        ]);

        if ($request->filled('locale')) {
            // Export for specific locale
            $locale = Locale::where('code', $request->locale)->where('is_active', true)->first();
            
            if (!$locale) {
                return response()->json([
                    'error' => 'Locale not found or inactive',
                ], 404);
            }

            $translations = TranslationValue::whereHas('translationKey', function ($query) {
                    $query->where('is_active', true);
                })
                ->where('locale_id', $locale->id)
                ->where('is_active', true)
                ->with('translationKey')
                ->get();

            $result = [];
            foreach ($translations as $translation) {
                $result[$translation->translationKey->key] = $translation->value;
            }

            return response()->json($result);
        }

        // Export all translations organized by locale
        $all = [];
        $translations = TranslationValue::whereHas('translationKey', function ($query) {
                $query->where('is_active', true);
            })
            ->whereHas('locale', function ($query) {
                $query->where('is_active', true);
            })
            ->where('is_active', true)
            ->with(['translationKey', 'locale'])
            ->get();

        foreach ($translations as $translation) {
            $localeCode = $translation->locale->code;
            $key = $translation->translationKey->key;
            
            if (!isset($all[$localeCode])) {
                $all[$localeCode] = [];
            }
            
            $all[$localeCode][$key] = $translation->value;
        }

        return response()->json($all);
    }
} 