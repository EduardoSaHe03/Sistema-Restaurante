<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'codigo' => 'ADMINISTRADOR',
                'nombre' => 'Administrador',
                'descripcion' => 'Control total del restaurante y del sistema.',
            ],
            [
                'codigo' => 'SUPERVISOR',
                'nombre' => 'Supervisor',
                'descripcion' => 'Autorizaciones, revision de turno y operaciones sensibles.',
            ],
            [
                'codigo' => 'CAJERO',
                'nombre' => 'Cajero',
                'descripcion' => 'Cobros, movimientos y cortes de caja.',
            ],
            [
                'codigo' => 'MESERO',
                'nombre' => 'Mesero',
                'descripcion' => 'Toma de ordenes y atencion de mesas.',
            ],
            [
                'codigo' => 'COCINA',
                'nombre' => 'Cocina',
                'descripcion' => 'Preparacion de alimentos y comandas.',
            ],
            [
                'codigo' => 'BARRA',
                'nombre' => 'Barra',
                'descripcion' => 'Preparacion de bebidas y comandas.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['codigo' => $role['codigo']],
                [
                    'nombre' => $role['nombre'],
                    'descripcion' => $role['descripcion'],
                    'activo' => true,
                ]
            );
        }
    }
}
