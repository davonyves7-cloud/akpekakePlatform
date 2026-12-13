<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Données de PRODUCTION minimales : rôles, permissions, offres, canaux, compte admin. Aucune donnée de démonstration. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ReferenceSeeder::class, AdminSeeder::class]);
    }
}
