@extends('layouts.tablet', [
    'title' => 'Barra',
    'showHeader' => false,
    'htmlClass' => '',
    'bodyClass' => 'h-screen overflow-hidden bg-[#f2f6fb] text-[#09172a] antialiased',
    'mainClass' => 'h-screen overflow-hidden p-0',
])

@section('content')
    @include('tablet.kds.partials.lista', [
        'titulo' => 'Barra',
        'rutaTomar' => 'barra.tomar',
        'rutaCompletar' => 'barra.completar',
        'vacio' => 'No hay bebidas pendientes.',
    ])
@endsection
