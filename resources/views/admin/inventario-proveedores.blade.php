<x-layouts::app :title="'Proveedores'">
    @php
        $currentTeam = request()->route('current_team');
        $input = 'h-11 w-full rounded-xl border border-[#cfe0f4] bg-white px-3 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $textarea = 'w-full rounded-xl border border-[#cfe0f4] bg-white px-3 py-2 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $label = 'text-[11px] font-black uppercase tracking-wide text-[#5e7397]';
        $panel = 'rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_18px_48px_rgba(16,38,74,0.10)]';
        $button = 'inline-flex h-11 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.20)] transition hover:-translate-y-0.5 active:scale-[0.98]';
        $secondary = 'inline-flex h-10 items-center justify-center rounded-xl border border-[#cfe0f4] bg-white px-3 text-xs font-black text-[#154a9a] transition hover:border-[#154a9a] hover:bg-[#eef5ff]';
    @endphp

    <style>
        @keyframes inventoryRise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .inventory-card { animation: inventoryRise .28s ease both; }
        .inventory-tabs { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .25rem; }
        .inventory-tab { white-space: nowrap; border: 1px solid #cfe0f4; background: #fff; color: #154a9a; border-radius: .85rem; padding: .65rem .9rem; font-size: .78rem; font-weight: 900; transition: .18s ease; }
        .inventory-tab:hover { transform: translateY(-1px); background: #eef5ff; }
        .inventory-tab.is-active { background: #10264a; color: white; border-color: #10264a; box-shadow: 0 14px 30px rgba(16, 38, 74, .18); }
    </style>

    <div class="min-h-screen bg-[#edf4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1580px] space-y-4">
            @include('admin.partials.flash')
            @include('admin.partials.inventario-nav', ['active' => 'proveedores'])

            <section class="{{ $panel }} inventory-card p-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="{{ $label }}">Directorio de compras</p>
                        <h1 class="text-3xl font-black">Proveedores</h1>
                    </div>
                    <form method="GET" class="grid w-full gap-2 md:w-auto md:grid-cols-[240px_150px_auto]">
                        <input name="q" value="{{ $busqueda }}" placeholder="Buscar proveedor o producto" class="{{ $input }}">
                        <select name="estado" class="{{ $input }}">
                            <option value="">Todos</option>
                            <option value="activo" @selected($estadoSeleccionado === 'activo')>Activos</option>
                            <option value="inactivo" @selected($estadoSeleccionado === 'inactivo')>Inactivos</option>
                        </select>
                        <button class="{{ $button }}">Filtrar</button>
                    </form>
                </div>
            </section>

            <section class="grid gap-4 xl:grid-cols-[420px_1fr]">
                <aside class="{{ $panel }} inventory-card p-5">
                    <p class="{{ $label }}">Nuevo proveedor</p>
                    <h2 class="text-2xl font-black">Registrar</h2>
                    <form method="POST" action="{{ route('admin.inventario.proveedores.store', ['current_team' => $currentTeam]) }}" class="mt-4 grid gap-3">
                        @csrf
                        <input name="nombre" required placeholder="Proveedor" class="{{ $input }}">
                        <input name="categoria" placeholder="Rubro" class="{{ $input }}">
                        <input name="contacto" placeholder="Contacto" class="{{ $input }}">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <input name="telefono" placeholder="Telefono" class="{{ $input }}">
                            <input type="email" name="correo" placeholder="Correo" class="{{ $input }}">
                        </div>
                        <input name="direccion" placeholder="Direccion" class="{{ $input }}">
                        <textarea name="notas" rows="3" placeholder="Productos que suministra, horarios o condiciones" class="{{ $textarea }}"></textarea>
                        <label class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#fbfdff] px-3 text-sm font-black text-[#52698f]">
                            <input type="checkbox" name="activo" value="1" checked class="rounded border-[#b8c8dc]">
                            Activo
                        </label>
                        <button class="{{ $button }}">Guardar proveedor</button>
                    </form>
                </aside>

                <section class="grid gap-3 lg:grid-cols-2">
                    @forelse ($proveedores as $proveedor)
                        <article class="{{ $panel }} inventory-card p-4">
                            <form method="POST" action="{{ route('admin.inventario.proveedores.update', ['current_team' => $currentTeam, 'proveedor' => $proveedor]) }}">
                                @csrf
                                @method('PUT')
                                <div class="mb-3 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="truncate text-xl font-black">{{ $proveedor->nombre }}</div>
                                        <div class="mt-1 text-xs font-bold uppercase tracking-wide text-[#6d82a5]">{{ $proveedor->categoria ?: 'Sin rubro' }} · {{ $proveedor->inventario_items_count }} productos</div>
                                    </div>
                                    <label class="inline-flex items-center gap-2 rounded-xl bg-[#fbfdff] px-3 py-2 text-xs font-black text-[#52698f]">
                                        <input type="checkbox" name="activo" value="1" @checked($proveedor->activo) class="rounded border-[#b8c8dc]">
                                        Activo
                                    </label>
                                </div>

                                <div class="grid gap-2 sm:grid-cols-2">
                                    <input name="nombre" value="{{ $proveedor->nombre }}" required class="{{ $input }}">
                                    <input name="categoria" value="{{ $proveedor->categoria }}" placeholder="Rubro" class="{{ $input }}">
                                    <input name="contacto" value="{{ $proveedor->contacto }}" placeholder="Contacto" class="{{ $input }}">
                                    <input name="telefono" value="{{ $proveedor->telefono }}" placeholder="Telefono" class="{{ $input }}">
                                    <input type="email" name="correo" value="{{ $proveedor->correo }}" placeholder="Correo" class="{{ $input }}">
                                    <input name="direccion" value="{{ $proveedor->direccion }}" placeholder="Direccion" class="{{ $input }}">
                                    <textarea name="notas" rows="2" placeholder="Notas" class="{{ $textarea }} sm:col-span-2">{{ $proveedor->notas }}</textarea>
                                </div>

                                <div class="mt-3 flex justify-end">
                                    <button class="{{ $secondary }}">Actualizar</button>
                                </div>
                            </form>

                            <div class="mt-4 rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                                <div class="{{ $label }}">Productos suministrados</div>
                                <div class="mt-2 max-h-48 space-y-2 overflow-y-auto pr-1">
                                    @forelse ($proveedor->inventarioItems as $item)
                                        <div class="rounded-xl bg-white p-3 text-sm">
                                            <div class="flex justify-between gap-3 font-black">
                                                <span>{{ $item->nombre }}</span>
                                                <span>${{ number_format((float) $item->pivot->precio_unitario, 2) }}</span>
                                            </div>
                                            <div class="mt-1 text-xs font-bold text-[#6d82a5]">
                                                {{ $item->pivot->unidad_compra ?: 'Sin unidad de compra' }}
                                                @if ($item->pivot->cantidad_presentacion)
                                                    · contiene {{ number_format((float) $item->pivot->cantidad_presentacion, 2) }} {{ $item->pivot->unidad_presentacion ?: $item->unidad_medida }}
                                                @endif
                                                @if ($item->pivot->es_preferido)
                                                    · proveedor principal
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="rounded-xl border border-dashed border-[#cfe0f4] p-4 text-center text-sm font-bold text-[#6d82a5]">Sin productos asociados.</div>
                                    @endforelse
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="{{ $panel }} p-8 text-center font-black text-[#6d82a5]">No hay proveedores con esos filtros.</div>
                    @endforelse

                    <div class="lg:col-span-2">{{ $proveedores->links() }}</div>
                </section>
            </section>
        </main>
    </div>
</x-layouts::app>
