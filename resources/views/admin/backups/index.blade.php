<x-layouts::app title="Respaldos">
    @php
        $currentTeam = request()->route('current_team');
        $statusClasses = [
            'COMPLETADO' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'FALLIDO' => 'bg-rose-50 text-rose-700 border-rose-200',
            'EN_PROCESO' => 'bg-amber-50 text-amber-700 border-amber-200',
            'PENDIENTE' => 'bg-slate-100 text-slate-700 border-slate-200',
        ];
        $healthTone = match ($health['overall']) {
            'OK' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'WARN' => 'bg-amber-50 text-amber-700 border-amber-200',
            default => 'bg-rose-50 text-rose-700 border-rose-200',
        };
        $formatBytes = static function (?int $bytes): string {
            $bytes ??= 0;
            if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2).' GB';
            if ($bytes >= 1048576) return number_format($bytes / 1048576, 2).' MB';
            if ($bytes >= 1024) return number_format($bytes / 1024, 1).' KB';
            return $bytes.' B';
        };
    @endphp

    <div class="min-h-screen bg-[#eef4fb] px-3 py-4 text-[#10264a] lg:px-6">
        <main class="mx-auto max-w-7xl space-y-4">
            @include('admin.partials.flash')

            <section class="rounded-2xl border border-white/80 bg-white p-5 shadow-[0_18px_50px_rgba(16,38,74,0.10)]">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex flex-wrap gap-2">
                            <span class="rounded-full bg-[#edf4ff] px-3 py-1 text-xs font-black uppercase tracking-wide text-[#154a9a]">Proteccion de datos</span>
                            <span class="rounded-full border px-3 py-1 text-xs font-black uppercase {{ $healthTone }}">Sistema {{ $health['overall'] }}</span>
                        </div>
                        <h1 class="mt-3 text-3xl font-black">Respaldos reales</h1>
                        <p class="mt-1 max-w-3xl text-sm font-semibold text-[#52698f]">Protege MySQL y los archivos privados del restaurante. Cada respaldo puede comprobarse mediante una restauracion temporal antes de marcarse como valido.</p>
                    </div>

                    <form method="POST" action="{{ route('admin.crud.store', ['current_team' => $currentTeam, 'resource' => 'respaldos']) }}" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Creando y verificando...';">
                        @csrf
                        <button type="submit" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-[#10264a] px-5 text-sm font-black text-white shadow-[0_14px_30px_rgba(16,38,74,0.22)] transition hover:-translate-y-0.5 disabled:cursor-wait disabled:opacity-70">
                            Crear respaldo ahora
                        </button>
                    </form>
                </div>
            </section>

            <section class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-sm">
                    <div class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Ultimo respaldo valido</div>
                    <div class="mt-2 text-xl font-black text-[#10264a]">{{ $lastCompleted?->terminado_at?->format('d/m/Y H:i') ?? 'Pendiente' }}</div>
                    <div class="mt-1 text-sm font-bold text-[#52698f]">{{ $lastCompleted ? $formatBytes((int) $lastCompleted->tamano_bytes) : 'Aun no hay uno completado' }}</div>
                </article>
                <article class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-sm">
                    <div class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Automatico diario</div>
                    <div class="mt-2 text-xl font-black text-[#10264a]">{{ $dailyAt }}</div>
                    <div class="mt-1 text-sm font-bold text-[#52698f]">Tarea programada de Windows</div>
                </article>
                <article class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-sm">
                    <div class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Retencion</div>
                    <div class="mt-2 text-xl font-black text-[#10264a]">{{ $retentionDays }} dias</div>
                    <div class="mt-1 text-sm font-bold text-[#52698f]">Eliminacion automatica de respaldos vencidos</div>
                </article>
                <article class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-sm">
                    <div class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Contenido</div>
                    <div class="mt-2 text-xl font-black text-[#10264a]">MySQL {{ $includeFiles ? '+ archivos' : '' }}</div>
                    <div class="mt-1 text-sm font-bold text-[#52698f]">Restauracion de prueba: {{ $verifyRestore ? 'ACTIVA' : 'DESACTIVADA' }}</div>
                </article>
            </section>

            <section class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_38px_rgba(16,38,74,0.08)]">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-black">Estado rapido</h2>
                        <p class="mt-1 text-sm font-semibold text-[#52698f]">Diagnostico sin mostrar credenciales ni rutas internas sensibles.</p>
                    </div>
                    <a href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => 'sistema-estado']) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#cfe0f4] bg-[#f8fbff] px-4 text-sm font-black text-[#154a9a]">Ver estado completo</a>
                </div>
                <div class="mt-4 grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                    @foreach (collect($health['checks'])->take(6) as $check)
                        @php
                            $checkClass = match ($check['status']) {
                                'OK' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                'WARN' => 'border-amber-200 bg-amber-50 text-amber-800',
                                'ERROR' => 'border-rose-200 bg-rose-50 text-rose-800',
                                default => 'border-slate-200 bg-slate-50 text-slate-700',
                            };
                        @endphp
                        <div class="rounded-xl border p-3 {{ $checkClass }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-black">{{ $check['name'] }}</span>
                                <span class="text-xs font-black">{{ $check['status'] }}</span>
                            </div>
                            <p class="mt-1 text-xs font-bold opacity-80">{{ $check['message'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_14px_38px_rgba(16,38,74,0.08)]">
                <div class="border-b border-[#e6eef8] px-4 py-4">
                    <h2 class="text-xl font-black">Historial de respaldos</h2>
                    <p class="mt-1 text-sm font-semibold text-[#52698f]">Los intentos fallidos tambien se conservan para diagnostico.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#e6eef8] text-sm">
                        <thead class="bg-[#f7faff] text-left text-xs font-black uppercase tracking-wide text-[#6d82a5]">
                            <tr>
                                <th class="px-4 py-3">Fecha</th>
                                <th class="px-4 py-3">Tipo</th>
                                <th class="px-4 py-3">Estado</th>
                                <th class="px-4 py-3">Tamano</th>
                                <th class="px-4 py-3">Verificacion</th>
                                <th class="px-4 py-3">Inicio</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf2f8]">
                            @forelse ($backups as $backup)
                                @php($verification = data_get($backup->metadata, 'verification.status', '—'))
                                <tr class="align-top">
                                    <td class="px-4 py-3 font-black text-[#10264a]">{{ $backup->iniciado_at?->format('d/m/Y H:i:s') ?? $backup->created_at?->format('d/m/Y H:i:s') }}</td>
                                    <td class="px-4 py-3 font-bold text-[#52698f]">{{ $backup->tipo }}</td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-black {{ $statusClasses[$backup->estado] ?? 'border-slate-200 bg-slate-50 text-slate-700' }}">{{ $backup->estado }}</span></td>
                                    <td class="px-4 py-3 font-bold text-[#52698f]">{{ $formatBytes((int) $backup->tamano_bytes) }}</td>
                                    <td class="px-4 py-3 font-black {{ $verification === 'PASSED' ? 'text-emerald-700' : 'text-[#52698f]' }}">{{ $verification }}</td>
                                    <td class="px-4 py-3 text-xs font-bold text-[#52698f]">{{ $backup->iniciadoPor?->name ?? ($backup->tipo === 'AUTOMATICO' ? 'Windows' : 'Sistema') }}</td>
                                </tr>
                                @if ($backup->estado === 'FALLIDO' && $backup->mensaje_error)
                                    <tr class="bg-rose-50/40">
                                        <td colspan="6" class="px-4 py-2 text-xs font-bold text-rose-700">Fallo registrado: {{ $backup->mensaje_error }}</td>
                                    </tr>
                                @endif
                            @empty
                                <tr><td colspan="6" class="px-4 py-10 text-center font-bold text-[#6d82a5]">Todavia no existen respaldos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($backups->hasPages())
                    <div class="border-t border-[#e6eef8] px-4 py-3">{{ $backups->links() }}</div>
                @endif
            </section>

            <section class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sky-900">
                <h2 class="font-black">Proteccion ante falla fisica del disco</h2>
                <p class="mt-1 text-sm font-bold">Por defecto los respaldos quedan en almacenamiento local del servidor. Para la version comercial definitiva conviene configurar <code class="rounded bg-white/70 px-1">BACKUP_DIRECTORY</code> hacia una segunda unidad o disco dedicado; asi una averia del disco principal no elimina aplicacion y respaldos al mismo tiempo.</p>
            </section>

            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900">
                <h2 class="font-black">Restauracion controlada</h2>
                <p class="mt-1 text-sm font-bold">La restauracion no se ejecuta desde el navegador para evitar reemplazar accidentalmente una base activa. El parche instala <code class="rounded bg-white/70 px-1">scripts/restaurar_respaldo.ps1</code>, que exige confirmacion y crea un respaldo de seguridad antes de restaurar.</p>
            </section>
        </main>
    </div>
</x-layouts::app>
