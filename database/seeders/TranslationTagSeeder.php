<?php

namespace Database\Seeders;

use App\Models\TranslationTag;
use Illuminate\Database\Seeder;

class TranslationTagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tags = [
            [
                'name' => 'mobile',
                'description' => 'Mobile application translations',
                'is_active' => true,
            ],
            [
                'name' => 'desktop',
                'description' => 'Desktop application translations',
                'is_active' => true,
            ],
            [
                'name' => 'web',
                'description' => 'Web application translations',
                'is_active' => true,
            ],
            [
                'name' => 'admin',
                'description' => 'Admin panel translations',
                'is_active' => true,
            ],
            [
                'name' => 'public',
                'description' => 'Public facing translations',
                'is_active' => true,
            ],
        ];

        foreach ($tags as $tag) {
            TranslationTag::updateOrCreate(
                ['name' => $tag['name']],
                $tag
            );
        }
    }
} 