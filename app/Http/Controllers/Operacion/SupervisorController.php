<?php

namespace App\Http\Controllers\Operacion;

use App\Http\Controllers\Controller;
use App\Models\Caja;
use App\Models\Orden;
use App\Models\Pago;
use Illuminate\View\View;

class SupervisorController extends Controller
{
    public function index(string $currentTeam): View
    {
        $hoy = now()->startOfDay();

        return view('supervisor.dashboard', [
            'cajasAbiertas' => Caja::query()->where('estado', 'ABIERTA')->with('cajero')->latest('id')->get(),
            'ventasHoy' => (float) Pago::query()->where('estado', 'REGISTRADO')->where('pagado_at', '>=', $hoy)->sum('total_pagado'),
            'pagosHoy' => Pago::query()->where('estado', 'REGISTRADO')->where('pagado_at', '>=', $hoy)->count(),
            'cuentasSolicitadas' => Orden::query()->where('estado', 'CUENTA_SOLICITADA')->with(['mesa', 'mesero'])->get(),
            'ordenesAbiertas' => Orden::query()->abiertas()->count(),
        ]);
    }
}
