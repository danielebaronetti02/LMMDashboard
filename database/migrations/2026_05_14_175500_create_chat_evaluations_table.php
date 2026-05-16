<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exported_interactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('imported_chat_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('imported_message_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('selected_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['imported_message_id', 'selected_by']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exported_interactions');
    }
};
