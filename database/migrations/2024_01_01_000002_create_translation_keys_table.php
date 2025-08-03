<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('translation_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // e.g., 'welcome.message', 'button.save'
            $table->text('description')->nullable(); // Description for context
            $table->string('group')->default('general'); // Group translations (e.g., 'auth', 'validation', 'general')
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index(['key', 'group']);
            $table->index(['is_active', 'group']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_keys');
    }
}; 