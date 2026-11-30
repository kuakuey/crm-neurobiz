<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@neurobiz.local'],
            [
                'name' => 'Administración Neurobiz',
                'password' => Hash::make('password'),
                'role' => Role::Admin,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'colaborador@neurobiz.local'],
            [
                'name' => 'Colaborador Neurobiz',
                'password' => Hash::make('password'),
                'role' => Role::Colaborador,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'equipo@neurobiz.local'],
            [
                'name' => 'Equipo Neurobiz',
                'password' => Hash::make('password'),
                'role' => Role::Equipo,
                'email_verified_at' => now(),
            ]
        );

        // Mantener emails legacy apuntando a los nuevos roles.
        User::query()->where('email', 'comercial@neurobiz.local')->update([
            'role' => Role::Colaborador,
            'name' => 'Colaborador Neurobiz',
        ]);
        User::query()->where('email', 'direccion@neurobiz.local')->update([
            'role' => Role::Colaborador,
        ]);

        $this->call(CatalogSeeder::class);
    }
}
