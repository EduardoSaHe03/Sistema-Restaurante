<x-layouts::app :title="$config['title']">
    @php
        $currentTeam = request()->route('current_team');
        $allowCreate = $config['allow_create'] ?? true;
        $allowDelete = $config['allow_delete'] ?? true;
        $deactivateMode = (bool) ($config['deactivate_mode'] ?? false);
        $deactivateField = (string) ($config['deactivate_field'] ?? '');
        $stationFilter = $resource === 'productos' && request()->filled('station')
            ? \App\Models\EstacionPreparacion::query()->find((int) request('station'))
            : null;
    @endphp

    <div class="ux-operations min-h-screen bg-[#eef4fb] px-3 py-4 text-[#10264a] lg:px-6">
        <main class="mx-auto max-w-7xl space-y-4">
            @include('admin.partials.flash')

            <section class="admin-fade-up ui-panel p-4">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <nav class="mb-2 text-sm font-medium text-[#60716D]" aria-label="Breadcrumb">
                            <a href="{{ route('admin.index', ['current_team' => $currentTeam]) }}" class="text-[#154a9a]">Inicio</a>
                            <span class="mx-1">/</span>
                            <span>{{ $config['title'] }}</span>
                        </nav>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="ui-badge status-warning">Catalogo</span>
                            <span class="ui-badge status-info">{{ $items->total() }} registros</span>
                        </div>
                        <h1 class="ui-title mt-3 truncate text-3xl">{{ $config['title'] }}</h1>
                        <p class="ui-subtle mt-1 text-sm">Gestiona la informacion base del restaurante.</p>
                    </div>

                    @if ($allowCreate)
                        <a
                            href="{{ route('admin.crud.create', ['current_team' => $currentTeam, 'resource' => $resource]) }}"
                                class="ui-btn ui-btn-primary"
                        >
                            Nuevo registro
                        </a>
                    @endif
                </div>
            </section>

            @if ($resource === 'estaciones')
                <section class="admin-card-motion admin-fade-up rounded-lg border border-[#d9e5f3] bg-white p-4 shadow-[0_18px_50px_rgba(16,38,74,0.10)]" style="animation-delay: 60ms">
                    <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 class="text-xl font-black text-[#10264a]">Pantallas de cocina</h2>
                            <p class="mt-1 text-sm font-bold text-[#52698f]">Estas son las entradas directas para abrir cada pantalla en modo operativo.</p>
                        </div>
                        <a href="{{ route('salida-cocina.index', ['current_team' => $currentTeam]) }}" class="inline-flex h-10 items-center justify-center rounded-lg bg-[#2E7D5B] px-4 text-sm font-black text-white shadow-sm">
                            Abrir salida de cocina
                        </a>
                    </div>

                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($items as $station)
                            @php
                                $screenUrl = route('cocina.estacion', ['current_team' => $currentTeam, 'station' => $station]);
                            @endphp
                            <article class="rounded-lg border border-[#d9e5f3] bg-[#fbfdff] p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="text-xs font-black uppercase tracking-wide text-[#52698f]">{{ $station->codigo }}</div>
                                        <h3 class="mt-1 text-lg font-black text-[#10264a]">{{ $station->nombre }}</h3>
                                        <p class="mt-1 text-xs font-bold text-[#52698f]">{{ $station->productos_preparacion_count }} comidas asignadas</p>
                                    </div>
                                    <span class="h-4 w-4 rounded-full" style="background: {{ $station->color ?: '#173F35' }}"></span>
                                </div>
                                <p class="mt-3 line-clamp-3 text-xs font-bold leading-5 text-[#52698f]">{{ $station->productos_preparacion_list }}</p>
                                <div class="mt-3 grid grid-cols-2 gap-2">
                                    <a href="{{ $screenUrl }}" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-[#10264a] px-3 text-center text-xs font-black text-white">
                                        Abrir pantalla
                                    </a>
                                    <a href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => 'productos', 'station' => $station->id]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#cfe0f4] bg-white px-3 text-center text-xs font-black text-[#154a9a]">
                                        Editar comidas
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($resource === 'productos' && $stationFilter)
                <section class="admin-fade-up rounded-lg border border-[#d9e5f3] bg-[#fbfdff] p-4 shadow-[0_12px_34px_rgba(16,38,74,0.08)]" style="animation-delay: 70ms">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-black uppercase tracking-wide text-[#52698f]">Filtro activo</div>
                            <h2 class="mt-1 text-xl font-black text-[#10264a]">Comidas asignadas a {{ $stationFilter->nombre }}</h2>
                        </div>
                        <a href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => 'productos']) }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-[#cfe0f4] bg-white px-4 text-sm font-black text-[#154a9a]">
                            Ver todos los productos
                        </a>
                    </div>
                </section>
            @endif

            @if ($resource === 'dispositivos')
                <section class="admin-card-motion admin-fade-up rounded-lg border border-[#d9e5f3] bg-[#f8fbff] p-4 shadow-[0_18px_50px_rgba(16,38,74,0.10)]" style="animation-delay: 60ms">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-black text-[#10264a]">Monitor de conexiones</h2>
                            <p class="mt-0.5 text-xs font-bold text-[#64748B]">Pantallas, tabletas, caja, cocina, barra e impresoras se revisan automaticamente.</p>
                        </div>
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-black text-[#52698f] shadow-sm">Actualizacion constante</span>
                    </div>
                    <div data-device-monitor-panel>
                        <div class="rounded-xl border border-dashed border-[#d9e5f3] bg-white p-4 text-sm font-bold text-[#64748B]">
                            Cargando estado de conexiones...
                        </div>
                    </div>
                </section>
            @endif

            <section class="admin-card-motion admin-fade-up ui-panel overflow-hidden" style="animation-delay: 90ms">
                <div class="border-b border-[#e5eef8] bg-[#f8fbff] px-4 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-black uppercase tracking-wide text-[#31527f]">Registros</h2>
                            <p class="mt-0.5 text-xs font-bold text-[#7b8cab]">Ordenados por los cambios mas recientes.</p>
                        </div>
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-black text-[#52698f] shadow-sm">Pagina {{ $items->currentPage() }} de {{ $items->lastPage() }}</span>
                    </div>
                </div>

                <div class="ui-table-wrap rounded-none border-0">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#e5eef8] bg-white">
                                @foreach ($config['columns'] as $label)
                                    <th class="px-4 py-3 text-left text-xs font-black uppercase tracking-wide text-[#5e7397]">{{ $label }}</th>
                                @endforeach
                                <th class="px-4 py-3 text-right text-xs font-black uppercase tracking-wide text-[#5e7397]">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eef3fa]">
                            @forelse ($items as $item)
                                <tr class="bg-white transition hover:bg-[#f8fbff]">
                                    @foreach ($config['columns'] as $path => $label)
                                        @php $value = data_get($item, $path); @endphp
                                        <td class="px-4 py-3 align-middle text-sm font-semibold text-[#263b5c]">
                                            @if ($path === 'imagen_path' && filled($value))
                                                <img src="{{ asset($value) }}" alt="{{ data_get($item, 'nombre', 'Producto') }}" class="h-14 w-14 rounded-lg bg-[#eef4fb] object-cover shadow-sm">
                                            @elseif (is_bool($value))
                                                <span class="ui-badge {{ $value ? 'status-ok' : 'status-neutral' }}">
                                                    {{ $value ? 'Si' : 'No' }}
                                                </span>
                                            @elseif (is_array($value))
                                                <span class="line-clamp-2 break-all">{{ json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span>
                                            @elseif ($value === null || $value === '')
                                                <span class="text-[#9aa8bd]">-</span>
                                            @else
                                                <span class="line-clamp-2">{{ $value }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-4 py-3 align-middle">
                                        <div class="flex justify-end gap-2">
                                            <a
                                                href="{{ route('admin.crud.edit', ['current_team' => $currentTeam, 'resource' => $resource, 'id' => $item->id]) }}"
                                                class="ui-btn ui-btn-secondary min-h-9 px-3 py-1 text-xs"
                                            >
                                                Editar
                                            </a>

                                            @if ($allowDelete)
                                                @php
                                                    $isActiveForDeactivation = ! $deactivateMode || (bool) data_get($item, $deactivateField);
                                                @endphp
                                                @if ($isActiveForDeactivation)
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.crud.destroy', ['current_team' => $currentTeam, 'resource' => $resource, 'id' => $item->id]) }}"
                                                        data-pretty-confirm
                                                        data-pretty-title="{{ $deactivateMode ? 'Desactivar registro' : 'Eliminar registro' }}"
                                                        data-pretty-message="{{ $deactivateMode ? 'El registro dejara de usarse para nuevas operaciones, pero su historial permanecera intacto.' : 'Esta accion eliminara el registro seleccionado. Revisa antes de continuar.' }}"
                                                        data-pretty-action="{{ $deactivateMode ? 'Desactivar' : 'Eliminar' }}"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="ui-btn ui-btn-danger min-h-9 px-3 py-1 text-xs" type="submit">
                                                            {{ $deactivateMode ? 'Desactivar' : 'Eliminar' }}
                                                        </button>
                                                    </form>
                                                @elseif ($deactivateMode)
                                                    <span class="ui-badge status-neutral">Inactivo</span>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($config['columns']) + 1 }}" class="px-4 py-14 text-center">
                                        <div class="ui-empty mx-auto max-w-sm">
                                            <div>
                                                <div class="text-2xl font-bold text-[#10264a]">Sin registros</div>
                                                <p class="mt-2 text-sm font-medium text-[#52698f]">Crea el primer registro para comenzar a alimentar este modulo.</p>
                                                @if ($allowCreate)
                                                    <a
                                                        href="{{ route('admin.crud.create', ['current_team' => $currentTeam, 'resource' => $resource]) }}"
                                                        class="ui-btn ui-btn-primary mt-4"
                                                    >
                                                        Crear ahora
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-[#e5eef8] bg-[#f8fbff] px-4 py-3">
                    {{ $items->links() }}
                </div>
            </section>
        </main>
    </div>
</x-layouts::app>
