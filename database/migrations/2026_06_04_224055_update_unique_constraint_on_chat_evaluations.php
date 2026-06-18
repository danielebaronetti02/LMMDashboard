<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_evaluations', function (Blueprint $table) {
            // 1. Dobbiamo prima sganciare la chiave esterna che tiene bloccato l'indice.
            // Il nome della foreign key di solito è: {tabella}_{colonna}_foreign
            $table->dropForeign('chat_evaluations_imported_chat_id_foreign');

            // 2. ORA possiamo rimuovere l'indice unico senza che MySQL si lamenti!
            $table->dropUnique('chat_evaluations_imported_chat_id_unique');

            // 3. Ricreiamo la chiave esterna (per non perdere il collegamento)
            // Se avevi cascade on delete prima, questo lo ripristina
            $table->foreign('imported_chat_id')
                  ->references('id')
                  ->on('imported_chats')
                  ->onDelete('cascade');

            // 4. Infine, creiamo la nuova regola: una valutazione per (Chat + Docente)
            $table->unique(['imported_chat_id', 'evaluated_by'], 'chat_eval_chat_user_unique');
        });
    }

    public function down(): void
    {
        Schema::table('chat_evaluations', function (Blueprint $table) {
            // Se volessimo tornare indietro, facciamo il giro al contrario
            $table->dropForeign('chat_evaluations_imported_chat_id_foreign');
            $table->dropUnique('chat_eval_chat_user_unique');

            $table->unique('imported_chat_id');

            $table->foreign('imported_chat_id')
                  ->references('id')
                  ->on('imported_chats')
                  ->onDelete('cascade');
        });
    }
};
