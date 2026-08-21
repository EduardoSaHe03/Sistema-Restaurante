@extends('layouts.tablet', [
    'title' => 'Cocina',
    'showHeader' => false,
    'htmlClass' => '',
    'bodyClass' => 'h-screen overflow-hidden bg-[#f2f6fb] text-[#09172a] antialiased',
    'mainClass' => 'h-screen overflow-hidden p-0',
])

@section('content')
    @include('tablet.kds.partials.lista', [
        'titulo' => isset($estacion) ? 'Cocina - '.$estacion->nombre : 'Cocina',
        'rutaTomar' => isset($stationRouteParam) ? 'cocina.estacion.tomar' : 'cocina.tomar',
        'rutaCompletar' => isset($stationRouteParam) ? 'cocina.estacion.completar' : 'cocina.completar',
        'vacio' => 'No hay comida pendiente.',
    ])
@endsection
