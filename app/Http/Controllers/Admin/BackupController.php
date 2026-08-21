<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Respaldo;
use App\Services\RestaurantBackupService;
use App\Services\SystemHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class BackupController extends Controller
{
    public function index(SystemHealthService $healthService): View
    {
        $backups = Respaldo::query()
            ->with('iniciadoPor:id,name')
            ->latest('id')
            ->paginate(12);

        $lastCompleted = Respaldo::query()
            ->where('estado', 'COMPLETADO')
            ->latest('terminado_at')
            ->first();

        return view('admin.backups.index', [
            'backups' => $backups,
            'lastCompleted' => $lastCompleted,
            'health' => $healthService->check(),
            'retentionDays' => (int) config('restaurant_backup.retention_days', 30),
            'dailyAt' => (string) config('restaurant_backup.daily_at', '03:00'),
            'includeFiles' => (bool) config('restaurant_backup.include_files', true),
            'verifyRestore' => (bool) config('restaurant_backup.verify_restore', true),
        ]);
    }

    public function store(Request $request, RestaurantBackupService $service): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('RESPALDOS.GESTIONAR'), 403, 'No tienes permiso para crear respaldos.');
        try {
            $result = $service->create('MANUAL', $request->user()->id);
            $backup = $result['backup'];
            $verification = data_get($backup->metadata, 'verification.status', 'SKIPPED');

            return back()->with(
                'success',
                'Respaldo completado correctamente. Verificacion de restauracion: '.$verification.'.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'No se pudo completar el respaldo. El intento quedo registrado en el historial para diagnostico.'
            );
        }
    }
}
