<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una fila por cada vez que el contenido de una página cambió de verdad.
        Schema::create('page_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('title');
            $table->string('summary')->nullable();
            $table->string('portal_path')->nullable();
            $table->string('tags')->nullable();
            $table->longText('body_md')->nullable();
            $table->string('status', 20);

            // Por qué se guardó: edición normal, restauración de otra versión…
            $table->string('motivo', 40)->default('edicion');

            $table->timestamp('created_at')->nullable();

            $table->index(['page_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_versions');
    }
};
