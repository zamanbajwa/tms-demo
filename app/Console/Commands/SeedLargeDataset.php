<?php

namespace App\Console\Commands;

use Database\Seeders\LargeDatasetSeeder;
use Illuminate\Console\Command;

class SeedLargeDataset extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:seed-large 
                            {--keys=25000 : Number of translation keys to generate}
                            {--values=100000 : Number of translation values to generate}
                            {--attachments=75000 : Number of tag attachments to generate}
                            {--batch-size=1000 : Batch size for processing}
                            {--force : Force seeding even if data exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed the database with a large dataset for scalability testing';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🚀 Starting large dataset seeding for scalability testing...');
        
        // Check if data already exists
        if (!$this->option('force')) {
            $existingKeys = \App\Models\TranslationKey::count();
            if ($existingKeys > 100) {
                if (!$this->confirm('Database already contains translation data. Do you want to continue and add more data?')) {
                    $this->info('Seeding cancelled.');
                    return 0;
                }
            }
        }

        $startTime = microtime(true);

        try {
            // Create a custom seeder instance with configurable parameters
            $seeder = new LargeDatasetSeeder();
            $seeder->setCommand($this);
            
            // Set custom parameters if provided
            if ($this->option('keys') !== 25000) {
                $seeder->setTotalKeys((int) $this->option('keys'));
            }
            if ($this->option('values') !== 100000) {
                $seeder->setTotalValues((int) $this->option('values'));
            }
            if ($this->option('attachments') !== 75000) {
                $seeder->setTotalAttachments((int) $this->option('attachments'));
            }
            if ($this->option('batch-size') !== 1000) {
                $seeder->setBatchSize((int) $this->option('batch-size'));
            }

            $seeder->run();

            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);

            $this->info("✅ Large dataset seeding completed successfully in {$duration} seconds!");
            
            // Display final statistics
            $this->displayFinalStatistics();
            
            return 0;
        } catch (\Exception $e) {
            $this->error("❌ Error during seeding: " . $e->getMessage());
            $this->error("Stack trace: " . $e->getTraceAsString());
            return 1;
        }
    }

    /**
     * Display final statistics after seeding.
     */
    private function displayFinalStatistics(): void
    {
        $this->info('');
        $this->info('📊 Final Database Statistics:');
        $this->info('============================');
        $this->info('Locales: ' . \App\Models\Locale::count());
        $this->info('Translation Keys: ' . \App\Models\TranslationKey::count());
        $this->info('Translation Values: ' . \App\Models\TranslationValue::count());
        $this->info('Translation Tags: ' . \App\Models\TranslationTag::count());
        $this->info('Tag Attachments: ' . \Illuminate\Support\Facades\DB::table('translation_key_tag')->count());
        $this->info('============================');
        
        $this->info('');
        $this->info('🎯 Performance Testing Ready!');
        $this->info('You can now test the API endpoints with the large dataset:');
        $this->info('- GET /api/translations/en (public endpoint)');
        $this->info('- GET /api/translations/en?group=buttons');
        $this->info('- POST /api/auth/login (to get token)');
        $this->info('- GET /api/translations?key=button (search with token)');
    }
} 