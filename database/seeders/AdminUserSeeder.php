<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@uniba.it'],
            [
                'name'              => 'Amministratore di Sistema',
                'password'          => Hash::make('PasswordSicura2026!'),
                'is_approved'       => true,

                // Forziamo esplicitamente il ruolo di amministratore
                'role'              => 'admin',
            ]
        );

        $this->command->info('✅ Utente Amministratore generato con successo!');
    }
}
