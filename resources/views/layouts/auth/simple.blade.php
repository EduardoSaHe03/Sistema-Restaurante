<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#102A43] antialiased">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-[radial-gradient(circle_at_top,_rgba(197,157,95,0.24),_transparent_34%),#102A43] p-6 md:p-10">
            <div class="flex w-full max-w-sm flex-col gap-5">
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                    <span class="flex h-32 w-32 items-center justify-center rounded-lg border border-[#C59D5F]/35 bg-black shadow-2xl shadow-black/40">
                        <x-app-logo-icon class="size-28 rounded-md" />
                    </span>
                    <span class="sr-only">Restaurante Restaurante Demo</span>
                </a>
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
