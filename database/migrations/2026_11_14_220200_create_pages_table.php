<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Cada página es un procedimiento del documento. */
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('summary')->nullable();
            $table->string('portal_path')->nullable();
            $table->string('tags')->nullable();
            $table->longText('body_md')->nullable();
            $table->longText('body_html')->nullable();
            $table->string('status', 30)->default('borrador');
            $table->unsignedInteger('position')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('reviewed_at')->nullable();
            $table->timestamps();

            // El slug identifica a la página en los enlaces internos (#seccion/slug).
            $table->unique(['section_id', 'slug']);
            $table->index(['category_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
