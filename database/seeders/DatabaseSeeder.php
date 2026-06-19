<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Richiama il seeder personalizzato per creare l'Amministratore
        $this->call([
            AdminUserSeeder::class,
        ]);

        // Se in futuro creerai altri seeder (es. per generare docenti finti o ruoli),
        // ti basterà aggiungerli qui sotto separati da una virgola!
    }
}
