<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_evaluations', function (Blueprint $table) {
            // 1. Sganciamo la chiave esterna passando l'array con il nome della colonna (Cross-DB Safe)
            $table->dropForeign(['imported_chat_id']);

            // 2. Rimuoviamo l'indice unico passando l'array
            $table->dropUnique(['imported_chat_id']);

            // 3. Ricreiamo la chiave esterna (per non perdere il collegamento in cascata)
            $table->foreign('imported_chat_id')
                  ->references('id')
                  ->on('imported_chats')
                  ->onDelete('cascade');

            // 4. Infine, creiamo la nuova regola: una singola valutazione per combinazione (Chat + Docente)
            $table->unique(['imported_chat_id', 'evaluated_by'], 'chat_eval_chat_user_unique');
        });
    }

    public function down(): void
    {
        Schema::table('chat_evaluations', function (Blueprint $table) {
            // Se volessimo tornare indietro, facciamo il giro al contrario (sempre con la sintassi ad array)
            $table->dropForeign(['imported_chat_id']);

            // Per rimuovere un indice composito, passiamo l'array delle colonne che lo componevano
            $table->dropUnique(['imported_chat_id', 'evaluated_by']);

            // Ripristiniamo l'indice unico originale
            $table->unique('imported_chat_id');

            // Ripristiniamo la chiave esterna
            $table->foreign('imported_chat_id')
                  ->references('id')
                  ->on('imported_chats')
                  ->onDelete('cascade');
        });
    }
};
