<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <!-- Google Fonts & Material Symbols for Schedulify Theme -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap">
    </head>
    <body class="bg-background text-on-surface font-body-md text-body-md overflow-x-hidden antialiased">
        <div class="hero-gradient flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10 relative overflow-hidden">
            <!-- Decorative light radial glows -->
            <div class="absolute -top-40 -left-40 w-96 h-96 bg-primary/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-secondary/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="flex flex-col items-center gap-3 mb-2 z-10">
                <a href="{{ route('home') }}" class="flex items-center gap-3 font-medium" wire:navigate>
                    <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-primary text-on-primary shadow-lg transition-transform hover:scale-105">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6">
                            <rect x="3" y="4" width="18" height="18" rx="3"/>
                            <path d="M16 2v4M8 2v4M3 10h18"/>
                            <path d="m9 16 2 2 4-4"/>
                        </svg>
                    </span>
                    <span class="text-headline-md font-bold text-primary tracking-tight text-2xl">Schedulify</span>
                </a>
            </div>

            <div class="w-full max-w-md glass-card rounded-2xl border border-outline-variant/30 shadow-xl p-6 sm:p-8 flex flex-col gap-6 z-10">
                {{ $slot }}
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
