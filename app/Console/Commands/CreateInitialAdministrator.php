<?php

namespace App\Console\Commands;

use App\Models\Empleado;
use App\Models\Role;
use App\Models\User;
use App\Support\PrincipalRestaurantTeam;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateInitialAdministrator extends Command
{
    protected $signature = 'restaurante:crear-administrador
        {--name= : Nombre del administrador}
        {--email= : Email unico del administrador}
        {--username= : Usuario unico opcional}
        {--password= : Password inicial fuerte; si se omite se solicita en secreto}';

    protected $description = 'Crea un administrador real, con password segura y membresia al restaurante principal.';

    public function handle(): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Nombre'));
        $email = (string) ($this->option('email') ?: $this->ask('Email'));
        $username = $this->option('username') ?: null;
        $password = (string) ($this->option('password') ?: $this->secret('Password'));

        $data = compact('name', 'email', 'username', 'password');
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'username' => ['nullable', 'string', 'max:80', 'unique:users,username'],
            'password' => ['required', 'not_in:password,1234,admin,administrador', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = Role::query()->where('codigo', 'ADMINISTRADOR')->first();
        if (! $role) {
            $this->error('Falta el rol ADMINISTRADOR. Ejecuta los seeders de infraestructura/base primero.');

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => Hash::make($password),
            'role_id' => $role->id,
        ]);

        PrincipalRestaurantTeam::ensureMembership($user);

        Empleado::updateOrCreate(
            ['user_id' => $user->id],
            [
                'codigo_empleado' => 'ADM-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
                'turno' => 'MIXTO',
                'activo' => true,
                'fecha_contratacion' => now()->toDateString(),
            ]
        );

        $this->info('Administrador creado.');
        $this->line('ID: '.$user->id);
        $this->line('Email: '.$user->email);
        $this->line('Team principal: '.$user->fresh()->current_team_id);

        return self::SUCCESS;
    }
}
