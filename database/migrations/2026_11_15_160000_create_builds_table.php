<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();

            // Quién la hizo. Si se da de baja esa persona, la construcción se queda.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('status', 20)->default('lista');
            $table->string('output_mode', 20);
            $table->string('filename');
            $table->string('disk_path')->nullable();
            $table->unsignedBigInteger('size')->default(0);

            $table->unsignedInteger('pages_count')->default(0);
            $table->unsignedInteger('images_count')->default(0);
            $table->unsignedInteger('attachments_count')->default(0);
            $table->boolean('compressed_images')->default(false);

            // Lo que se avisó al construir, para poder consultarlo después.
            $table->json('warnings')->nullable();
            $table->text('error')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);

            $table->timestamps();

            $table->index(['project_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builds');
    }
};
