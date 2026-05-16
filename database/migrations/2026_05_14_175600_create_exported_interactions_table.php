<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_evaluations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('imported_chat_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('imported_student_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('evaluated_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('soft_skills_score');
            $table->unsignedTinyInteger('hard_skills_score');
            $table->unsignedTinyInteger('prompt_score');

            $table->longText('teacher_feedback');

            $table->timestamps();

            $table->unique('imported_chat_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_evaluations');
    }
};
