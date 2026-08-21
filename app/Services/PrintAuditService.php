<?php

namespace App\Services;

use App\Models\MovimientoSistema;
use App\Models\Ticket;
use Illuminate\Http\Request;

class PrintAuditService
{
    public function recordBrowserPrintRequest(Request $request, Ticket $ticket, string $context, ?string $printer = null): MovimientoSistema
    {
        $context = strtoupper(trim($context));

        return MovimientoSistema::query()->firstOrCreate([
            'accion' => 'IMPRESION_SOLICITADA_NAVEGADOR',
            'modulo' => 'IMPRESION',
            'registro_tipo' => Ticket::class,
            'registro_id' => $ticket->id,
            'motivo' => $context,
        ], [
            'user_id' => $request->user()?->id,
            'datos_anteriores' => null,
            'datos_nuevos' => [
                'ticket_id' => $ticket->id,
                'folio' => $ticket->folio,
                'tipo' => $ticket->tipo,
                'orden_id' => $ticket->orden_id,
                'pago_id' => $ticket->pago_id,
                'contexto' => $context,
                'impresora' => $printer ?: 'NAVEGADOR_WINDOWS_PREDETERMINADA',
                'resultado_conocido' => 'SOLICITADA_NO_CONFIRMADA',
                'nota' => 'La aplicacion solicito imprimir al navegador; la confirmacion fisica depende de Windows, navegador e impresora.',
                'url' => $request->fullUrl(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}
