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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained()
                ->restrictOnDelete();
            $table->string('name', 100);
            $table->decimal('price', 8, 2);
            $table->string('photo_path')->nullable();
            $table->unsignedInteger('position')->default(0);
            // is_active: ativado/desativado permanentemente pelo Administrador (PRD §5.5).
            $table->boolean('is_active')->default(true);
            // is_available: disponível/esgotado, controlado pelo Operador em tempo real (PRD §4.4, §5.4).
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
