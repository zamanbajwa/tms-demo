<?php

namespace Database\Seeders;

use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use App\Models\TranslationTag;
use Illuminate\Database\Seeder;

class SampleTranslationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locales = Locale::active()->get();
        $tags = TranslationTag::active()->get();

        $sampleTranslations = [
            [
                'key' => 'welcome.message',
                'description' => 'Welcome message for users',
                'group' => 'general',
                'translations' => [
                    'en' => 'Welcome to our application!',
                    'fr' => 'Bienvenue dans notre application !',
                    'es' => '¡Bienvenido a nuestra aplicación!',
                    'de' => 'Willkommen in unserer Anwendung!',
                ],
                'tags' => ['web', 'public'],
            ],
            [
                'key' => 'button.save',
                'description' => 'Save button text',
                'group' => 'buttons',
                'translations' => [
                    'en' => 'Save',
                    'fr' => 'Enregistrer',
                    'es' => 'Guardar',
                    'de' => 'Speichern',
                ],
                'tags' => ['web', 'mobile', 'admin'],
            ],
            [
                'key' => 'button.cancel',
                'description' => 'Cancel button text',
                'group' => 'buttons',
                'translations' => [
                    'en' => 'Cancel',
                    'fr' => 'Annuler',
                    'es' => 'Cancelar',
                    'de' => 'Abbrechen',
                ],
                'tags' => ['web', 'mobile', 'admin'],
            ],
            [
                'key' => 'error.not_found',
                'description' => 'Not found error message',
                'group' => 'errors',
                'translations' => [
                    'en' => 'The requested resource was not found.',
                    'fr' => 'La ressource demandée n\'a pas été trouvée.',
                    'es' => 'El recurso solicitado no se encontró.',
                    'de' => 'Die angeforderte Ressource wurde nicht gefunden.',
                ],
                'tags' => ['web', 'public'],
            ],
            [
                'key' => 'auth.login',
                'description' => 'Login page title',
                'group' => 'auth',
                'translations' => [
                    'en' => 'Login',
                    'fr' => 'Connexion',
                    'es' => 'Iniciar sesión',
                    'de' => 'Anmelden',
                ],
                'tags' => ['web', 'mobile', 'public'],
            ],
        ];

        foreach ($sampleTranslations as $translation) {
            $key = TranslationKey::updateOrCreate(
                ['key' => $translation['key']],
                [
                    'description' => $translation['description'],
                    'group' => $translation['group'],
                    'is_active' => true,
                ]
            );

            // Create translation values
            foreach ($translation['translations'] as $localeCode => $value) {
                $locale = $locales->where('code', $localeCode)->first();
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

            // Attach tags
            if (isset($translation['tags'])) {
                $tagIds = $tags->whereIn('name', $translation['tags'])->pluck('id');
                $key->tags()->sync($tagIds);
            }
        }
    }
} 