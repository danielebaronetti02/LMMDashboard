<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // updateOrCreate cerca l'utente tramite email. Se non esiste lo crea, se esiste lo aggiorna.
        User::updateOrCreate(
            ['email' => 'admin@uniba.it'],
            [
                'name'              => 'Amministratore di Sistema',
                'password'          => Hash::make('PasswordSicura2026!'), // Cambiala in produzione!
                'is_approved'       => true, // L'admin entra senza passare dalla Waiting Room

                // Se hai una colonna per il ruolo, decommenta la riga corrispondente alla tua struttura:
                // 'role'           => 'admin',
                // 'is_admin'       => true,
            ]
        );

        $this->command->info('✅ Utente Amministratore generato con successo!');
    }
}
