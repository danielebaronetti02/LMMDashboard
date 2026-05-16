<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_evaluations', function (Blueprint $table) {
            $table->unsignedTinyInteger('soft_skills_score')->nullable()->change();
            $table->unsignedTinyInteger('hard_skills_score')->nullable()->change();
            $table->unsignedTinyInteger('prompt_score')->nullable()->change();
            $table->longText('teacher_feedback')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('chat_evaluations', function (Blueprint $table) {
            $table->unsignedTinyInteger('soft_skills_score')->nullable(false)->change();
            $table->unsignedTinyInteger('hard_skills_score')->nullable(false)->change();
            $table->unsignedTinyInteger('prompt_score')->nullable(false)->change();
            $table->longText('teacher_feedback')->nullable(false)->change();
        });
    }
};
