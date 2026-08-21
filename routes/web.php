<?php

use App\Http\Controllers\Admin\AdminCrudController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\AdminMesaController;
use App\Http\Controllers\Admin\ReporteVentasController;
use App\Http\Controllers\Admin\OrdenLlevarController;
use App\Http\Controllers\Operacion\CajaController;
use App\Http\Controllers\Operacion\DeviceMonitorController;
use App\Http\Controllers\Operacion\SupervisorController;
use App\Http\Controllers\Operacion\TabletController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
Route::view('/offline', 'offline')->name('offline');
Route::view('/mesero/login', 'pages.auth.mesero-login')
    ->middleware('guest')
    ->name('mesero.login');

Route::post('/mesero/logout', function (Request $request) {
    auth()->guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('mesero.login');
})->middleware('auth')->name('mesero.logout');
Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'))->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', 'employee.active', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('/dashboard', function (Request $request) {
            $currentTeam = $request->route('current_team');

            return match ($request->user()->role?->codigo) {
                'ADMINISTRADOR' => redirect()->route('admin.index', ['current_team' => $currentTeam]),
                'SUPERVISOR' => redirect()->route('supervisor.index', ['current_team' => $currentTeam]),
                'CAJERO' => redirect()->route('caja.index', ['current_team' => $currentTeam]),
                'MESERO' => redirect()->route('mesero.index', ['current_team' => $currentTeam]),
                'COCINA' => redirect()->route('cocina.index', ['current_team' => $currentTeam]),
                'BARRA' => redirect()->route('barra.index', ['current_team' => $currentTeam]),
                default => abort(403, 'Tu usuario no tiene una pantalla asignada.'),
            };
        })->name('team.dashboard');

        Route::post('/monitor/heartbeat', [DeviceMonitorController::class, 'heartbeat'])->name('monitor.heartbeat');

        Route::prefix('mesero')
            ->middleware('role:MESERO,ADMINISTRADOR')
            ->name('mesero.')
            ->controller(TabletController::class)
            ->group(function () {
                Route::get('/', 'mesero')->name('index');
                Route::get('/servicio-rapido', 'servicioRapido')->name('servicio-rapido');
                Route::post('/servicio-rapido', 'crearServicioRapido')->name('servicio-rapido.crear');
                Route::get('/servicio-rapido/ordenes/{orden}', 'servicioRapidoOrden')->name('servicio-rapido.orden');
                Route::post('/servicio-rapido/ordenes/{orden}/cancelar', 'cancelarServicioRapido')->name('servicio-rapido.cancelar');
                Route::post('/servicio-rapido/ordenes/{orden}/cobrar-imprimir', 'cobrarServicioRapido')->name('servicio-rapido.cobrar-imprimir');
                Route::get('/servicio-rapido/tickets/{ticket}', 'ticketServicioRapido')->name('servicio-rapido.ticket');
                Route::get('/mesas/{mesa}', 'mesa')->name('mesa');
                Route::post('/mesas/{mesa}/abrir', 'abrirMesa')->name('abrir-mesa');
                Route::get('/productos/{producto}/opciones', 'productoOpciones')->name('producto-opciones');
                Route::post('/ordenes/{orden}/productos', 'agregarProducto')->name('agregar-producto');
                Route::patch('/ordenes/{orden}/detalles/{detalle}', 'actualizarDetalle')->name('actualizar-detalle');
                Route::delete('/ordenes/{orden}/detalles/{detalle}', 'eliminarDetalle')->name('eliminar-detalle');
                Route::post('/ordenes/{orden}/tiempo', 'actualizarTiempo')->name('actualizar-tiempo');
                Route::post('/ordenes/{orden}/enviar', 'enviarOrden')->name('enviar-orden');
                Route::post('/ordenes/{orden}/repetir-ultima-ronda', 'repetirUltimaRonda')->name('repetir-ultima-ronda');
                Route::post('/ordenes/{orden}/solicitar-cuenta', 'solicitarCuenta')->name('solicitar-cuenta');
            });

        Route::prefix('cocina')
            ->middleware('role:COCINA,ADMINISTRADOR')
            ->name('cocina.')
            ->controller(TabletController::class)
            ->group(function () {
                Route::get('/', 'cocina')->name('index');
                Route::get('/estacion/{station}', 'cocinaEstacion')->name('estacion');
                Route::post('/ordenes/{orden}/tomar', 'tomarCocina')->name('tomar');
                Route::post('/ordenes/{orden}/completar', 'completarCocina')->name('completar');
                Route::post('/estacion/{station}/ordenes/{orden}/tomar', 'tomarCocinaEstacion')->name('estacion.tomar');
                Route::post('/estacion/{station}/ordenes/{orden}/completar', 'completarCocinaEstacion')->name('estacion.completar');
                Route::post('/estacion/{station}/ordenes/{orden}/detalles/{detalle}/completar', 'completarDetalleCocinaEstacion')->name('estacion.detalles.completar');
                Route::post('/estacion/{station}/ordenes/{orden}/detalles/{detalle}/regresar', 'regresarDetalleCocinaEstacion')->name('estacion.detalles.regresar');
            });

        Route::prefix('salida-cocina')
            ->middleware('role:MESERO,ADMINISTRADOR')
            ->name('salida-cocina.')
            ->controller(TabletController::class)
            ->group(function () {
                Route::get('/', 'salidaCocina')->name('index');
                Route::post('/ordenes/{orden}/detalles/{detalle}/entregar', 'entregarDetalleSalida')->name('detalles.entregar');
            });

        Route::prefix('barra')
            ->middleware('role:BARRA,ADMINISTRADOR')
            ->name('barra.')
            ->controller(TabletController::class)
            ->group(function () {
                Route::get('/', 'barra')->name('index');
                Route::post('/ordenes/{orden}/tomar', 'tomarBarra')->name('tomar');
                Route::post('/ordenes/{orden}/completar', 'completarBarra')->name('completar');
            });

        Route::prefix('caja')
            ->middleware('role:CAJERO,SUPERVISOR,ADMINISTRADOR')
            ->name('caja.')
            ->controller(CajaController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/historial-ordenes', 'historialOrdenes')->name('historial');
                Route::get('/historial-ordenes/{orden}', 'detalleOrdenCobrada')->whereNumber('orden')->name('historial.detalle');
                Route::post('/terminales/vincular', 'vincularTerminal')->name('terminales.vincular');
                Route::post('/abrir', 'abrir')->name('abrir');
                Route::post('/movimiento', 'movimiento')->name('movimiento');
                Route::post('/cajas/{caja}/cerrar', 'cerrar')->name('cerrar');
                Route::get('/cajas/{caja}/corte/ticket', 'corteTicket')->name('corte.ticket');
                Route::get('/ordenes/{orden}/cobrar', 'cobrar')->name('cobrar');
                Route::get('/ordenes/{orden}/cobrar/modal', 'cobrarModal')->name('cobrar.modal');
                Route::post('/ordenes/{orden}/pagar', 'registrarPago')->name('registrar-pago');
                Route::post('/pagos/{pago}/cancelar', 'cancelarPago')->name('pagos.cancelar');
                Route::post('/pagos/{pago}/devolucion', 'devolucionPago')->name('pagos.devolucion');
                Route::get('/tickets/{ticket}', 'ticket')->name('ticket');
                Route::post('/tickets/{ticket}/reimprimir', 'reimprimirTicket')->name('tickets.reimprimir');
                Route::post('/tickets/{ticket}/copia', 'copiarTicket')->name('tickets.copia');
            });

        Route::prefix('supervisor')
            ->middleware('role:SUPERVISOR,ADMINISTRADOR')
            ->name('supervisor.')
            ->controller(SupervisorController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
            });

        Route::prefix('admin')
            ->middleware('role:ADMINISTRADOR')
            ->name('admin.')
            ->group(function () {
                Route::get('/', [AdminCrudController::class, 'dashboard'])->name('index');
                Route::get('/monitor/estado', [DeviceMonitorController::class, 'estado'])->name('monitor.estado');
                Route::get('/mesas-control', [AdminMesaController::class, 'index'])->name('mesas-control.index');
                Route::get('/mesas-control/estado', [AdminMesaController::class, 'estado'])->name('mesas-control.estado');
                Route::post('/mesas-control/cuentas', [AdminMesaController::class, 'abrirCuenta'])->name('mesas-control.cuentas.store');
                Route::get('/servicio-rapido', [TabletController::class, 'servicioRapidoAdmin'])->name('servicio-rapido');
                Route::post('/servicio-rapido', [TabletController::class, 'crearServicioRapidoAdmin'])->name('servicio-rapido.crear');
                Route::get('/servicio-rapido/ordenes/{orden}', [TabletController::class, 'servicioRapidoOrdenAdmin'])->name('servicio-rapido.orden');
                Route::post('/servicio-rapido/ordenes/{orden}/cancelar', [TabletController::class, 'cancelarServicioRapido'])->name('servicio-rapido.cancelar');
                Route::post('/servicio-rapido/ordenes/{orden}/cobrar-imprimir', [TabletController::class, 'cobrarServicioRapido'])->name('servicio-rapido.cobrar-imprimir');
                Route::get('/servicio-rapido/tickets/{ticket}', [TabletController::class, 'ticketServicioRapido'])->name('servicio-rapido.ticket');
                Route::get('/reportes/ventas', [ReporteVentasController::class, 'ventas'])->name('reportes.ventas');
                Route::get('/reportes/ventas/ticket', [ReporteVentasController::class, 'ventasTicket'])->name('reportes.ventas.ticket');
                Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario.index');
                Route::get('/inventario/ticket', [InventarioController::class, 'ticketInventario'])->name('inventario.ticket');
                Route::get('/inventario/proveedores', [InventarioController::class, 'proveedores'])->name('inventario.proveedores');
                Route::get('/inventario/insumos', [InventarioController::class, 'insumos'])->name('inventario.insumos');
                Route::get('/inventario/recetas', [InventarioController::class, 'recetas'])->name('inventario.recetas');
                Route::get('/inventario/compras', [InventarioController::class, 'compras'])->name('inventario.compras');
                Route::get('/inventario/sugerencias', [InventarioController::class, 'sugerencias'])->name('inventario.sugerencias');
                Route::get('/inventario/sugerencias/ticket', [InventarioController::class, 'ticketSugerencias'])->name('inventario.sugerencias.ticket');
                Route::get('/inventario/sugerencias/descargar/{formato}', [InventarioController::class, 'descargarSugerencias'])->whereIn('formato', ['ticket', 'csv', 'excel', 'pdf'])->name('inventario.sugerencias.descargar');
                Route::get('/inventario/conteos', [InventarioController::class, 'conteos'])->name('inventario.conteos');
                Route::post('/inventario/items', [InventarioController::class, 'storeItem'])->name('inventario.items.store');
                Route::put('/inventario/items/{item}', [InventarioController::class, 'updateItem'])->name('inventario.items.update');
                Route::post('/inventario/items/{item}/aliases', [InventarioController::class, 'storeAlias'])->name('inventario.items.aliases.store');
                Route::delete('/inventario/items/{item}/aliases/{alias}', [InventarioController::class, 'destroyAlias'])->name('inventario.items.aliases.destroy');
                Route::post('/inventario/proveedores', [InventarioController::class, 'storeProveedor'])->name('inventario.proveedores.store');
                Route::put('/inventario/proveedores/{proveedor}', [InventarioController::class, 'updateProveedor'])->name('inventario.proveedores.update');
                Route::post('/inventario/items/{item}/proveedores', [InventarioController::class, 'asociarProveedor'])->name('inventario.items.proveedores.store');
                Route::delete('/inventario/items/{item}/proveedores/{proveedor}', [InventarioController::class, 'desasociarProveedor'])->name('inventario.items.proveedores.destroy');
                Route::post('/inventario/productos/{producto}/vincular', [InventarioController::class, 'vincularProducto'])->name('inventario.productos.vincular');
                Route::post('/inventario/productos/{producto}/receta', [InventarioController::class, 'guardarRecetaProducto'])->name('inventario.productos.receta');
                Route::post('/inventario/compras', [InventarioController::class, 'registrarCompra'])->name('inventario.compras.store');
                Route::post('/inventario/compras/documentos', [InventarioController::class, 'subirDocumentoCompra'])->name('inventario.compras.documentos.store');
                Route::get('/inventario/compras/documentos/{documento}', [InventarioController::class, 'revisarDocumentoCompra'])->name('inventario.compras.documentos.show');
                Route::post('/inventario/compras/documentos/{documento}/confirmar', [InventarioController::class, 'confirmarDocumentoCompra'])->name('inventario.compras.documentos.confirmar');
                Route::post('/inventario/mermas', [InventarioController::class, 'registrarMerma'])->name('inventario.mermas.store');
                Route::post('/inventario/conteos', [InventarioController::class, 'registrarConteo'])->name('inventario.conteos.store');
                Route::post('/inventario/conteos/{conteo}/autorizar', [InventarioController::class, 'autorizarConteo'])->name('inventario.conteos.autorizar');
                Route::get('/inventario/conteos/{conteo}/descargar/{formato}', [InventarioController::class, 'descargarConteo'])->whereIn('formato', ['ticket', 'csv', 'excel', 'pdf'])->name('inventario.conteos.descargar');
                Route::post('/inventario/conteos/documentos', [InventarioController::class, 'subirDocumentoConteo'])->name('inventario.conteos.documentos.store');
                Route::get('/inventario/conteos/documentos/{documento}', [InventarioController::class, 'revisarDocumentoConteo'])->name('inventario.conteos.documentos.show');
                Route::post('/inventario/conteos/documentos/{documento}/confirmar', [InventarioController::class, 'confirmarDocumentoConteo'])->name('inventario.conteos.documentos.confirmar');
                Route::get('/inventario/documentos/{documento}/archivo', [InventarioController::class, 'verDocumento'])->name('inventario.documentos.archivo');
                Route::get('/mesas-control/ordenes/{orden}/cambiar-mesa', [AdminMesaController::class, 'cambiarMesa'])->name('mesas-control.cambiar-mesa');
                Route::get('/mesas-control/ordenes/{orden}/cambiar-mesa/modal', [AdminMesaController::class, 'cambiarMesaModal'])->name('mesas-control.cambiar-mesa.modal');
                Route::post('/mesas-control/ordenes/{orden}/cambiar-mesa', [AdminMesaController::class, 'guardarCambioMesa'])->name('mesas-control.guardar-cambio-mesa');
                Route::get('/mesas-control/ordenes/{orden}/cambiar-mesero/modal', [AdminMesaController::class, 'cambiarMeseroModal'])->name('mesas-control.cambiar-mesero.modal');
                Route::post('/mesas-control/ordenes/{orden}/cambiar-mesero', [AdminMesaController::class, 'guardarCambioMesero'])->name('mesas-control.guardar-cambio-mesero');
                Route::get('/mesas-control/ordenes/{orden}/juntar-cuentas/modal', [AdminMesaController::class, 'juntarCuentasModal'])->name('mesas-control.juntar-cuentas.modal');
                Route::post('/mesas-control/ordenes/{orden}/juntar-cuentas', [AdminMesaController::class, 'guardarJuntarCuentas'])->name('mesas-control.guardar-juntar-cuentas');
                Route::get('/mesas-control/ordenes/{orden}/productos', [AdminMesaController::class, 'productos'])->name('mesas-control.productos');
                Route::post('/mesas-control/ordenes/{orden}/productos', [AdminMesaController::class, 'agregarProducto'])->name('mesas-control.agregar-producto');
                Route::patch('/mesas-control/ordenes/{orden}/detalles/{detalle}', [AdminMesaController::class, 'actualizarDetalle'])->name('mesas-control.actualizar-detalle');
                Route::delete('/mesas-control/ordenes/{orden}/detalles/{detalle}', [AdminMesaController::class, 'eliminarDetalle'])->name('mesas-control.eliminar-detalle');
                Route::post('/mesas-control/ordenes/{orden}/enviar', [AdminMesaController::class, 'enviarOrden'])->name('mesas-control.enviar-orden');
                Route::get('/mesas-control/ordenes/{orden}/imprimir', [AdminMesaController::class, 'imprimir'])->name('mesas-control.imprimir');
                Route::post('/mesas-control/ordenes/{orden}/reimprimir', [AdminMesaController::class, 'reimprimir'])->name('mesas-control.reimprimir');
                Route::post('/mesas-control/ordenes/{orden}/reabrir', [AdminMesaController::class, 'reabrir'])->name('mesas-control.reabrir');
                Route::post('/mesas-control/ordenes/{orden}/descuento', [AdminMesaController::class, 'aplicarDescuentoOrden'])->name('mesas-control.aplicar-descuento-orden');
                Route::post('/mesas-control/ordenes/{orden}/detalles/{detalle}/descuento', [AdminMesaController::class, 'aplicarDescuentoDetalle'])->name('mesas-control.aplicar-descuento-detalle');
                Route::post('/mesas-control/ordenes/{orden}/detalles/{detalle}/cancelar', [AdminMesaController::class, 'cancelarDetalle'])->name('mesas-control.cancelar-detalle');
                Route::post('/mesas-control/ordenes/{orden}/cancelar', [AdminMesaController::class, 'cancelarOrden'])->name('mesas-control.cancelar-orden');

                Route::prefix('ordenes-para-llevar')->name('ordenes-llevar.')->controller(OrdenLlevarController::class)->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/estado', 'estado')->name('estado');
                    Route::post('/nueva', 'create')->name('create');
                    Route::get('/{orden}', 'show')->whereNumber('orden')->name('show');
                    Route::get('/{orden}/editar', 'edit')->whereNumber('orden')->name('edit');
                    Route::post('/{orden}/productos', 'agregarProducto')->whereNumber('orden')->name('productos.store');
                    Route::patch('/{orden}/productos/{detalle}', 'actualizarDetalle')->whereNumber('orden')->whereNumber('detalle')->name('productos.update');
                    Route::delete('/{orden}/productos/{detalle}', 'eliminarDetalle')->whereNumber('orden')->whereNumber('detalle')->name('productos.destroy');
                    Route::patch('/{orden}/entrega', 'guardarDatosEntrega')->whereNumber('orden')->name('entrega.update');
                    Route::post('/{orden}/confirmar', 'confirmar')->whereNumber('orden')->name('confirmar');
                    Route::post('/{orden}/enviar', 'enviar')->whereNumber('orden')->name('enviar');
                    Route::post('/{orden}/marcar-lista', 'marcarLista')->whereNumber('orden')->name('marcar-lista');
                    Route::post('/{orden}/en-entrega', 'marcarEnEntrega')->whereNumber('orden')->name('en-entrega');
                    Route::post('/{orden}/entregada', 'marcarEntregada')->whereNumber('orden')->name('entregada');
                    Route::post('/{orden}/cancelar', 'cancelar')->whereNumber('orden')->name('cancelar');
                    Route::delete('/{orden}/borrador', 'descartarBorrador')->whereNumber('orden')->name('borrador.destroy');
                    Route::post('/{orden}/imprimir-ticket', 'imprimirTicket')->whereNumber('orden')->name('imprimir-ticket');
                    Route::get('/{orden}/tickets/{ticket}', 'ticket')->whereNumber('orden')->whereNumber('ticket')->name('ticket');
                });

                Route::controller(AdminCrudController::class)->group(function () {
                    Route::get('/{resource}', 'index')->name('crud.index');
                    Route::get('/{resource}/crear', 'create')->name('crud.create');
                    Route::post('/{resource}', 'store')->name('crud.store');
                    Route::get('/{resource}/{id}/editar', 'edit')->whereNumber('id')->name('crud.edit');
                    Route::put('/{resource}/{id}', 'update')->whereNumber('id')->name('crud.update');
                    Route::delete('/{resource}/{id}', 'destroy')->whereNumber('id')->name('crud.destroy');
                });
            });
    });

Route::middleware(['auth'])->group(function () {
    Route::get('invitations/{invitation}/accept', fn () => abort(404))->name('invitations.accept');
});

Route::get('/dashboard', function (Request $request) {
    $team = $request->user()->currentTeam ?? $request->user()->personalTeam();

    abort_if(! $team, 403, 'Tu usuario no tiene equipo activo.');

    return match ($request->user()->role?->codigo) {
        'ADMINISTRADOR' => redirect()->route('admin.index', ['current_team' => $team]),
        'SUPERVISOR' => redirect()->route('supervisor.index', ['current_team' => $team]),
        'CAJERO' => redirect()->route('caja.index', ['current_team' => $team]),
        'MESERO' => redirect()->route('mesero.index', ['current_team' => $team]),
        'COCINA' => redirect()->route('cocina.index', ['current_team' => $team]),
        'BARRA' => redirect()->route('barra.index', ['current_team' => $team]),
        default => abort(403, 'Tu usuario no tiene una pantalla asignada.'),
    };
})
    ->middleware(['auth', 'verified', 'employee.active'])
    ->name('dashboard');

require __DIR__.'/settings.php';
