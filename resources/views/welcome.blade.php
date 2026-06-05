{{-- Landing page: Schedulify (Lumina SaaS design system) --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Schedulify | Centraliza tus reservas</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-background text-on-surface font-body-md text-body-md overflow-x-hidden">

    {{-- Brand mark used in header & footer --}}
    @php
        $brandMark = <<<'SVG'
            <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-primary text-on-primary shadow-lg">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
                    <rect x="3" y="4" width="18" height="18" rx="3"/>
                    <path d="M16 2v4M8 2v4M3 10h18"/>
                    <path d="m9 16 2 2 4-4"/>
                </svg>
            </span>
        SVG;
    @endphp

    {{-- TopNavBar --}}
    <header class="sticky top-0 z-50 flex justify-between items-center px-4 sm:px-lg py-3 sm:py-md w-full max-w-container-max mx-auto bg-surface/80 backdrop-blur-md border-b border-outline-variant/30 shadow-sm">
        <div class="flex items-center gap-2 sm:gap-md">
            {!! $brandMark !!}
            <span class="text-xl sm:text-headline-md font-headline-md text-primary tracking-tight">Schedulify</span>
        </div>

        <nav class="hidden md:flex gap-xl">
            <a href="#" class="text-primary font-bold border-b-2 border-primary font-body-md text-body-md">Inicio</a>
            <a href="#features" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Funcionalidades</a>
            <a href="#pricing" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Precios</a>
            <a href="#embed" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Integraciones</a>
            <a href="#" class="text-on-surface-variant hover:text-primary transition-colors font-body-md text-body-md">Demo</a>
        </nav>

        <div class="flex items-center gap-2 sm:gap-md">
            @auth
                <a href="{{ route('dashboard') }}"
                   class="text-on-surface-variant hover:text-primary font-body-md text-body-md px-2 sm:px-md py-sm rounded-lg hover:bg-primary-container/10 transition-colors">
                    Dashboard
                </a>
            @else
                @if (Route::has('login'))
                    <a href="{{ route('login') }}"
                       class="text-on-surface-variant hover:text-primary font-body-md text-body-md px-2 sm:px-md py-sm rounded-lg hover:bg-primary-container/10 transition-colors">
                        Log In
                    </a>
                @endif
            @endauth
            <a href="{{ Route::has('register') ? route('register') : '#' }}"
               class="bg-primary hover:bg-primary/90 text-on-primary font-body-md text-body-md px-4 sm:px-lg py-2 sm:py-sm rounded-lg shadow-lg active:scale-95 transition-all">
                Comenzar Gratis
            </a>
        </div>
    </header>

    {{-- Hero Section --}}
    <section class="hero-gradient pt-xl pb-32 px-4 sm:px-lg overflow-visible">
        <div class="max-w-container-max mx-auto text-center relative">
            <div class="inline-flex items-center gap-sm bg-primary-container/10 border border-primary/20 text-primary px-md py-1 rounded-full font-label-caps text-label-caps mb-xl">
                <span class="material-symbols-outlined text-[14px]">bolt</span>
                NUEVA VERSIÓN 2.4 DISPONIBLE
            </div>

            <h1 class="font-display-lg text-display-lg-mobile md:text-display-lg max-w-4xl mx-auto mb-md leading-tight text-on-background">
                Centraliza tus reservas en <span class="text-primary italic">cualquier sitio web</span>
            </h1>

            <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl mx-auto mb-xl">
                La infraestructura de programación más flexible del mundo. Instala un widget potente, gestiona calendarios complejos y escala tu negocio sin límites técnicos.
            </p>

            <div class="flex flex-col sm:flex-row gap-md justify-center mb-24">
                <a href="#" class="bg-primary text-on-primary px-xl py-md rounded-xl font-body-md text-body-md shadow-xl flex items-center justify-center gap-sm active:scale-95 transition-transform">
                    Probar demo
                    <span class="material-symbols-outlined">arrow_forward</span>
                </a>
                <a href="#features" class="bg-surface-container-lowest text-primary border border-outline-variant px-xl py-md rounded-xl font-body-md text-body-md hover:bg-surface-container shadow-sm active:scale-95 transition-transform">
                    Ver funcionalidades
                </a>
            </div>

            {{-- Floating Mockups Container --}}
            <div class="relative h-[400px] lg:h-[600px] w-full">
                {{-- Main Dashboard mockup --}}
                <div class="absolute left-1/2 top-0 -translate-x-1/2 w-full max-w-4xl glass-card rounded-2xl shadow-2xl z-20 border border-outline-variant/30 p-2">
                    <div class="w-full rounded-xl aspect-[16/9] bg-gradient-to-br from-primary-fixed via-surface-container to-surface-container-high overflow-hidden relative">
                        <div class="absolute inset-0 flex">
                            <aside class="hidden md:flex w-48 bg-surface-container-lowest/80 border-r border-outline-variant/40 flex-col gap-sm p-md">
                                <div class="flex items-center gap-sm mb-md">
                                    <div class="w-6 h-6 rounded bg-primary"></div>
                                    <div class="h-2 w-20 bg-outline-variant/60 rounded"></div>
                                </div>
                                <div class="h-2 w-full bg-primary/30 rounded"></div>
                                <div class="h-2 w-3/4 bg-outline-variant/40 rounded"></div>
                                <div class="h-2 w-2/3 bg-outline-variant/40 rounded"></div>
                                <div class="h-2 w-3/4 bg-outline-variant/40 rounded"></div>
                            </aside>
                            <div class="flex-1 p-md flex flex-col gap-md">
                                <div class="flex items-center justify-between">
                                    <div class="h-3 w-32 bg-on-surface/30 rounded"></div>
                                    <div class="h-6 w-24 bg-primary rounded-full"></div>
                                </div>
                                <div class="grid grid-cols-3 gap-md">
                                    <div class="h-16 rounded-lg bg-surface-container-lowest/90 border border-outline-variant/40"></div>
                                    <div class="h-16 rounded-lg bg-surface-container-lowest/90 border border-outline-variant/40"></div>
                                    <div class="h-16 rounded-lg bg-surface-container-lowest/90 border border-outline-variant/40"></div>
                                </div>
                                <div class="flex-1 rounded-lg bg-surface-container-lowest/90 border border-outline-variant/40 p-md flex items-end gap-2">
                                    @foreach([45, 70, 35, 85, 60, 95, 50, 78, 40, 88, 65, 72] as $h)
                                        <div class="flex-1 rounded-sm bg-gradient-to-t from-primary to-secondary" style="height: {{ $h }}%"></div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Calendar Floating Piece --}}
                <div class="absolute -left-12 top-20 w-72 glass-card rounded-xl shadow-xl z-30 hidden lg:block float-animation p-4" style="animation-delay: -1s;">
                    <div class="flex justify-between items-center mb-md">
                        <span class="font-headline-md text-sm">Próximas Citas</span>
                        <span class="material-symbols-outlined text-primary">calendar_today</span>
                    </div>
                    <div class="space-y-sm">
                        <div class="bg-surface-container p-sm rounded-lg flex items-center gap-sm">
                            <div class="w-2 h-8 bg-primary rounded-full"></div>
                            <div>
                                <p class="text-xs font-bold">Consulta de Diseño</p>
                                <p class="text-[10px] opacity-60">14:00 - 15:30</p>
                            </div>
                        </div>
                        <div class="bg-tertiary-container/10 p-sm rounded-lg flex items-center gap-sm border border-tertiary/20">
                            <div class="w-2 h-8 bg-tertiary rounded-full"></div>
                            <div>
                                <p class="text-xs font-bold text-tertiary">Sprint Planning</p>
                                <p class="text-[10px] text-tertiary opacity-80">16:00 - 17:00</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Mobile Vista Piece --}}
                <div class="absolute -right-8 top-10 w-48 glass-card rounded-[2.5rem] shadow-2xl z-30 hidden lg:block float-animation border-4 border-inverse-surface overflow-hidden" style="animation-delay: -3s;">
                    <div class="w-full aspect-[9/16] bg-gradient-to-b from-secondary-fixed to-primary-fixed p-3 flex flex-col gap-2">
                        <div class="flex justify-between items-center">
                            <div class="h-2 w-12 bg-on-surface/40 rounded"></div>
                            <div class="h-3 w-3 rounded-full bg-on-surface/40"></div>
                        </div>
                        <div class="h-3 w-20 bg-on-surface/60 rounded mt-2"></div>
                        <div class="grid grid-cols-7 gap-1 mt-2">
                            @for ($i = 0; $i < 21; $i++)
                                <div class="aspect-square rounded-sm {{ $i === 9 ? 'bg-primary' : 'bg-white/60' }}"></div>
                            @endfor
                        </div>
                        <div class="mt-auto space-y-1">
                            <div class="h-6 rounded bg-white/70 border border-white"></div>
                            <div class="h-6 rounded bg-white/70 border border-white"></div>
                            <div class="h-6 rounded bg-primary"></div>
                        </div>
                    </div>
                </div>

                {{-- Stats Piece --}}
                <div class="absolute left-1/4 -bottom-10 w-64 glass-card rounded-xl shadow-xl z-10 hidden lg:block float-animation" style="animation-delay: -5s;">
                    <div class="p-md text-left">
                        <p class="text-label-caps font-label-caps opacity-60 mb-xs">CRECIMIENTO MENSUAL</p>
                        <p class="text-headline-md text-primary">+124.5%</p>
                        <div class="w-full h-12 mt-md bg-primary/10 rounded overflow-hidden">
                            <div class="h-full bg-primary/40 w-3/4"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features Bento Grid --}}
    <section id="features" class="py-32 px-4 sm:px-lg bg-surface-container-lowest">
        <div class="max-w-container-max mx-auto">
            <div class="mb-xl text-center md:text-left">
                <h2 class="font-display-lg text-display-lg-mobile md:text-display-lg mb-md">Potencia cada reserva</h2>
                <p class="font-body-lg text-body-lg text-on-surface-variant max-w-xl">
                    Herramientas diseñadas para equipos de alto rendimiento que no pueden permitirse errores en su agenda.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-lg h-auto">
                {{-- Large Feature Card --}}
                <div class="md:col-span-2 glass-card p-xl rounded-2xl flex flex-col justify-between group hover:border-primary/30 transition-all cursor-pointer">
                    <div>
                        <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center text-primary mb-lg group-hover:scale-110 transition-transform">
                            <span class="material-symbols-outlined text-3xl">dashboard_customize</span>
                        </div>
                        <h3 class="font-headline-md text-headline-md mb-md">Gestión de espacios inteligente</h3>
                        <p class="font-body-md text-body-md text-on-surface-variant">
                            Visualiza y gestiona múltiples ubicaciones, salas o recursos desde un solo tablero interactivo con actualizaciones en milisegundos.
                        </p>
                    </div>
                    <div class="mt-xl overflow-hidden rounded-xl border border-outline-variant/30 aspect-[16/8] bg-gradient-to-br from-primary-fixed via-surface-container-low to-tertiary-fixed relative group-hover:scale-[1.02] transition-transform duration-700">
                        <div class="absolute inset-0 p-md flex gap-md">
                            <div class="w-1/3 flex flex-col gap-2">
                                <div class="h-3 w-20 bg-on-surface/30 rounded"></div>
                                <div class="flex-1 rounded-lg bg-surface-container-lowest/70 border border-outline-variant/40"></div>
                            </div>
                            <div class="flex-1 rounded-lg bg-surface-container-lowest/70 border border-outline-variant/40 p-md flex items-end gap-1">
                                @foreach([30, 55, 40, 70, 50, 80, 45, 65, 90, 60] as $h)
                                    <div class="flex-1 rounded-sm bg-primary/70" style="height: {{ $h }}%"></div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Small Feature Card --}}
                <div class="glass-card p-xl rounded-2xl group hover:border-secondary/30 transition-all cursor-pointer">
                    <div class="w-12 h-12 bg-secondary/10 rounded-xl flex items-center justify-center text-secondary mb-lg">
                        <span class="material-symbols-outlined text-3xl">history</span>
                    </div>
                    <h3 class="font-headline-md text-headline-md mb-md">Historial en Tiempo Real</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant">
                        Audit trail completo para cada cambio. Quién reservó, cuándo y qué cambios se realizaron al instante.
                    </p>
                    <div class="mt-lg space-y-md">
                        <div class="flex items-center gap-sm opacity-40 group-hover:opacity-100 transition-opacity">
                            <div class="w-8 h-8 rounded-full bg-surface-container"></div>
                            <div class="h-2 w-24 bg-outline-variant rounded-full"></div>
                        </div>
                        <div class="flex items-center gap-sm opacity-40 group-hover:opacity-100 transition-opacity">
                            <div class="w-8 h-8 rounded-full bg-surface-container"></div>
                            <div class="h-2 w-32 bg-outline-variant rounded-full"></div>
                        </div>
                    </div>
                </div>

                {{-- Row 2 --}}
                <div class="glass-card p-xl rounded-2xl group">
                    <div class="w-12 h-12 bg-tertiary/10 rounded-xl flex items-center justify-center text-tertiary mb-lg">
                        <span class="material-symbols-outlined text-3xl">badge</span>
                    </div>
                    <h3 class="font-headline-md text-headline-md mb-md">Roles &amp; Permisos</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant">
                        Control granular para tu equipo. Desde administradores hasta recepcionistas, cada uno ve lo que necesita.
                    </p>
                </div>

                <div class="glass-card p-xl rounded-2xl group">
                    <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center text-primary mb-lg">
                        <span class="material-symbols-outlined text-3xl">api</span>
                    </div>
                    <h3 class="font-headline-md text-headline-md mb-md">API REST &amp; Webhooks</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant">
                        Conecta Schedulify con tu stack existente. Recibe notificaciones en Slack, Zapier o tu propio CRM.
                    </p>
                </div>

                <div class="glass-card p-xl rounded-2xl group">
                    <div class="w-12 h-12 bg-secondary/10 rounded-xl flex items-center justify-center text-secondary mb-lg">
                        <span class="material-symbols-outlined text-3xl">card_membership</span>
                    </div>
                    <h3 class="font-headline-md text-headline-md mb-md">Membresías</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant">
                        Crea programas de fidelización, suscripciones mensuales o créditos para reservas recurrentes sin esfuerzo.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Embeddable Section --}}
    <section id="embed" class="py-32 px-4 sm:px-lg overflow-hidden">
        <div class="max-w-container-max mx-auto grid grid-cols-1 lg:grid-cols-2 gap-xl items-center">
            <div class="order-2 lg:order-1">
                <div class="bg-inverse-surface rounded-2xl p-4 sm:p-lg shadow-2xl relative">
                    <div class="flex items-center gap-sm mb-lg">
                        <div class="w-3 h-3 rounded-full bg-error"></div>
                        <div class="w-3 h-3 rounded-full bg-[#fcd34d]"></div>
                        <div class="w-3 h-3 rounded-full bg-tertiary"></div>
                        <span class="ml-4 font-label-caps text-label-caps text-on-surface-variant/50">index.html — Code Editor</span>
                    </div>
                    <pre class="font-label-caps text-label-caps text-primary-fixed overflow-x-auto"><span class="text-secondary-fixed-dim">&lt;!-- Schedulify Embed Script --&gt;</span>
<span class="text-tertiary-fixed">&lt;script</span> <span class="text-secondary-fixed">src</span>=<span class="text-primary-fixed">"https://mysaas.com/widget.js"</span><span class="text-tertiary-fixed">&gt;&lt;/script&gt;</span>

<span class="text-tertiary-fixed">&lt;div</span> <span class="text-secondary-fixed">id</span>=<span class="text-primary-fixed">"booking-widget"</span>
     <span class="text-secondary-fixed">data-key</span>=<span class="text-primary-fixed">"pk_live_8291..."</span><span class="text-tertiary-fixed">&gt;</span>
<span class="text-tertiary-fixed">&lt;/div&gt;</span></pre>

                    {{-- Floating Preview Card --}}
                    <div class="absolute -bottom-10 -right-4 lg:-right-20 w-64 glass-card p-md rounded-2xl shadow-2xl border-primary/20">
                        <div class="flex items-center gap-md mb-md">
                            <span class="material-symbols-outlined text-primary">check_circle</span>
                            <span class="font-bold text-sm">Widget Instalado</span>
                        </div>
                        <div class="h-1 bg-primary/20 rounded-full w-full">
                            <div class="h-full bg-primary rounded-full w-full"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="order-1 lg:order-2 space-y-lg text-center lg:text-left">
                <span class="text-primary font-bold tracking-widest font-label-caps">IMPLEMENTACIÓN EN SEGUNDOS</span>
                <h2 class="font-display-lg text-display-lg-mobile md:text-display-lg">Funciona en cualquier sitio web</h2>
                <p class="font-body-lg text-body-lg text-on-surface-variant">
                    Simplemente copia y pega una línea de código. Nuestro widget es totalmente responsivo, marca blanca y se adapta automáticamente al diseño de tu web.
                </p>
                <ul class="space-y-md text-left inline-block lg:block">
                    <li class="flex items-center gap-md font-body-md text-body-md text-on-surface">
                        <span class="material-symbols-outlined text-primary">task_alt</span>
                        Soporte para React, Vue, Next.js y HTML puro.
                    </li>
                    <li class="flex items-center gap-md font-body-md text-body-md text-on-surface">
                        <span class="material-symbols-outlined text-primary">task_alt</span>
                        Carga ultrarrápida optimizada para SEO.
                    </li>
                    <li class="flex items-center gap-md font-body-md text-body-md text-on-surface">
                        <span class="material-symbols-outlined text-primary">task_alt</span>
                        Personalización CSS completa desde el panel.
                    </li>
                </ul>
            </div>
         {{-- Pricing Section --}}
    <section id="pricing" class="py-32 px-4 sm:px-lg bg-surface-container">
        <div class="max-w-container-max mx-auto text-center">
            <h2 class="font-display-lg text-display-lg-mobile md:text-display-lg mb-md">Planes que crecen contigo</h2>
            <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl mx-auto mb-24">
                Transparentes, escalables y sin comisiones ocultas por reserva.
            </p>
 
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-lg">
                {{-- Basic --}}
                <div class="bg-surface-container-lowest p-xl rounded-2xl border border-outline-variant/30 flex flex-col items-center hover:shadow-xl transition-shadow">
                    <span class="font-label-caps text-label-caps opacity-60 mb-md">BÁSICO</span>
                    <p class="text-display-lg font-display-lg mb-sm">$0</p>
                    <p class="text-body-sm text-on-surface-variant mb-lg">Para freelancers</p>
                    <div class="w-full h-px bg-outline-variant/30 mb-lg"></div>
                    <ul class="space-y-md text-left w-full mb-xl font-body-sm">
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> 50 reservas/mes</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> 1 calendario</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> Widget básico</li>
                    </ul>
                    <button class="w-full py-md rounded-xl border border-outline text-on-surface font-bold hover:bg-surface-container transition-colors">Empezar</button>
                </div>
 
                {{-- Pro (Popular) --}}
                <div class="bg-surface-container-lowest p-xl rounded-2xl border-2 border-primary flex flex-col items-center relative shadow-2xl md:scale-105 z-10">
                    <div class="absolute -top-4 bg-primary text-on-primary px-lg py-1 rounded-full text-label-caps font-label-caps">MÁS POPULAR</div>
                    <span class="font-label-caps text-label-caps text-primary mb-md">PRO</span>
                    <p class="text-display-lg font-display-lg mb-sm">$29</p>
                    <p class="text-body-sm text-on-surface-variant mb-lg">Para negocios locales</p>
                    <div class="w-full h-px bg-outline-variant/30 mb-lg"></div>
                    <ul class="space-y-md text-left w-full mb-xl font-body-sm">
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> Reservas ilimitadas</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> 5 calendarios</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> Marca blanca (No logo)</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> Pagos integrados</li>
                    </ul>
                    <button class="w-full py-md rounded-xl bg-primary text-on-primary font-bold shadow-lg hover:shadow-primary/20 transition-all">Prueba Gratis</button>
                </div>

                {{-- Business --}}
                <div class="bg-surface-container-lowest p-xl rounded-2xl border border-outline-variant/30 flex flex-col items-center hover:shadow-xl transition-shadow">
                    <span class="font-label-caps text-label-caps opacity-60 mb-md">BUSINESS</span>
                    <p class="text-display-lg font-display-lg mb-sm">$89</p>
                    <p class="text-body-sm text-on-surface-variant mb-lg">Para múltiples sedes</p>
                    <div class="w-full h-px bg-outline-variant/30 mb-lg"></div>
                    <ul class="space-y-md text-left w-full mb-xl font-body-sm">
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> Sedes ilimitadas</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> Roles personalizados</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> Analytics avanzado</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary text-sm">check</span> API REST Acceso</li>
                    </ul>
                    <button class="w-full py-md rounded-xl border border-outline text-on-surface font-bold hover:bg-surface-container transition-colors">Contratar</button>
                </div>

                {{-- Enterprise --}}
                <div class="bg-inverse-surface p-xl rounded-2xl flex flex-col items-center hover:shadow-xl transition-shadow">
                    <span class="font-label-caps text-label-caps text-primary-fixed mb-md">ENTERPRISE</span>
                    <p class="text-headline-md font-display-lg text-on-primary-container mb-sm">Custom</p>
                    <p class="text-body-sm text-primary-fixed opacity-70 mb-lg">Grandes organizaciones</p>
                    <div class="w-full h-px bg-primary-fixed/20 mb-lg"></div>
                    <ul class="space-y-md text-left w-full mb-xl font-body-sm text-on-primary-container">
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary-fixed text-sm">check</span> SLA garantizado</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary-fixed text-sm">check</span> Gestor de cuenta</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary-fixed text-sm">check</span> SSO &amp; SAML</li>
                        <li class="flex items-center gap-sm"><span class="material-symbols-outlined text-primary-fixed text-sm">check</span> Infraestructura dedicada</li>
                    </ul>
                    <button class="w-full py-md rounded-xl bg-surface-container-lowest text-inverse-surface font-bold hover:bg-white transition-colors">Contactar Ventas</button>
                </div>
            </div>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="bg-surface-container-lowest w-full pt-xl pb-lg border-t border-outline-variant/20">
        <div class="w-full max-w-container-max mx-auto px-lg flex flex-col md:flex-row justify-between gap-xl">
            <div class="max-w-sm">
                <div class="flex items-center gap-md mb-md">
                    {!! $brandMark !!}
                    <span class="text-headline-md font-headline-md text-primary">Schedulify</span>
                </div>
                <p class="font-body-sm text-body-sm text-on-surface-variant opacity-80 mb-lg">
                    © {{ date('Y') }} Schedulify Inc. Precision scheduling for modern teams. La solución líder para centralizar y automatizar reservas de servicios de alta gama.
                </p>
                <div class="flex gap-md">
                    <a href="#" class="text-on-surface-variant hover:text-primary transition-colors"><span class="material-symbols-outlined">public</span></a>
                    <a href="#" class="text-on-surface-variant hover:text-primary transition-colors"><span class="material-symbols-outlined">alternate_email</span></a>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-xl">
                <div>
                    <h4 class="font-bold text-on-surface mb-md">Product</h4>
                    <ul class="space-y-sm font-body-sm text-body-sm text-on-surface-variant">
                        <li><a href="#features" class="hover:text-primary">Funcionalidades</a></li>
                        <li><a href="#embed" class="hover:text-primary">Widget Embed</a></li>
                        <li><a href="#" class="hover:text-primary">Calendario</a></li>
                        <li><a href="#" class="hover:text-primary">API</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-on-surface mb-md">Company</h4>
                    <ul class="space-y-sm font-body-sm text-body-sm text-on-surface-variant">
                        <li><a href="#" class="hover:text-primary">Sobre nosotros</a></li>
                        <li><a href="#" class="hover:text-primary">Blog</a></li>
                        <li><a href="#" class="hover:text-primary">Carreras</a></li>
                        <li><a href="#" class="hover:text-primary">Prensa</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-on-surface mb-md">Legal</h4>
                    <ul class="space-y-sm font-body-sm text-body-sm text-on-surface-variant">
                        <li><a href="#" class="hover:text-primary">Privacidad</a></li>
                        <li><a href="#" class="hover:text-primary">Términos</a></li>
                        <li><a href="#" class="hover:text-primary">Cookies</a></li>
                        <li><a href="#" class="hover:text-primary">Seguridad</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-on-surface mb-md">Support</h4>
                    <ul class="space-y-sm font-body-sm text-body-sm text-on-surface-variant">
                        <li><a href="#" class="hover:text-primary">Ayuda</a></li>
                        <li><a href="#" class="hover:text-primary">Documentación</a></li>
                        <li><a href="#" class="hover:text-primary">Estado</a></li>
                        <li><a href="#" class="hover:text-primary">Contacto</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    {{-- Mobile Nav Bar (Bottom) --}}
    <nav class="md:hidden fixed bottom-0 left-0 w-full z-50 flex justify-around items-center p-sm pb-lg bg-surface/90 backdrop-blur-xl border-t border-outline-variant/30 shadow-[0_-4px_12px_rgba(0,0,0,0.05)]">
        <a href="#" class="flex flex-col items-center justify-center text-primary bg-primary-container/30 rounded-full px-4 py-1">
            <span class="material-symbols-outlined">home</span>
            <span class="font-label-caps text-[10px]">Home</span>
        </a>
        <a href="#" class="flex flex-col items-center justify-center text-on-surface-variant">
            <span class="material-symbols-outlined">event_note</span>
            <span class="font-label-caps text-[10px]">Reservas</span>
        </a>
        <a href="#" class="flex flex-col items-center justify-center text-on-surface-variant">
            <span class="material-symbols-outlined">bar_chart</span>
            <span class="font-label-caps text-[10px]">Stats</span>
        </a>
        <a href="#" class="flex flex-col items-center justify-center text-on-surface-variant">
            <span class="material-symbols-outlined">menu</span>
            <span class="font-label-caps text-[10px]">Menu</span>
        </a>
    </nav>

    <script>
        // Subtle hover effect on embed code block
        const codeBlock = document.querySelector('pre');
        if (codeBlock) {
            codeBlock.addEventListener('mouseenter', () => {
                codeBlock.style.transition = 'all 0.3s ease';
                codeBlock.style.textShadow = '0 0 10px rgba(96, 99, 238, 0.4)';
            });
            codeBlock.addEventListener('mouseleave', () => {
                codeBlock.style.textShadow = 'none';
            });
        }

        // Smooth scroll for in-page anchors
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const target = this.getAttribute('href');
                if (target.length > 1) {
                    const el = document.querySelector(target);
                    if (el) {
                        e.preventDefault();
                        el.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });
        });
    </script>
</body>
</html>
