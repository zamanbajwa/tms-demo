<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TranslationKey extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'description',
        'group',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the translation values for this key.
     */
    public function translationValues(): HasMany
    {
        return $this->hasMany(TranslationValue::class);
    }

    /**
     * Get the tags for this translation key.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(TranslationTag::class, 'translation_key_tag')
            ->withTimestamps();
    }

    /**
     * Scope to get only active keys.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by group.
     */
    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    /**
     * Scope to search by key.
     */
    public function scopeSearchByKey($query, string $search)
    {
        return $query->where('key', 'like', "%{$search}%");
    }

    /**
     * Get translation value for a specific locale.
     */
    public function getTranslationForLocale(string $localeCode): ?string
    {
        return $this->translationValues()
            ->whereHas('locale', function ($query) use ($localeCode) {
                $query->where('code', $localeCode)->where('is_active', true);
            })
            ->where('is_active', true)
            ->value('value');
    }
} 