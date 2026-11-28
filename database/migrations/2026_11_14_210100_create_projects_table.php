<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('type', 30)->default('manual');
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();
            $table->string('version', 20)->default('1.0');
            $table->string('output_filename')->nullable();
            $table->string('output_mode', 30)->default('autocontenido');
            $table->string('status', 30)->default('en_edicion');
            $table->json('settings')->nullable();
            $table->timestamps();

            // El slug identifica al proyecto dentro de su cliente.
            $table->unique(['client_id', 'slug']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
