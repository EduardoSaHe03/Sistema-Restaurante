<x-layouts::auth :title="'Sesion vencida'">
    <div class="flex flex-col gap-5 text-center">
        <x-auth-header
            :title="'Sesion vencida'"
            :description="'La sesion o el token de seguridad ya no es valido. Esto puede pasar despues de dejar una tableta abierta mucho tiempo.'"
        />

        <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm font-bold text-sky-900">
            Recarga la pantalla o inicia sesion nuevamente. No se enviara otra redireccion automatica desde esta pagina.
        </div>

        <div class="grid gap-2 sm:grid-cols-2">
            <button type="button" onclick="window.location.reload()" class="h-12 rounded-xl border border-[#d9e5f3] bg-white px-4 text-sm font-black text-[#10264a]">
                Recargar
            </button>
            <a href="{{ route('login') }}" class="inline-flex h-12 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white">
                Iniciar sesion
            </a>
        </div>
    </div>
</x-layouts::auth>
