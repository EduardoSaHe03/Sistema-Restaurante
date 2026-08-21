<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Acceso al restaurante')" :description="__('Personal autorizado con usuario y contrasena')" />

        <x-auth-session-status class="text-center" :status="session('status')" />

        @if ($teamInvitation)
            <x-team-invitation-alert :invitation="$teamInvitation" :action="__('Log in')" />
        @endif

        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <input type="hidden" name="auth_mode" value="personal">

            <flux:input
                name="login"
                :label="__('Nombre de usuario')"
                :value="old('login')"
                type="text"
                required
                autofocus
                autocomplete="username"
                placeholder="admin, caja, cocina..."
            />

            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Contrasena')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Contrasena')"
                    maxlength="255"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </flux:link>
                @endif
            </div>

            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                    {{ __('Entrar') }}
                </flux:button>
            </div>
        </form>

        <div class="text-sm text-center text-zinc-600 dark:text-zinc-400">
            Acceso exclusivo para personal autorizado. Los meseros ingresan desde la aplicacion de tablets.
        </div>
    </div>
</x-layouts::auth>
