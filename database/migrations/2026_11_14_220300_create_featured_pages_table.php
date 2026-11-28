<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tareas frecuentes: los accesos rápidos del inicio de cada sección. */
    public function up(): void
    {
        Schema::create('featured_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['section_id', 'page_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('featured_pages');
    }
};
