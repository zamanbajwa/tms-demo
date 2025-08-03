<?php

namespace Database\Factories;

use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TranslationValue>
 */
class TranslationValueFactory extends Factory
{
    protected $model = TranslationValue::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $translationKey = TranslationKey::factory()->create();
        $locale = Locale::inRandomOrder()->first() ?? Locale::factory()->create();

        return [
            'translation_key_id' => $translationKey->id,
            'locale_id' => $locale->id,
            'value' => $this->generateTranslationValue($translationKey->key, $locale->code),
            'is_active' => $this->faker->boolean(95), // 95% active
        ];
    }

    /**
     * Generate realistic translation values based on key and locale.
     */
    private function generateTranslationValue(string $key, string $locale): string
    {
        $translations = [
            'en' => [
                'button' => ['Save', 'Cancel', 'Delete', 'Edit', 'Create', 'Update', 'Submit', 'Reset', 'Back', 'Next'],
                'message' => ['Welcome', 'Goodbye', 'Success', 'Error', 'Info', 'Warning', 'Loading', 'Complete'],
                'label' => ['Name', 'Email', 'Password', 'Confirm', 'Title', 'Description', 'Category', 'Status'],
                'error' => ['Required', 'Invalid', 'Not Found', 'Unauthorized', 'Forbidden', 'Server Error'],
                'title' => ['Page', 'Section', 'Modal', 'Form', 'List', 'Detail', 'Settings', 'Profile'],
                'validation' => ['Minimum Length', 'Maximum Length', 'Email Format', 'Password Strength', 'Unique Value'],
            ],
            'fr' => [
                'button' => ['Enregistrer', 'Annuler', 'Supprimer', 'Modifier', 'Créer', 'Mettre à jour', 'Soumettre', 'Réinitialiser', 'Retour', 'Suivant'],
                'message' => ['Bienvenue', 'Au revoir', 'Succès', 'Erreur', 'Info', 'Avertissement', 'Chargement', 'Terminé'],
                'label' => ['Nom', 'Email', 'Mot de passe', 'Confirmer', 'Titre', 'Description', 'Catégorie', 'Statut'],
                'error' => ['Requis', 'Invalide', 'Non trouvé', 'Non autorisé', 'Interdit', 'Erreur serveur'],
                'title' => ['Page', 'Section', 'Modal', 'Formulaire', 'Liste', 'Détail', 'Paramètres', 'Profil'],
                'validation' => ['Longueur minimale', 'Longueur maximale', 'Format email', 'Force du mot de passe', 'Valeur unique'],
            ],
            'es' => [
                'button' => ['Guardar', 'Cancelar', 'Eliminar', 'Editar', 'Crear', 'Actualizar', 'Enviar', 'Restablecer', 'Atrás', 'Siguiente'],
                'message' => ['Bienvenido', 'Adiós', 'Éxito', 'Error', 'Info', 'Advertencia', 'Cargando', 'Completado'],
                'label' => ['Nombre', 'Email', 'Contraseña', 'Confirmar', 'Título', 'Descripción', 'Categoría', 'Estado'],
                'error' => ['Requerido', 'Inválido', 'No encontrado', 'No autorizado', 'Prohibido', 'Error del servidor'],
                'title' => ['Página', 'Sección', 'Modal', 'Formulario', 'Lista', 'Detalle', 'Configuración', 'Perfil'],
                'validation' => ['Longitud mínima', 'Longitud máxima', 'Formato de email', 'Fortaleza de contraseña', 'Valor único'],
            ],
            'de' => [
                'button' => ['Speichern', 'Abbrechen', 'Löschen', 'Bearbeiten', 'Erstellen', 'Aktualisieren', 'Senden', 'Zurücksetzen', 'Zurück', 'Weiter'],
                'message' => ['Willkommen', 'Auf Wiedersehen', 'Erfolg', 'Fehler', 'Info', 'Warnung', 'Laden', 'Abgeschlossen'],
                'label' => ['Name', 'Email', 'Passwort', 'Bestätigen', 'Titel', 'Beschreibung', 'Kategorie', 'Status'],
                'error' => ['Erforderlich', 'Ungültig', 'Nicht gefunden', 'Nicht autorisiert', 'Verboten', 'Serverfehler'],
                'title' => ['Seite', 'Abschnitt', 'Modal', 'Formular', 'Liste', 'Detail', 'Einstellungen', 'Profil'],
                'validation' => ['Mindestlänge', 'Maximallänge', 'Email-Format', 'Passwortstärke', 'Eindeutiger Wert'],
            ],
        ];

        $localeTranslations = $translations[$locale] ?? $translations['en'];
        
        // Extract key type from the key (e.g., "button.save" -> "button")
        $keyParts = explode('.', $key);
        $keyType = $keyParts[1] ?? 'button';
        
        if (isset($localeTranslations[$keyType])) {
            return $this->faker->randomElement($localeTranslations[$keyType]);
        }

        // Fallback to generic text
        return $this->faker->sentence(3, 8);
    }

    /**
     * Indicate that the translation value is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Set a specific locale for the translation value.
     */
    public function forLocale(string $localeCode): static
    {
        return $this->state(function (array $attributes) use ($localeCode) {
            $locale = Locale::where('code', $localeCode)->first();
            return [
                'locale_id' => $locale?->id ?? Locale::factory()->create(['code' => $localeCode])->id,
            ];
        });
    }

    /**
     * Set a specific translation key for the translation value.
     */
    public function forTranslationKey(TranslationKey $translationKey): static
    {
        return $this->state(fn (array $attributes) => [
            'translation_key_id' => $translationKey->id,
        ]);
    }
} 