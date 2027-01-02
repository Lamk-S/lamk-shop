<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Crea, fuera de local y testing, solo el administrador definido en el entorno.
     * No modifica una cuenta que ya exista.
     */
    private function crearAdministradorInicial(): void
    {
        $email = config('lamkshop.admin_inicial.email');
        $password = (string) config('lamkshop.admin_inicial.password');

        if (! $email || mb_strlen($password) < 12) {
            $this->command?->warn(
                'No se creó ningún usuario. Defina ADMIN_EMAIL y ADMIN_PASSWORD (12 caracteres o más) en el .env.'
            );

            return;
        }

        $admin = User::withTrashed()->firstOrCreate(
            ['email' => $email],
            [
                'name' => config('lamkshop.admin_inicial.name') ?: 'Administrador',
                'password' => Hash::make($password),
                'estado' => 1,
            ]
        );

        if ($admin->wasRecentlyCreated) {
            $admin->assignRole('administrador');
        } else {
            $this->command?->warn("La cuenta {$email} ya existe: no se modificó.");
        }
    }

    public function run(): void
    {
        // Las cuentas demo usan una contraseña pública: solo existen en local y en pruebas.
        if (! app()->environment(['local', 'testing'])) {
            $this->crearAdministradorInicial();

            return;
        }

        $users = [
            [
                'name' => 'Melvin López',
                'email' => 'admin@lamksports.test',
                'role' => 'administrador',
            ],
            [
                'name' => 'Tafarel Martínez',
                'email' => 'vendedor@lamksports.test',
                'role' => 'vendedor',
            ],
            [
                'name' => 'Beatriz Castillo',
                'email' => 'cajero@lamksports.test',
                'role' => 'cajero',
            ],
            [
                'name' => 'Erson Rosas',
                'email' => 'almacen@lamksports.test',
                'role' => 'encargado_almacen',
            ],
        ];

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'estado' => 1,
                ]
            );

            $user->syncRoles([$data['role']]);
        }
    }
}