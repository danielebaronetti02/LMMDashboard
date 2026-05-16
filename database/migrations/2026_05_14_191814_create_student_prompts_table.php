<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_prompts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('imported_student_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('uploaded_database_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('source_type'); // file oppure text
            $table->string('original_filename')->nullable();
            $table->longText('prompt_text');

            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique('imported_student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_prompts');
    }
};
