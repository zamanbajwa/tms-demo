<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Locale extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    /**
     * Get the translation values for this locale.
     */
    public function translationValues(): HasMany
    {
        return $this->hasMany(TranslationValue::class);
    }

    /**
     * Scope to get only active locales.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get the default locale.
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }
} 