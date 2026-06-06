<x-layouts::auth :title="__('Iniciar sesión')">
    <div class="flex flex-col">
        <!-- Heading -->
        <div class="flex flex-col items-center text-center mb-6">
            <h1 class="font-headline-md text-headline-md text-on-surface mb-1">{{ __('Bienvenido de nuevo') }}</h1>
            <p class="font-body-sm text-body-sm text-on-surface-variant">{{ __('Ingresa tus credenciales para acceder a tu espacio') }}</p>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="text-center mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <!-- Email Address -->
            <div class="space-y-1">
                <label class="font-label-caps text-label-caps text-on-surface-variant px-1" for="email">{{ __('Correo electrónico') }}</label>
                <div class="relative group">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[20px] transition-colors group-focus-within:text-primary">mail</span>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="nombre@empresa.com"
                        class="w-full pl-10 pr-4 py-3 bg-surface-container-lowest border @error('email') border-error @else border-outline-variant @enderror rounded-lg font-body-md text-body-md text-on-surface outline-none transition-all focus:border-primary focus:ring-4 focus:ring-primary/10 placeholder:text-outline-variant"
                    />
                </div>
                @error('email')
                    <p class="px-1 text-body-sm text-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password -->
            <div class="space-y-1" x-data="{ show: false }">
                <div class="flex justify-between items-center px-1">
                    <label class="font-label-caps text-label-caps text-on-surface-variant" for="password">{{ __('Contraseña') }}</label>
                    @if (Route::has('password.request'))
                        <a class="font-label-caps text-label-caps text-primary hover:text-primary-container transition-colors" href="{{ route('password.request') }}" wire:navigate>
                            {{ __('¿Olvidé mi contraseña?') }}
                        </a>
                    @endif
                </div>
                <div class="relative group">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[20px] transition-colors group-focus-within:text-primary">lock</span>
                    <input
                        id="password"
                        name="password"
                        :type="show ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full pl-10 pr-12 py-3 bg-surface-container-lowest border @error('password') border-error @else border-outline-variant @enderror rounded-lg font-body-md text-body-md text-on-surface outline-none transition-all focus:border-primary focus:ring-4 focus:ring-primary/10 placeholder:text-outline-variant"
                    />
                    <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface transition-colors">
                        <span class="material-symbols-outlined text-[20px]" x-text="show ? 'visibility_off' : 'visibility'">visibility</span>
                    </button>
                </div>
                @error('password')
                    <p class="px-1 text-body-sm text-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Remember Me -->
            <div class="flex items-center gap-2 px-1">
                <input id="remember" name="remember" type="checkbox" {{ old('remember') ? 'checked' : '' }} class="w-4 h-4 rounded border-outline-variant text-primary focus:ring-primary/20" />
                <label class="font-body-sm text-body-sm text-on-surface-variant select-none cursor-pointer" for="remember">{{ __('Mantener sesión iniciada') }}</label>
            </div>

            <!-- Submit -->
            <button type="submit" data-test="login-button" class="w-full py-3 bg-primary text-on-primary font-headline-md text-[16px] rounded-lg shadow-sm hover:bg-primary-container active:scale-[0.98] transition-all duration-200">
                {{ __('Iniciar Sesión') }}
            </button>
        </form>

        <!-- Divider -->
        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-outline-variant/30"></div>
            </div>
            <div class="relative flex justify-center">
                <span class="bg-surface-container-lowest px-4 font-label-caps text-label-caps text-outline">{{ __('O continuar con') }}</span>
            </div>
        </div>

        <!-- Google (visual) -->
        <button type="button" class="w-full py-3 bg-surface-container-lowest border border-outline-variant rounded-lg font-body-md text-body-md text-on-surface flex items-center justify-center gap-2 hover:bg-surface-container-low active:scale-[0.98] transition-all duration-200">
            <svg height="20" width="20" viewBox="0 0 24 24" class="mr-1">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"></path>
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"></path>
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"></path>
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.66l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"></path>
            </svg>
            {{ __('Google') }}
        </button>

        @if (Route::has('register'))
            <!-- Create account -->
            <div class="mt-6 pt-6 border-t border-outline-variant/30 text-center">
                <p class="font-body-sm text-body-sm text-on-surface-variant">
                    {{ __('¿No tienes una cuenta?') }}
                    <a class="text-primary font-bold hover:underline underline-offset-4" href="{{ route('register') }}" wire:navigate>{{ __('Crear una cuenta') }}</a>
                </p>
            </div>
        @endif
    </div>
</x-layouts::auth>
