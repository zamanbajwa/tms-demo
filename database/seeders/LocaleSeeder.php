<?php

namespace Database\Seeders;

use App\Models\Locale;
use Illuminate\Database\Seeder;

class LocaleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locales = [
            [
                'code' => 'en',
                'name' => 'English',
                'is_active' => true,
                'is_default' => true,
            ],
            [
                'code' => 'fr',
                'name' => 'French',
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'code' => 'es',
                'name' => 'Spanish',
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'code' => 'de',
                'name' => 'German',
                'is_active' => true,
                'is_default' => false,
            ],
        ];

        foreach ($locales as $locale) {
            Locale::updateOrCreate(
                ['code' => $locale['code']],
                $locale
            );
        }
    }
} 