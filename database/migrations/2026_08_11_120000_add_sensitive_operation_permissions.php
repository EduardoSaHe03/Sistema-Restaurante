<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $permissions = [
            ['codigo' => 'CAJA.MOVIMIENTOS_AUTORIZAR', 'nombre' => 'Autorizar salidas y gastos de caja', 'modulo' => 'CAJA'],
            ['codigo' => 'PAGOS.CANCELAR', 'nombre' => 'Autorizar cancelacion de pagos', 'modulo' => 'CAJA'],
            ['codigo' => 'PAGOS.DEVOLVER', 'nombre' => 'Autorizar devoluciones', 'modulo' => 'CAJA'],
            ['codigo' => 'TICKETS.REIMPRIMIR', 'nombre' => 'Reimprimir o copiar tickets', 'modulo' => 'CAJA'],
            ['codigo' => 'INVENTARIO.AJUSTAR', 'nombre' => 'Autorizar ajustes y mermas de inventario', 'modulo' => 'INVENTARIO'],
            ['codigo' => 'INVENTARIO.COMPRAS.REGISTRAR', 'nombre' => 'Registrar compras de inventario', 'modulo' => 'INVENTARIO'],
            ['codigo' => 'CONFIGURACION.GESTIONAR', 'nombre' => 'Gestionar configuracion sensible', 'modulo' => 'ADMIN'],
            ['codigo' => 'ORDENES.REABRIR', 'nombre' => 'Autorizar reapertura de cuentas impresas', 'modulo' => 'ORDENES'],
        ];

        foreach ($permissions as $permission) {
            DB::table('permisos')->updateOrInsert(
                ['codigo' => $permission['codigo']],
                [
                    'nombre' => $permission['nombre'],
                    'modulo' => $permission['modulo'],
                    'descripcion' => null,
                    'activo' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $assignments = [
            'ADMINISTRADOR' => array_column($permissions, 'codigo'),
            'SUPERVISOR' => [
                'CAJA.MOVIMIENTOS_AUTORIZAR',
                'PAGOS.CANCELAR',
                'PAGOS.DEVOLVER',
                'TICKETS.REIMPRIMIR',
            ],
            'CAJERO' => [
                'TICKETS.REIMPRIMIR',
            ],
        ];

        foreach ($assignments as $roleCode => $codes) {
            $roleId = DB::table('roles')->where('codigo', $roleCode)->value('id');
            if (! $roleId) {
                continue;
            }

            $permissionIds = DB::table('permisos')->whereIn('codigo', $codes)->pluck('id');
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permisos')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permiso_id' => $permissionId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $codes = [
            'CAJA.MOVIMIENTOS_AUTORIZAR',
            'PAGOS.CANCELAR',
            'PAGOS.DEVOLVER',
            'TICKETS.REIMPRIMIR',
            'INVENTARIO.AJUSTAR',
            'INVENTARIO.COMPRAS.REGISTRAR',
            'CONFIGURACION.GESTIONAR',
            'ORDENES.REABRIR',
        ];

        $ids = DB::table('permisos')->whereIn('codigo', $codes)->pluck('id');
        DB::table('role_permisos')->whereIn('permiso_id', $ids)->delete();
        DB::table('permisos')->whereIn('id', $ids)->delete();
    }
};
