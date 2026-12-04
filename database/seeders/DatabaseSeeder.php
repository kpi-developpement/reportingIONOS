<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Compte de démonstration pour tester en local uniquement.
 * En production, les comptes arrivent du serveur interne (script de synchronisation) :
 * ne pas lancer ce seeder sur IONOS.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'utilisateur@reporting.local'],
            [
                'name' => 'Utilisateur',
                'password' => Hash::make('User@2026'),
                'role' => 'viewer',
                'is_active' => true,
                'can_kyntus' => true,
                'can_tesseo' => true,
            ]
        );
    }
}
