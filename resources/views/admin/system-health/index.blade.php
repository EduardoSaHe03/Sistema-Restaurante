<x-layouts::app title="Estado del sistema">
    @php
        $currentTeam = request()->route('current_team');
        $overallClass = match ($health['overall']) {
            'OK' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'WARN' => 'border-amber-200 bg-amber-50 text-amber-800',
            default => 'border-rose-200 bg-rose-50 text-rose-800',
        };
    @endphp

    <div class="min-h-screen bg-[#eef4fb] px-3 py-4 text-[#10264a] lg:px-6">
        <main class="mx-auto max-w-6xl space-y-4">
            @include('admin.partials.flash')

            <section class="rounded-2xl border border-white/80 bg-white p-5 shadow-[0_18px_50px_rgba(16,38,74,0.10)]">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="inline-flex rounded-full border px-3 py-1 text-xs font-black uppercase {{ $overallClass }}">Estado general: {{ $health['overall'] }}</span>
                        <h1 class="mt-3 text-3xl font-black">Estado del sistema</h1>
                        <p class="mt-1 text-sm font-semibold text-[#52698f]">Comprobaciones operativas sin exponer contrasenas, SQL ni rutas sensibles.</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => 'respaldos']) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#cfe0f4] bg-[#f8fbff] px-4 text-sm font-black text-[#154a9a]">Respaldos</a>
                        <a href="{{ request()->url() }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white">Comprobar otra vez</a>
                    </div>
                </div>
            </section>

            <section class="grid gap-3 md:grid-cols-2">
                @foreach ($health['checks'] as $check)
                    @php
                        $checkClass = match ($check['status']) {
                            'OK' => 'border-emerald-200 bg-emerald-50',
                            'WARN' => 'border-amber-200 bg-amber-50',
                            'ERROR' => 'border-rose-200 bg-rose-50',
                            default => 'border-slate-200 bg-slate-50',
                        };
                        $badgeClass = match ($check['status']) {
                            'OK' => 'bg-emerald-700 text-white',
                            'WARN' => 'bg-amber-600 text-white',
                            'ERROR' => 'bg-rose-700 text-white',
                            default => 'bg-slate-600 text-white',
                        };
                    @endphp
                    <article class="rounded-2xl border p-4 {{ $checkClass }}">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-lg font-black text-[#10264a]">{{ $check['name'] }}</h2>
                            <span class="rounded-full px-2.5 py-1 text-xs font-black {{ $badgeClass }}">{{ $check['status'] }}</span>
                        </div>
                        <p class="mt-2 text-sm font-bold text-[#52698f]">{{ $check['message'] }}</p>
                    </article>
                @endforeach
            </section>

            <p class="text-center text-xs font-bold text-[#7b8cab]">Ultima comprobacion: {{ \Illuminate\Support\Carbon::parse($health['checked_at'])->format('d/m/Y H:i:s') }}</p>
        </main>
    </div>
</x-layouts::app>
