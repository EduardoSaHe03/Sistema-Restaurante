<x-layouts::auth :title="'Error interno'">
    <div class="flex flex-col gap-5 text-center">
        <x-auth-header
            :title="'No se pudo completar la accion'"
            :description="'El sistema registro el problema. Recarga la pantalla o vuelve al inicio de sesion si la sesion vencio.'"
        />

        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-800">
            No se redirigio automaticamente para evitar ciclos. Si el problema continua, revisa el registro del servidor.
        </div>

        <div class="grid gap-2 sm:grid-cols-2">
            <a href="{{ route('home') }}" class="inline-flex h-12 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white">
                Ir al inicio
            </a>
            <a href="{{ route('login') }}" class="inline-flex h-12 items-center justify-center rounded-xl border border-[#d9e5f3] bg-white px-4 text-sm font-black text-[#10264a]">
                Ir al login
            </a>
        </div>
    </div>
</x-layouts::auth>
