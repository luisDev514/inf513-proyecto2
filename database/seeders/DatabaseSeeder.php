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
        $this->call([
            PostulanteRoleSeeder::class,
            TipoDocumentoCu3Seeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DatosDemostracionSeeder::class);
        }
    }
}
