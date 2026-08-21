<x-layouts::app :title="'Revisar conteo desde foto'">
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
        $filas = max(10, $lineas->count() + 5);
        $recomendacionesFoto = $lineas
            ->filter(fn ($linea) => $linea->item && $linea->stock_fisico !== null && (float) $linea->stock_fisico <= (float) $linea->item->stock_minimo)
            ->map(function ($linea) {
                $objetivo = (float) $linea->item->stock_maximo > 0 ? (float) $linea->item->stock_maximo : (float) $linea->item->stock_minimo;
                return (object) [
                    'item' => $linea->item,
                    'stock_fisico' => (float) $linea->stock_fisico,
                    'cantidad' => max(0, round($objetivo - (float) $linea->stock_fisico, 2)),
                ];
            })
            ->filter(fn ($linea) => $linea->cantidad > 0)
            ->values();
    @endphp

    <div class="min-h-screen bg-[#edf4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1680px] space-y-4">
            @include('admin.partials.flash')
            @include('admin.partials.inventario-nav', ['active' => 'conteos'])

            <section class="{{ $panel }} p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="{{ $label }}">Revision antes de ajustar</p>
                        <h1 class="text-3xl font-black">Conteo fisico desde foto</h1>
                        <p class="mt-1 text-sm font-bold text-[#52698f]">{{ $documento->nombre_original }} / confianza {{ $confianza }}%</p>
                    </div>
                    <a href="{{ route('admin.inventario.conteos', ['current_team' => $currentTeam]) }}" class="inline-flex h-11 items-center rounded-xl border border-[#cfe0f4] bg-white px-4 text-sm font-black text-[#154a9a]">Volver</a>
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
                        <h2 class="text-xl font-black">Verifica que el conteo se lea claro</h2>
                    </div>
                    <div class="max-h-[760px] overflow-auto bg-[#f8fbff] p-3">
                        @if (str_starts_with((string) $documento->mime_type, 'image/'))
                            <img src="{{ $archivoUrl }}" alt="Foto de conteo" class="mx-auto max-h-[720px] w-full rounded-xl object-contain">
                        @else
                            <iframe src="{{ $archivoUrl }}" class="h-[720px] w-full rounded-xl bg-white"></iframe>
                        @endif
                    </div>
                </aside>

                <div class="space-y-4">
                    <form method="POST" action="{{ route('admin.inventario.conteos.documentos.confirmar', ['current_team' => $currentTeam, 'documento' => $documento]) }}" class="{{ $panel }} overflow-hidden" data-critical-form>
                        @csrf
                        <div class="border-b border-[#d9e5f3] p-4">
                            <p class="{{ $label }}">Comparacion sistema vs foto</p>
                            <h2 class="text-2xl font-black">Corrige antes de aplicar</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[940px] text-left text-sm">
                                <thead class="bg-[#f3f7fc] text-xs font-black uppercase tracking-wide text-[#5e7397]">
                                    <tr>
                                        <th class="px-3 py-2">Leido</th>
                                        <th class="px-3 py-2">Insumo</th>
                                        <th class="px-3 py-2">Sistema</th>
                                        <th class="px-3 py-2">Fisico</th>
                                        <th class="px-3 py-2">Diferencia</th>
                                        <th class="px-3 py-2">Nota</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#d9e5f3] bg-white">
                                    @for ($i = 0; $i < $filas; $i++)
                                        @php
                                            $linea = $lineas->get($i);
                                            $dif = $linea?->diferencia;
                                        @endphp
                                        <tr class="{{ $linea?->requiere_revision ? 'bg-amber-50/70' : '' }}">
                                            <td class="px-3 py-2">
                                                <div class="font-black">{{ $linea?->descripcion_original ?? 'Captura manual' }}</div>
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
                                            <td class="px-3 py-2 font-black">{{ $linea?->stock_sistema !== null ? number_format((float) $linea->stock_sistema, 2) : '-' }}</td>
                                            <td class="px-3 py-2"><input type="number" step="0.0001" min="0" name="detalles[{{ $i }}][stock_fisico]" value="{{ $linea?->stock_fisico }}" placeholder="Real" class="{{ $input }}"></td>
                                            <td class="px-3 py-2">
                                                @if ($dif !== null)
                                                    <span class="rounded-full px-3 py-1 text-xs font-black {{ (float) $dif < 0 ? 'bg-red-100 text-red-700' : ((float) $dif > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">{{ number_format((float) $dif, 2) }}</span>
                                                @else
                                                    <span class="text-xs font-black text-[#6d82a5]">Pendiente</span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2"><input name="detalles[{{ $i }}][notas]" value="{{ $linea?->requiere_revision ? 'Revisado desde foto' : 'Detectado desde foto' }}" placeholder="Motivo" class="{{ $input }}"></td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                        <div class="grid gap-3 border-t border-[#d9e5f3] p-4 lg:grid-cols-[1fr_auto]">
                            <textarea name="notas" rows="2" class="{{ $textarea }}" placeholder="Notas generales">Conteo aplicado desde foto revisada.</textarea>
                            <button class="{{ $button }}">Aplicar conteo fisico</button>
                        </div>
                    </form>

                    <section class="{{ $panel }} p-5">
                        <p class="{{ $label }}">Recomendacion de compra</p>
                        <h2 class="text-2xl font-black">Comprar primero</h2>
                        @if ($recomendacionesFoto->isNotEmpty())
                            <div class="mt-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-3">
                                <div class="text-sm font-black text-emerald-800">Detectado desde esta foto</div>
                                <div class="mt-2 grid gap-2 md:grid-cols-2">
                                    @foreach ($recomendacionesFoto as $recomendacion)
                                        <div class="rounded-xl bg-white p-3">
                                            <div class="font-black">{{ $recomendacion->item->nombre }}</div>
                                            <div class="mt-1 text-xs font-bold text-emerald-800">Fisico {{ number_format($recomendacion->stock_fisico, 2) }} / comprar {{ number_format($recomendacion->cantidad, 2) }} {{ $recomendacion->item->unidad_medida }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="mt-3 grid gap-2 md:grid-cols-2">
                            @forelse ($sugerencias->take(8) as $sugerencia)
                                <div class="rounded-xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                                    <div class="font-black">{{ $sugerencia->item->nombre }}</div>
                                    <div class="mt-1 text-xs font-bold text-[#52698f]">Stock {{ number_format((float) $sugerencia->item->stock_disponible, 2) }} / sugerido {{ number_format((float) $sugerencia->cantidad_recomendada, 2) }} {{ $sugerencia->item->unidad_medida }}</div>
                                </div>
                            @empty
                                <div class="rounded-xl border border-dashed border-[#cfe0f4] p-5 text-center text-sm font-black text-[#52698f]">Sin compras urgentes con el consumo actual.</div>
                            @endforelse
                        </div>
                    </section>
                </div>
            </section>
        </main>
    </div>
</x-layouts::app>
