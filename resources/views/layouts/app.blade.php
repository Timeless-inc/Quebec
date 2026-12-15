<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="upload-limits" content='{{ json_encode(array(
            "image" => config("validation.file_limits.image_upload_max_kb"),
            "pdf" => config("validation.file_limits.pdf"),
            "total" => config("validation.file_limits.total_per_request_kb"),
            "image_target_max_width" => config("validation.file_limits.image_target_max_width"),
            "client_warning_kb" => config("validation.file_limits.client_warning_kb"),
            "image_max_pixels" => config("validation.file_limits.image_max_pixels"),
            "client_max_pixels" => config("validation.file_limits.client_max_pixels"),
            "client_compress_trigger_kb" => config("validation.file_limits.client_compress_trigger_kb")
        )) }}'>
        @auth
            <meta name="user-id" content="{{ auth()->id() }}">
            <meta name="user-role" content="{{ auth()->user()->role }}">
        @endauth

        <title>{{ config('app.name', 'SRE') }}</title>

        <!-- Sidebar recolhida: aplicada antes da pintura para não piscar ao trocar de página -->
        <script>try { if (localStorage.getItem('sre.cradt.sidebar') === 'collapsed') document.documentElement.dataset.sidebar = 'collapsed'; } catch (e) {}</script>

        <!-- Favicon -->
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

         <!-- Custom CSS -->
        <link rel="stylesheet" href="{{ asset('css/loading-spinner.css') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

        
        <style>
        @media (max-width: 768px) {
            .max-w-7xl {
                padding-left: 1rem !important;
                padding-right: 1rem !important;
            }
            
            header .max-w-7xl {
                padding-left: 1rem !important;
                padding-right: 1rem !important;
            }
        }
        .modal-content {
            background-color: #fff;
        }
        .modal-body {
            background-color: #fff;
        }
        .bg-emerald-700 { background-color: #047857 !important; }
        .bg-red-700 { background-color: #b91c1c !important; }
        .bg-amber-600 { background-color: #d97706 !important; }
        .bg-indigo-700 { background-color: #4338ca !important; }
        .bg-purple-600 { background-color: #9333ea !important; }
        .bg-gray-600 { background-color: #4b5563 !important; }
        .text-white { color: #fff !important; }
        .text-emerald-100 { color: #d1fae5 !important; }
        .text-red-100 { color: #fee2e2 !important; }
        .text-amber-50 { color: #fffbeb !important; }
        .text-indigo-100 { color: #e0e7ff !important; }
        .text-purple-100 { color: #f3e8ff !important; }
        .text-purple-600 { color: #9333ea !important; }
        .text-purple-800 { color: #6b21a8 !important; }
        .bg-purple-50 { background-color: #faf5ff !important; }
        .border-purple-100 { border-color: #f3e8ff !important; }
        .bg-gradient-to-r.from-emerald-600.via-emerald-700.to-green-700,
        .bg-gradient-to-r.from-emerald-600.to-emerald-700 { background: #047857 !important; }
        .bg-gradient-to-r.from-red-600.via-red-700.to-pink-700,
        .bg-gradient-to-r.from-red-600.to-red-700,
        .bg-gradient-to-r.from-red-600.to-rose-600 { background: #b91c1c !important; }
        .bg-gradient-to-r.from-pink-600.via-pink-700.to-rose-700,
        .bg-gradient-to-r.from-pink-600.to-pink-700 { background: #be185d !important; }
        .bg-gradient-to-r.from-amber-500.to-orange-600 { background: #d97706 !important; }
        .bg-gradient-to-r.from-purple-600.to-indigo-600 { background: #9333ea !important; }
        .bg-gradient-to-r.from-gray-500.to-gray-600 { background: #4b5563 !important; }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body class="font-sans antialiased">
        @php
            // Seções do painel (sidebar e abas), por perfil: Diretor Geral, aluno ou cargo dinâmico. A seção atual vem da rota; telas fora delas não destacam nenhuma.
            $usuario = auth()->user();
            $secao = fn (string $rotulo, string $icone, string $href) => compact('rotulo', 'icone', 'href');
            if ($usuario->isDiretorGeral()) {
                $secoes = [
                    'dashboard' => $secao('Dashboard', 'fa-home', route('diretor-geral.dashboard')),
                    'relatorios' => $secao('Relatórios', 'fa-chart-bar', route('diretor-geral.reports')),
                    'usuarios' => $secao('Usuários', 'fa-users', route('diretor-geral.users.index')),
                    'cargos' => $secao('Gerenciar cargos', 'fa-user-tag', route('cargos.index')),
                ];
            } elseif (\App\Models\Role::where('label', $usuario->role)->exists()) {
                $cargo = ['cargoSlug' => $usuario->getRouteSlug()];
                $secoes = [
                    'dashboard' => $secao('Dashboard', 'fa-home', route('painel.dashboard', $cargo)),
                    'relatorios' => $secao('Relatórios', 'fa-chart-bar', route('painel.reports', $cargo)),
                ];
                if ($usuario->pode('administrar')) {
                    $secoes['usuarios'] = $secao('Usuários', 'fa-users', route('diretor-geral.users.index'));
                }
            } else {
                $secoes = [
                    'dashboard' => $secao('Dashboard', 'fa-home', route('dashboard')),
                    'novo' => $secao('Novo requerimento', 'fa-file-medical', route('application')),
                    'eventos' => $secao('Eventos', 'fa-calendar-alt', route('aluno.events')),
                    'perfil' => $secao('Perfil', 'fa-user', route('profile.edit')),
                    // Só vira guia (sem item na sidebar); fecha quando o requerimento é corrigido ou excluído.
                    'corrigir' => ['rotulo' => 'Correção', 'soAba' => true],
                ];
            }
            $secaoAtual = match (true) {
                request()->routeIs('dashboard', 'aluno.dashboard', 'diretor-geral.dashboard', 'painel.dashboard') => 'dashboard',
                request()->routeIs('application', 'application.index') => 'novo',
                request()->routeIs('aluno.events') => 'eventos',
                request()->routeIs('profile.*') => 'perfil',
                request()->routeIs('application.edit') => 'corrigir',
                request()->routeIs('diretor-geral.reports', 'painel.reports') => 'relatorios',
                request()->routeIs('diretor-geral.users.*') => 'usuarios',
                request()->routeIs('cargos.*') => 'cargos',
                default => null,
            };
            // Telas sem seção neste perfil (ex.: perfil do Diretor Geral) não viram aba.
            $secaoAtual = isset($secoes[$secaoAtual]) ? $secaoAtual : null;
            $notificacoes = ! $usuario->isDiretorGeral(); // sino na sidebar; o Diretor Geral não usa
        @endphp

        <div class="min-h-screen bg-papel text-tinta" x-data="{
                menu: false,
                collapsed: document.documentElement.dataset.sidebar === 'collapsed',
                toggleCollapse() {
                    this.collapsed = !this.collapsed;
                    if (this.collapsed) document.documentElement.dataset.sidebar = 'collapsed';
                    else delete document.documentElement.dataset.sidebar;
                    try { localStorage.setItem('sre.cradt.sidebar', this.collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
                }
            }" @keydown.escape.window="menu = false">
            <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-semibold focus:text-floresta">Ir para o conteúdo</a>

            @include('layouts.navigation-cradt')

            <div class="sre-main">
                @include('layouts.topbar-cradt')

                <!-- Cabeçalho das telas que ainda usam o slot (formulários, perfil) -->
                @isset($header)
                    <header class="border-b border-musgo/10 bg-white">
                        <div class="sre-container !py-4">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main id="conteudo">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- base de pop-up -->
        
        <div id="popup-notification" class="sre-toast" style="display: none;" role="status" aria-live="polite">
            <span id="popup-message"></span>
            <div id="notification-timer" class="sre-toast-timer"></div>
        </div>

         <!-- Importação do script de notificações -->
        <script src="{{ asset('js/notifications.js') }}"></script>
        
        <!-- Importação do script de Real-time -->
        <script src="{{ asset('js/requerimentos-realtime.js') }}"></script>

        <!-- Script para exibir as notificações -->
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                @if (session('notification'))
                    @if (is_array(session('notification')))
                        showTypedPopupNotification("{{ session('notification.message') }}", "{{ session('notification.type') }}");
                    @else
                        showTypedPopupNotification("{{ session('notification') }}", "success");
                    @endif
                @endif
            });
        </script>
        <!-- Loading Spinner -->
        <x-loading-spinner />

        <!-- Custom JavaScript -->
        <script src="{{ asset('js/form-loading.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        @include('layouts.notificacoes-script')
        @stack('scripts')
    </body>
</html>
