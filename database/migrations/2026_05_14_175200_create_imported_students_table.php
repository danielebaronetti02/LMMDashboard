<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imported_students', function (Blueprint $table) {
            $table->id();

            $table->foreignId('uploaded_database_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('external_user_id');
            $table->string('anonymous_id');
            $table->string('name')->nullable();
            $table->string('email')->nullable();

            $table->timestamps();

            $table->unique(['uploaded_database_id', 'external_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imported_students');
    }
};
