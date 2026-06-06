<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <!-- Google Fonts & Material Symbols for MySaaS Theme -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap">
    </head>
    <body class="bg-mesh text-on-surface font-body-md text-body-md min-h-svh flex items-center justify-center p-6 antialiased">
        <main class="w-full max-w-[440px] relative">
            <!-- Floating accent elements -->
            <div class="absolute -top-12 -left-12 w-24 h-24 bg-primary/10 rounded-full blur-2xl floating pointer-events-none"></div>
            <div class="absolute -bottom-12 -right-12 w-32 h-32 bg-secondary/10 rounded-full blur-2xl floating pointer-events-none" style="animation-delay: -1.5s;"></div>

            <div class="glass-effect rounded-xl p-6 sm:p-8 shadow-sm relative overflow-hidden">
                <!-- Brand -->
                <div class="flex flex-col items-center text-center mb-6">
                    <a href="{{ route('home') }}" wire:navigate class="inline-flex items-center justify-center w-16 h-16 mb-2 rounded-2xl bg-primary text-on-primary shadow-lg transition-transform hover:scale-105">
                        <x-app-logo-icon class="w-8 h-8" />
                    </a>
                </div>

                {{ $slot }}
            </div>

            <!-- Footer links -->
            <footer class="mt-6 flex justify-center gap-6 font-label-caps text-label-caps text-outline">
                <a class="hover:text-primary transition-colors" href="#">{{ __('Privacidad') }}</a>
                <a class="hover:text-primary transition-colors" href="#">{{ __('Términos') }}</a>
                <a class="hover:text-primary transition-colors" href="#">{{ __('Soporte') }}</a>
            </footer>
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
