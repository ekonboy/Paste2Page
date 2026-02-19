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
        Schema::create('demos', function (Blueprint $table) {
            $table->id();
            $table->string('share_token', 64)->unique();
            $table->string('status', 20)->default('fallback');
            $table->string('lang', 10)->default('es-ES');
            $table->string('business_name')->nullable();
            $table->string('page_title')->nullable();
            $table->string('source_url')->nullable();
            $table->longText('raw_input')->nullable();
            $table->json('import_notes')->nullable();
            $table->json('structured_json');
            $table->json('manual_edits')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('demos');
    }
};
