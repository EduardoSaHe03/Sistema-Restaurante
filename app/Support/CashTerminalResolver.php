<?php

namespace App\Support;

use App\Models\Caja;
use App\Models\Dispositivo;
use App\Models\Team;
use App\Models\TerminalCaja;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CashTerminalResolver
{
    public const TERMINAL_COOKIE = 'restaurante_demo_cash_terminal';

    public function terminalCaja(Request $request): ?TerminalCaja
    {
        $terminalId = $this->terminalIdDesdeCookie($request);

        if (! $terminalId) {
            return null;
        }

        $team = $this->teamFromRoute($request);

        return TerminalCaja::query()
            ->whereKey($terminalId)
            ->where('team_id', $team?->id)
            ->where('activa', true)
            ->first();
    }

    public function dispositivoDesdeTerminal(Request $request, TerminalCaja $terminal): Dispositivo
    {
        $codigo = $terminal->codigo;

        return Dispositivo::query()->updateOrCreate(
            ['codigo' => $codigo],
            [
                'nombre' => $terminal->nombre,
                'tipo' => 'CAJA',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'ultimo_ping_at' => now(),
                'estado' => 'EN_LINEA',
                'metadata' => [
                    'ultima_ruta' => $request->path(),
                    'terminal_caja_id' => $terminal->id,
                    'vinculado_por' => $request->user()?->id,
                ],
            ]
        );
    }

    public function cajaAbiertaPorTerminal(TerminalCaja $terminal, bool $lock = false): ?Caja
    {
        $query = Caja::query()
            ->where('terminal_caja_id', $terminal->id)
            ->where('estado', 'ABIERTA')
            ->with(['cajero', 'dispositivo', 'terminalCaja'])
            ->latest('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function terminalCookieValue(TerminalCaja $terminal): string
    {
        $id = (string) $terminal->id;

        return $id.'|'.$this->terminalSignature($id);
    }

    public function terminalesActivas(?Team $team): Collection
    {
        if (! $team) {
            return collect();
        }

        return TerminalCaja::query()
            ->where('team_id', $team->id)
            ->where('activa', true)
            ->orderBy('nombre')
            ->get();
    }

    public function teamFromRoute(Request $request): ?Team
    {
        $team = $request->route('current_team');

        if ($team instanceof Team) {
            return $team;
        }

        if (is_string($team)) {
            return Team::query()->where('slug', $team)->first();
        }

        return $request->user()?->currentTeam;
    }

    private function terminalIdDesdeCookie(Request $request): ?int
    {
        $value = (string) $request->cookie(self::TERMINAL_COOKIE, '');

        if (! str_contains($value, '|')) {
            return null;
        }

        [$id, $signature] = explode('|', $value, 2);

        if (! ctype_digit($id) || ! hash_equals($this->terminalSignature($id), $signature)) {
            return null;
        }

        return (int) $id;
    }

    private function terminalSignature(string $id): string
    {
        return hash_hmac('sha256', $id, (string) config('app.key'));
    }
}
