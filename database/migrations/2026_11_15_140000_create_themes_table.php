<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('themes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();

            // Dos colores bastan: los tonos suaves se calculan a partir de ellos.
            $table->string('primary_color', 7)->default('#2563EB');
            $table->string('accent_color', 7)->default('#A31F36');

            // Pilas del sistema: el documento no puede descargar tipografías.
            $table->string('font_stack', 30)->default('sistema');

            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('themes');
    }
};
