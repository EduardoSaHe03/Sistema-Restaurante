@php
    $currentTeam = request()->route('current_team');
    $dailyLinks = [
        ['key' => 'existencias', 'icon' => 'RE', 'label' => 'Resumen', 'route' => 'admin.inventario.index'],
        ['key' => 'compras', 'icon' => 'RC', 'label' => 'Recibir compra', 'route' => 'admin.inventario.compras'],
        ['key' => 'sugerencias', 'icon' => 'LC', 'label' => 'Lista de compra', 'route' => 'admin.inventario.sugerencias'],
        ['key' => 'conteos', 'icon' => 'CI', 'label' => 'Contar inventario', 'route' => 'admin.inventario.conteos'],
    ];
    $configLinks = [
        ['key' => 'insumos', 'icon' => 'PI', 'label' => 'Productos e insumos', 'route' => 'admin.inventario.insumos'],
        ['key' => 'recetas', 'icon' => 'RT', 'label' => 'Recetas', 'route' => 'admin.inventario.recetas'],
        ['key' => 'proveedores', 'icon' => 'PV', 'label' => 'Proveedores', 'route' => 'admin.inventario.proveedores'],
    ];
@endphp

<style>
    .inventory-tabs { display: flex; flex-wrap: wrap; gap: .5rem; overflow-x: auto; padding-bottom: .15rem; }
    .inventory-tab { display: inline-flex; align-items: center; gap: .45rem; white-space: nowrap; border: 1px solid #cfe0f4; background: #fff; color: #154a9a; border-radius: .85rem; padding: .55rem .8rem; font-size: .78rem; font-weight: 900; transition: .18s ease; }
    .inventory-tab:hover { transform: translateY(-1px); background: #eef5ff; }
    .inventory-tab.is-active { background: #10264a; color: white; border-color: #10264a; box-shadow: 0 14px 30px rgba(16, 38, 74, .18); }
    .inventory-tab-icon { display: grid; height: 1.6rem; min-width: 1.6rem; place-items: center; border-radius: .55rem; background: #eef5ff; color: #154a9a; font-size: .64rem; font-weight: 1000; }
    .inventory-tab.is-active .inventory-tab-icon { background: rgba(255,255,255,.16); color: white; }
    .inventory-settings > summary { list-style: none; }
    .inventory-settings > summary::-webkit-details-marker { display: none; }
</style>

<div class="rounded-2xl border border-[#d9e5f3] bg-white p-3 shadow-[0_14px_34px_rgba(16,38,74,0.08)]">
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <div>
            <div class="text-[11px] font-black uppercase tracking-wide text-[#5e7397]">Inventario diario</div>
            <div class="inventory-tabs mt-2">
                @foreach ($dailyLinks as $link)
                    <a
                        href="{{ route($link['route'], ['current_team' => $currentTeam]) }}"
                        class="inventory-tab {{ ($active ?? 'existencias') === $link['key'] ? 'is-active' : '' }}"
                    >
                        <span class="inventory-tab-icon">{{ $link['icon'] }}</span>
                        <span>{{ $link['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <details class="inventory-settings">
            <summary class="inline-flex h-11 cursor-pointer items-center justify-center rounded-xl border border-[#cfe0f4] bg-[#f8fbff] px-4 text-sm font-black text-[#154a9a] transition hover:border-[#154a9a] hover:bg-[#eef5ff]">
                Configuracion de inventario
            </summary>
            <div class="inventory-tabs mt-3 xl:justify-end">
                @foreach ($configLinks as $link)
                    <a
                        href="{{ route($link['route'], ['current_team' => $currentTeam]) }}"
                        class="inventory-tab {{ ($active ?? 'existencias') === $link['key'] ? 'is-active' : '' }}"
                    >
                        <span class="inventory-tab-icon">{{ $link['icon'] }}</span>
                        <span>{{ $link['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </details>
    </div>
</div>
