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
        Schema::create('demo_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demo_id')->constrained()->cascadeOnDelete();
            $table->string('asset_id', 40);
            $table->string('role', 20)->nullable();
            $table->text('original_url')->nullable();
            $table->string('stored_path')->nullable();
            $table->string('alt')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['demo_id', 'asset_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('demo_assets');
    }
};
