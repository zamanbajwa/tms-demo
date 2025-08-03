<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TranslationValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'translation_key_id',
        'locale_id',
        'value',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the translation key that owns this value.
     */
    public function translationKey(): BelongsTo
    {
        return $this->belongsTo(TranslationKey::class);
    }

    /**
     * Get the locale for this translation value.
     */
    public function locale(): BelongsTo
    {
        return $this->belongsTo(Locale::class);
    }

    /**
     * Scope to get only active values.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by locale.
     */
    public function scopeByLocale($query, string $localeCode)
    {
        return $query->whereHas('locale', function ($query) use ($localeCode) {
            $query->where('code', $localeCode)->where('is_active', true);
        });
    }

    /**
     * Scope to search by value content.
     */
    public function scopeSearchByValue($query, string $search)
    {
        return $query->where('value', 'like', "%{$search}%");
    }
} 