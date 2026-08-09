<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabela singleton (PRD §5.7): sempre haverá exatamente um registro,
     * representando a identidade e configuração da vitrine da Fada Madrinha.
     */
    public function up(): void
    {
        Schema::create('vitrine_settings', function (Blueprint $table) {
            $table->id();
            $table->string('establishment_name', 100);
            $table->string('logo_path')->nullable();
            $table->string('cover_photo_path')->nullable();
            $table->string('welcome_message', 150)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vitrine_settings');
    }
};
