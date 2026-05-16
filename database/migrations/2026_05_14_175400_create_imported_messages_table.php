<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imported_messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('imported_chat_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('external_message_id');
            $table->string('parent_external_message_id')->nullable();

            $table->string('role');
            $table->longText('content')->nullable();

            $table->timestamp('sent_at')->nullable();

            $table->integer('position')->default(0);
            $table->integer('token_estimate')->default(0);
            $table->boolean('has_question')->default(false);

            $table->timestamps();

            $table->unique(['imported_chat_id', 'external_message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imported_messages');
    }
};
