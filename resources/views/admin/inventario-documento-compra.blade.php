<x-layouts::app :title="'Revisar compra desde foto'">
    @php
        $currentTeam = request()->route('current_team');
        $input = 'h-11 w-full rounded-xl border border-[#cfe0f4] bg-white px-3 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $textarea = 'w-full rounded-xl border border-[#cfe0f4] bg-white px-3 py-2 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $label = 'text-[11px] font-black uppercase tracking-wide text-[#5e7397]';
        $panel = 'rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_18px_48px_rgba(16,38,74,0.10)]';
        $button = 'inline-flex h-11 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.20)] transition hover:-translate-y-0.5 active:scale-[0.98]';
        $archivoUrl = route('admin.inventario.documentos.archivo', ['current_team' => $currentTeam, 'documento' => $documento]);
        $avisos = $documento->metadata['avisos'] ?? [];
        $confianza = (int) ($documento->metadata['confianza'] ?? 0);
        $lineas = $documento->lineas->values();
        $filas = max(8, $lineas->count() + 4);
    @endphp

    <div class="min-h-screen bg-[#edf4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1680px] space-y-4">
            @include('admin.partials.flash')
            @include('admin.partials.inventario-nav', ['active' => 'compras'])

            <section class="{{ $panel }} p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="{{ $label }}">Revision antes de guardar</p>
                        <h1 class="text-3xl font-black">Compra desde foto</h1>
                        <p class="mt-1 text-sm font-bold text-[#52698f]">{{ $documento->nombre_original }} / confianza {{ $confianza }}%</p>
                    </div>
                    <a href="{{ route('admin.inventario.compras', ['current_team' => $currentTeam]) }}" class="inline-flex h-11 items-center rounded-xl border border-[#cfe0f4] bg-white px-4 text-sm font-black text-[#154a9a]">Volver</a>
                </div>
                @if ($avisos)
                    <div class="mt-4 grid gap-2 md:grid-cols-2">
                        @foreach ($avisos as $aviso)
                            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-black text-amber-800">{{ $aviso }}</div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="grid gap-4 xl:grid-cols-[520px_1fr]">
                <aside class="{{ $panel }} overflow-hidden">
                    <div class="border-b border-[#d9e5f3] p-4">
                        <p class="{{ $label }}">Foto adjunta</p>
                        <h2 class="text-xl font-black">Confirma que se visualiza bien</h2>
                    </div>
                    <div class="max-h-[760px] overflow-auto bg-[#f8fbff] p-3">
                        @if (str_starts_with((string) $documento->mime_type, 'image/'))
                            <img src="{{ $archivoUrl }}" alt="Foto de compra" class="mx-auto max-h-[720px] w-full rounded-xl object-contain">
                        @else
                            <iframe src="{{ $archivoUrl }}" class="h-[720px] w-full rounded-xl bg-white"></iframe>
                        @endif
                    </div>
                </aside>

                <form method="POST" action="{{ route('admin.inventario.compras.documentos.confirmar', ['current_team' => $currentTeam, 'documento' => $documento]) }}" class="{{ $panel }} overflow-hidden" data-critical-form>
                    @csrf
                    <div class="grid gap-3 border-b border-[#d9e5f3] p-4 lg:grid-cols-4">
                        <select name="proveedor_restaurante_id" class="{{ $input }}">
                            <option value="">Sin proveedor</option>
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor->id }}" @selected($documento->proveedor_restaurante_id === $proveedor->id)>{{ $proveedor->nombre }}</option>
                            @endforeach
                        </select>
                        <select name="inventario_ubicacion_id" class="{{ $input }}">
                            <option value="">Almacen destino</option>
                            @foreach ($ubicacionesInventario as $ubicacion)
                                <option value="{{ $ubicacion->id }}" @selected($documento->inventario_ubicacion_id === $ubicacion->id)>{{ $ubicacion->nombre }}</option>
                            @endforeach
                        </select>
                        <input type="date" name="comprado_at" value="{{ now()->toDateString() }}" required class="{{ $input }}">
                        <input name="factura" placeholder="Factura o ticket" class="{{ $input }}">
                        <input name="forma_pago" placeholder="Forma de pago" class="{{ $input }}">
                        <input type="datetime-local" name="recibido_at" class="{{ $input }}">
                        <input type="number" step="0.01" min="0" name="impuestos" placeholder="Impuestos" class="{{ $input }}">
                        <input type="number" step="0.01" min="0" name="descuentos" placeholder="Descuento" class="{{ $input }}">
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1120px] text-left text-sm">
                            <thead class="bg-[#f3f7fc] text-xs font-black uppercase tracking-wide text-[#5e7397]">
                                <tr>
                                    <th class="px-3 py-2">Leido</th>
                                    <th class="px-3 py-2">Insumo</th>
                                    <th class="px-3 py-2">Cant.</th>
                                    <th class="px-3 py-2">Presentacion</th>
                                    <th class="px-3 py-2">Costo</th>
                                    <th class="px-3 py-2">Lote / caducidad</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#d9e5f3] bg-white">
                                @for ($i = 0; $i < $filas; $i++)
                                    @php $linea = $lineas->get($i); @endphp
                                    <tr class="{{ $linea?->requiere_revision ? 'bg-amber-50/70' : '' }}">
                                        <td class="px-3 py-2">
                                            <input name="detalles[{{ $i }}][descripcion_original]" value="{{ $linea?->descripcion_original }}" placeholder="Texto leido" class="{{ $input }}">
                                            @if ($linea)
                                                <div class="mt-1 text-[11px] font-black text-[#6d82a5]">Confianza {{ $linea->confianza }}%</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            <select name="detalles[{{ $i }}][inventario_item_id]" class="{{ $input }}">
                                                <option value="">Seleccionar insumo</option>
                                                @foreach ($itemsCatalogo as $item)
                                                    <option value="{{ $item->id }}" @selected((int) ($linea?->inventario_item_id ?? 0) === $item->id)>{{ $item->nombre }} ({{ $item->unidad_medida }})</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="number" step="0.0001" min="0" name="detalles[{{ $i }}][cantidad]" value="{{ $linea?->cantidad }}" placeholder="Cantidad" class="{{ $input }}">
                                            <input name="detalles[{{ $i }}][unidad_compra]" value="{{ $linea?->unidad }}" placeholder="Caja, kg..." class="{{ $input }} mt-2">
                                        </td>
                                        <td class="px-3 py-2">
                                            <input type="number" step="0.0001" min="0" name="detalles[{{ $i }}][cantidad_presentacion]" value="{{ $linea?->cantidad_presentacion ?: 1 }}" placeholder="Contiene" class="{{ $input }}">
                                            <select name="detalles[{{ $i }}][unidad_presentacion]" class="{{ $input }} mt-2">
                                                <option value="">Unidad stock</option>
                                                @foreach (['piezas', 'gramos', 'kilogramos', 'mililitros', 'litros'] as $unidad)
                                                    <option value="{{ $unidad }}" @selected(($linea?->unidad_presentacion ?? '') === $unidad)>{{ ucfirst($unidad) }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-3 py-2"><input type="number" step="0.0001" min="0" name="detalles[{{ $i }}][costo_unitario]" value="{{ $linea?->costo_unitario }}" placeholder="$ compra" class="{{ $input }}"></td>
                                        <td class="px-3 py-2">
                                            <input name="detalles[{{ $i }}][lote]" placeholder="Lote" class="{{ $input }}">
                                            <input type="date" name="detalles[{{ $i }}][fecha_caducidad]" class="{{ $input }} mt-2">
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    <div class="grid gap-3 border-t border-[#d9e5f3] p-4 lg:grid-cols-[1fr_auto]">
                        <textarea name="notas" rows="2" class="{{ $textarea }}" placeholder="Notas de la compra">Registrada desde foto revisada.</textarea>
                        <button class="{{ $button }}">Confirmar y guardar gasto</button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</x-layouts::app>
