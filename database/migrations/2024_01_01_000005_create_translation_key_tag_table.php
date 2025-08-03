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
        Schema::create('translation_key_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('translation_key_id')->constrained('translation_keys')->onDelete('cascade');
            $table->foreignId('translation_tag_id')->constrained('translation_tags')->onDelete('cascade');
            $table->timestamps();
            
            // Ensure unique combination
            $table->unique(['translation_key_id', 'translation_tag_id']);
            $table->index(['translation_key_id']);
            $table->index(['translation_tag_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_key_tag');
    }
}; 