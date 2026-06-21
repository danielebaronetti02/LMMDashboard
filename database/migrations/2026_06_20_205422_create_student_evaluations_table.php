<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('imported_student_id')->constrained('imported_students')->cascadeOnDelete();
            $table->foreignId('evaluated_by')->constrained('users')->cascadeOnDelete();

            // Il voto del prompt e la sua nota specifica
            $table->unsignedTinyInteger('prompt_score')->nullable();
            $table->text('prompt_feedback')->nullable();

            // Il "Super Lucchetto" generale dello studente
            $table->boolean('is_final')->default(false);
            $table->timestamps();

            // Un prof può avere una sola scheda riepilogativa per ogni studente
            $table->unique(['imported_student_id', 'evaluated_by']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_evaluations');
    }
};
