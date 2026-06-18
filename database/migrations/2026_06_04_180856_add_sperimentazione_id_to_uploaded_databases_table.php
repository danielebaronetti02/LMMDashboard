<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('uploaded_databases', function (Blueprint $table) {
            // Collega il file alla sperimentazione
            $table->foreignId('sperimentazione_id')->nullable()->constrained('sperimentazioni')->cascadeOnDelete()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('uploaded_databases', function (Blueprint $table) {
            $table->dropForeign(['sperimentazione_id']);
            $table->dropColumn('sperimentazione_id');
        });
    }
};
