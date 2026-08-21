<x-layouts::auth :title="'Acceso no autorizado'">
    <div class="flex flex-col gap-5 text-center">
        <x-auth-header
            :title="'Acceso no autorizado'"
            :description="$message ?? 'No tienes permiso para entrar a esta pantalla.'"
        />

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-bold text-amber-900">
            La sesion sigue activa, pero tu usuario no tiene permiso para esta seccion.
        </div>

        <a href="{{ route('dashboard') }}" class="inline-flex h-12 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white">
            Volver a mi pantalla
        </a>
    </div>
</x-layouts::auth>
