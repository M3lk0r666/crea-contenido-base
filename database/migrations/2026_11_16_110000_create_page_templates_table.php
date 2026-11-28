<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El esqueleto con el que arranca una página, para no empezar en blanco.
        Schema::create('page_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();

            // Vacío = sirve para cualquier tipo de documento.
            $table->string('project_type', 30)->nullable();

            $table->longText('body_md');

            // La que se ofrece primero al crear una página.
            $table->boolean('is_default')->default(false);
            $table->unsignedInteger('position')->default(0);

            $table->timestamps();

            $table->index('project_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_templates');
    }
};
