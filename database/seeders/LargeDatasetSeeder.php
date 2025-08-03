<?php

namespace Database\Seeders;

use App\Models\Locale;
use App\Models\TranslationKey;
use App\Models\TranslationValue;
use App\Models\TranslationTag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LargeDatasetSeeder extends Seeder
{
    private int $totalKeys = 25000;
    private int $totalValues = 100000;
    private int $totalAttachments = 75000;
    private int $batchSize = 1000;

    /**
     * Set the total number of translation keys to generate.
     */
    public function setTotalKeys(int $totalKeys): void
    {
        $this->totalKeys = $totalKeys;
    }

    /**
     * Set the total number of translation values to generate.
     */
    public function setTotalValues(int $totalValues): void
    {
        $this->totalValues = $totalValues;
    }

    /**
     * Set the total number of tag attachments to generate.
     */
    public function setTotalAttachments(int $totalAttachments): void
    {
        $this->totalAttachments = $totalAttachments;
    }

    /**
     * Set the batch size for processing.
     */
    public function setBatchSize(int $batchSize): void
    {
        $this->batchSize = $batchSize;
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Starting large dataset seeding...');
        
        // Ensure we have locales and tags
        $this->ensureLocalesAndTags();
        
        $startTime = microtime(true);
        
        // Generate translation keys in batches
        $this->generateTranslationKeys();
        
        // Generate translation values in batches
        $this->generateTranslationValues();
        
        // Attach tags to translation keys
        $this->attachTagsToKeys();
        
        $endTime = microtime(true);
        $duration = round($endTime - $startTime, 2);
        
        $this->command->info("Large dataset seeding completed in {$duration} seconds");
        $this->displayStatistics();
    }

    /**
     * Ensure locales and tags exist.
     */
    private function ensureLocalesAndTags(): void
    {
        $this->command->info('Ensuring locales and tags exist...');
        
        // Seed locales if they don't exist
        if (Locale::count() === 0) {
            $this->call(LocaleSeeder::class);
        }
        
        // Seed tags if they don't exist
        if (TranslationTag::count() === 0) {
            $this->call(TranslationTagSeeder::class);
        }
    }

    /**
     * Generate translation keys in batches.
     */
    private function generateTranslationKeys(): void
    {
        $this->command->info('Generating translation keys...');
        
        $batches = ceil($this->totalKeys / $this->batchSize);
        
        for ($batch = 0; $batch < $batches; $batch++) {
            $this->command->info("Processing batch " . ($batch + 1) . " of {$batches}");
            
            $keys = [];
            $currentBatchSize = min($this->batchSize, $this->totalKeys - ($batch * $this->batchSize));
            
            for ($i = 0; $i < $currentBatchSize; $i++) {
                $keys[] = TranslationKey::factory()->make()->toArray();
            }
            
            TranslationKey::insert($keys);
            
            // Show progress
            $progress = round((($batch + 1) / $batches) * 100, 1);
            $this->command->info("Progress: {$progress}%");
        }
    }

    /**
     * Generate translation values in batches.
     */
    private function generateTranslationValues(): void
    {
        $this->command->info('Generating translation values...');
        
        $locales = Locale::active()->get();
        $translationKeys = TranslationKey::active()->get();
        
        $batches = ceil($this->totalValues / $this->batchSize);
        
        for ($batch = 0; $batch < $batches; $batch++) {
            $this->command->info("Processing batch " . ($batch + 1) . " of {$batches}");
            
            $values = [];
            $currentBatchSize = min($this->batchSize, $this->totalValues - ($batch * $this->batchSize));
            
            for ($i = 0; $i < $currentBatchSize; $i++) {
                $translationKey = $translationKeys->random();
                $locale = $locales->random();
                
                $values[] = [
                    'translation_key_id' => $translationKey->id,
                    'locale_id' => $locale->id,
                    'value' => $this->generateRealisticTranslation($translationKey->key, $locale->code),
                    'is_active' => rand(1, 100) <= 95, // 95% active
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            
            TranslationValue::insert($values);
            
            // Show progress
            $progress = round((($batch + 1) / $batches) * 100, 1);
            $this->command->info("Progress: {$progress}%");
        }
    }

    /**
     * Attach tags to translation keys.
     */
    private function attachTagsToKeys(): void
    {
        $this->command->info('Attaching tags to translation keys...');
        
        $tags = TranslationTag::active()->get();
        $translationKeys = TranslationKey::active()->get();
        
        $batches = ceil($this->totalAttachments / $this->batchSize);
        
        for ($batch = 0; $batch < $batches; $batch++) {
            $this->command->info("Processing batch " . ($batch + 1) . " of {$batches}");
            
            $attachments = [];
            $currentBatchSize = min($this->batchSize, $this->totalAttachments - ($batch * $this->batchSize));
            
            for ($i = 0; $i < $currentBatchSize; $i++) {
                $translationKey = $translationKeys->random();
                $tag = $tags->random();
                
                $attachments[] = [
                    'translation_key_id' => $translationKey->id,
                    'translation_tag_id' => $tag->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            
            DB::table('translation_key_tag')->insert($attachments);
            
            // Show progress
            $progress = round((($batch + 1) / $batches) * 100, 1);
            $this->command->info("Progress: {$progress}%");
        }
    }

    /**
     * Generate realistic translation values.
     */
    private function generateRealisticTranslation(string $key, string $locale): string
    {
        $translations = [
            'en' => [
                'button' => ['Save', 'Cancel', 'Delete', 'Edit', 'Create', 'Update', 'Submit', 'Reset', 'Back', 'Next', 'Previous', 'Continue', 'Finish', 'Start', 'Stop'],
                'message' => ['Welcome', 'Goodbye', 'Success', 'Error', 'Info', 'Warning', 'Loading', 'Complete', 'Processing', 'Ready', 'Failed', 'Pending', 'Approved', 'Rejected'],
                'label' => ['Name', 'Email', 'Password', 'Confirm', 'Title', 'Description', 'Category', 'Status', 'Type', 'Size', 'Color', 'Date', 'Time', 'Location'],
                'error' => ['Required', 'Invalid', 'Not Found', 'Unauthorized', 'Forbidden', 'Server Error', 'Network Error', 'Timeout', 'Connection Failed', 'Access Denied'],
                'title' => ['Page', 'Section', 'Modal', 'Form', 'List', 'Detail', 'Settings', 'Profile', 'Dashboard', 'Reports', 'Analytics', 'Users', 'Products'],
                'validation' => ['Minimum Length', 'Maximum Length', 'Email Format', 'Password Strength', 'Unique Value', 'Required Field', 'Invalid Format', 'Must Match'],
            ],
            'fr' => [
                'button' => ['Enregistrer', 'Annuler', 'Supprimer', 'Modifier', 'Créer', 'Mettre à jour', 'Soumettre', 'Réinitialiser', 'Retour', 'Suivant', 'Précédent', 'Continuer', 'Terminer', 'Démarrer', 'Arrêter'],
                'message' => ['Bienvenue', 'Au revoir', 'Succès', 'Erreur', 'Info', 'Avertissement', 'Chargement', 'Terminé', 'Traitement', 'Prêt', 'Échec', 'En attente', 'Approuvé', 'Rejeté'],
                'label' => ['Nom', 'Email', 'Mot de passe', 'Confirmer', 'Titre', 'Description', 'Catégorie', 'Statut', 'Type', 'Taille', 'Couleur', 'Date', 'Heure', 'Emplacement'],
                'error' => ['Requis', 'Invalide', 'Non trouvé', 'Non autorisé', 'Interdit', 'Erreur serveur', 'Erreur réseau', 'Délai d\'attente', 'Échec de connexion', 'Accès refusé'],
                'title' => ['Page', 'Section', 'Modal', 'Formulaire', 'Liste', 'Détail', 'Paramètres', 'Profil', 'Tableau de bord', 'Rapports', 'Analyses', 'Utilisateurs', 'Produits'],
                'validation' => ['Longueur minimale', 'Longueur maximale', 'Format email', 'Force du mot de passe', 'Valeur unique', 'Champ requis', 'Format invalide', 'Doit correspondre'],
            ],
            'es' => [
                'button' => ['Guardar', 'Cancelar', 'Eliminar', 'Editar', 'Crear', 'Actualizar', 'Enviar', 'Restablecer', 'Atrás', 'Siguiente', 'Anterior', 'Continuar', 'Finalizar', 'Iniciar', 'Detener'],
                'message' => ['Bienvenido', 'Adiós', 'Éxito', 'Error', 'Info', 'Advertencia', 'Cargando', 'Completado', 'Procesando', 'Listo', 'Fallido', 'Pendiente', 'Aprobado', 'Rechazado'],
                'label' => ['Nombre', 'Email', 'Contraseña', 'Confirmar', 'Título', 'Descripción', 'Categoría', 'Estado', 'Tipo', 'Tamaño', 'Color', 'Fecha', 'Hora', 'Ubicación'],
                'error' => ['Requerido', 'Inválido', 'No encontrado', 'No autorizado', 'Prohibido', 'Error del servidor', 'Error de red', 'Tiempo agotado', 'Error de conexión', 'Acceso denegado'],
                'title' => ['Página', 'Sección', 'Modal', 'Formulario', 'Lista', 'Detalle', 'Configuración', 'Perfil', 'Panel', 'Reportes', 'Análisis', 'Usuarios', 'Productos'],
                'validation' => ['Longitud mínima', 'Longitud máxima', 'Formato de email', 'Fortaleza de contraseña', 'Valor único', 'Campo requerido', 'Formato inválido', 'Debe coincidir'],
            ],
            'de' => [
                'button' => ['Speichern', 'Abbrechen', 'Löschen', 'Bearbeiten', 'Erstellen', 'Aktualisieren', 'Senden', 'Zurücksetzen', 'Zurück', 'Weiter', 'Vorherige', 'Fortsetzen', 'Beenden', 'Starten', 'Stoppen'],
                'message' => ['Willkommen', 'Auf Wiedersehen', 'Erfolg', 'Fehler', 'Info', 'Warnung', 'Laden', 'Abgeschlossen', 'Verarbeitung', 'Bereit', 'Fehlgeschlagen', 'Ausstehend', 'Genehmigt', 'Abgelehnt'],
                'label' => ['Name', 'Email', 'Passwort', 'Bestätigen', 'Titel', 'Beschreibung', 'Kategorie', 'Status', 'Typ', 'Größe', 'Farbe', 'Datum', 'Zeit', 'Standort'],
                'error' => ['Erforderlich', 'Ungültig', 'Nicht gefunden', 'Nicht autorisiert', 'Verboten', 'Serverfehler', 'Netzwerkfehler', 'Zeitüberschreitung', 'Verbindungsfehler', 'Zugriff verweigert'],
                'title' => ['Seite', 'Abschnitt', 'Modal', 'Formular', 'Liste', 'Detail', 'Einstellungen', 'Profil', 'Dashboard', 'Berichte', 'Analysen', 'Benutzer', 'Produkte'],
                'validation' => ['Mindestlänge', 'Maximallänge', 'Email-Format', 'Passwortstärke', 'Eindeutiger Wert', 'Pflichtfeld', 'Ungültiges Format', 'Muss übereinstimmen'],
            ],
        ];

        $localeTranslations = $translations[$locale] ?? $translations['en'];
        
        // Extract key type from the key (e.g., "button.save" -> "button")
        $keyParts = explode('.', $key);
        $keyType = $keyParts[1] ?? 'button';
        
        if (isset($localeTranslations[$keyType])) {
            return $localeTranslations[$keyType][array_rand($localeTranslations[$keyType])];
        }

        // Fallback to generic text
        $genericTexts = [
            'en' => ['Text', 'Content', 'Data', 'Information', 'Details', 'Summary', 'Overview', 'Description'],
            'fr' => ['Texte', 'Contenu', 'Données', 'Information', 'Détails', 'Résumé', 'Aperçu', 'Description'],
            'es' => ['Texto', 'Contenido', 'Datos', 'Información', 'Detalles', 'Resumen', 'Vista general', 'Descripción'],
            'de' => ['Text', 'Inhalt', 'Daten', 'Information', 'Details', 'Zusammenfassung', 'Übersicht', 'Beschreibung'],
        ];

        $genericLocaleTexts = $genericTexts[$locale] ?? $genericTexts['en'];
        return $genericLocaleTexts[array_rand($genericLocaleTexts)];
    }

    /**
     * Display statistics after seeding.
     */
    private function displayStatistics(): void
    {
        $this->command->info('=== Database Statistics ===');
        $this->command->info('Locales: ' . Locale::count());
        $this->command->info('Translation Keys: ' . TranslationKey::count());
        $this->command->info('Translation Values: ' . TranslationValue::count());
        $this->command->info('Translation Tags: ' . TranslationTag::count());
        $this->command->info('Tag Attachments: ' . DB::table('translation_key_tag')->count());
        $this->command->info('========================');
    }
} 