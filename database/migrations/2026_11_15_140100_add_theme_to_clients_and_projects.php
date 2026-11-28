<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El proyecto manda; si no tiene, hereda el del cliente; si tampoco,
        // se usa el tema marcado como predeterminado.
        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('theme_id')->nullable()->after('logo_path')->constrained()->nullOnDelete();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('theme_id')->nullable()->after('subtitle')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('theme_id');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('theme_id');
        });
    }
};
