@if ($adminShell ?? false)
    <x-layouts::app.sidebar :title="$title ?? null">
        @yield('content')
    </x-layouts::app.sidebar>
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $htmlClass ?? 'dark' }}">
    <head>
        @include('partials.head')

        @isset($refreshSeconds)
            <meta http-equiv="refresh" content="{{ $refreshSeconds }}">
        @endisset
    </head>

    <body
        class="{{ $bodyClass ?? 'min-h-screen bg-[#0b0b0c] text-white antialiased' }}"
        @if (request()->routeIs('mesero.*')) data-touch-keyboard-disabled @endif
    >
        @if ($showHeader ?? true)
        <header class="sticky top-0 z-20 border-b border-white/10 bg-black/90 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="h-12 w-12 rounded-md object-contain">
                    <div>
                        <div class="text-base font-semibold leading-tight">Restaurante Restaurante Demo</div>
                        <div class="text-xs uppercase tracking-wide text-zinc-400">{{ auth()->user()->role?->nombre }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <div class="text-sm font-medium">{{ auth()->user()->name }}</div>
                        <div class="text-xs text-zinc-400">Modo tablet</div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-md border border-white/15 px-4 py-3 text-sm font-semibold text-white active:scale-95">
                            Salir
                        </button>
                    </form>
                </div>
            </div>
        </header>
        @endif

        <main class="{{ $mainClass ?? 'mx-auto min-h-[calc(100vh-73px)] max-w-7xl px-4 py-5' }}">
            @if (session('status'))
                <div class="mb-4 rounded-lg border border-emerald-400/30 bg-emerald-500/15 px-4 py-3 text-sm font-medium text-emerald-100">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-lg border border-red-400/30 bg-red-500/15 px-4 py-3 text-sm font-medium text-red-100">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
        @include('partials.touch-keyboard-viewport')
    </body>
</html>
@endif
