<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imported_chats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('uploaded_database_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('imported_student_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('external_chat_id');
            $table->string('title')->nullable();
            $table->string('model_name')->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            $table->integer('total_seconds')->default(0);
            $table->integer('total_student_interactions')->default(0);
            $table->integer('question_messages_count')->default(0);
            $table->integer('non_question_messages_count')->default(0);
            $table->integer('total_student_tokens')->default(0);
            $table->integer('total_tokens')->default(0);

            $table->string('evaluation_status')->default('non_valutata');

            $table->timestamps();

            $table->unique(['uploaded_database_id', 'external_chat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imported_chats');
    }
};
