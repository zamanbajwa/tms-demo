<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TranslationTag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the translation keys that have this tag.
     */
    public function translationKeys(): BelongsToMany
    {
        return $this->belongsToMany(TranslationKey::class, 'translation_key_tag')
            ->withTimestamps();
    }

    /**
     * Scope to get only active tags.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to search by tag name.
     */
    public function scopeSearchByName($query, string $search)
    {
        return $query->where('name', 'like', "%{$search}%");
    }
} 