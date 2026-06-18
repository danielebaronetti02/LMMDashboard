<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabella principale delle Sperimentazioni
        Schema::create('sperimentazioni', function (Blueprint $table) {
            $table->id();
            $table->string('titolo');
            $table->text('descrizione')->nullable();

            // L'ID del docente che ha creato la sperimentazione
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->timestamps();
        });

        // 2. Tabella Pivot per la CONDIVISIONE (Quale sperimentazione è condivisa con quale docente)
        Schema::create('sperimentazione_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sperimentazione_id')->constrained('sperimentazioni')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            // Evita che una sperimentazione venga condivisa due volte con lo stesso docente
            $table->unique(['sperimentazione_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sperimentazione_user');
        Schema::dropIfExists('sperimentazioni');
    }
};
