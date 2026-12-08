{{-- Sidebar do painel (equipe e aluno): as seções vêm do layout em $secoes e $secaoAtual; a primeira é o início. Em telas menores que 1024px vira gaveta (estado "menu" do layout). --}}
<aside id="sre-sidebar" class="sre-sidebar" :data-open="menu" aria-label="Menu principal">
    <div class="sre-sidebar-topo">
        <a href="{{ collect($secoes)->first()['href'] }}" class="block rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lima"
            aria-label="SRE, Sistema de Requerimento Estudantil. Ir para o dashboard">
            <img src="/img/sre/sre-horizontal-negativo.svg" alt="" class="sre-logo-full h-12 w-auto">
            <img src="/img/sre/sre-simbolo-negativo.svg" alt="" class="sre-logo-mark h-11 w-auto">
        </a>
        <button type="button" class="hidden h-10 w-10 shrink-0 place-items-center rounded-lg text-white/85 hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lima lg:grid"
            @click="toggleCollapse()" aria-controls="sre-sidebar" :aria-expanded="(!collapsed).toString()" :title="collapsed ? 'Expandir menu' : 'Recolher menu'">
            <i class="fas" :class="collapsed ? 'fa-angle-double-right' : 'fa-angle-double-left'" aria-hidden="true"></i>
            <span class="sr-only" x-text="collapsed ? 'Expandir menu' : 'Recolher menu'"></span>
        </button>
        <button type="button" class="grid h-10 w-10 shrink-0 place-items-center rounded-lg text-white/85 hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lima lg:hidden"
            @click="menu = false">
            <i class="fas fa-times" aria-hidden="true"></i><span class="sr-only">Fechar menu</span>
        </button>
    </div>

    <nav class="relative z-10 min-h-0 flex-1 overflow-y-auto !px-3 !pt-6" aria-label="Seções do painel">
        <ul class="m-0 flex list-none flex-col gap-1.5 !p-0">
            @foreach(collect($secoes)->reject(fn ($s) => $s['soAba'] ?? false) as $chave => $secao)
                <li>
                    <a href="{{ $secao['href'] }}" title="{{ $secao['rotulo'] }}" class="sre-nav-link" @if($chave === $secaoAtual) aria-current="page" @endif>
                        <i class="fas {{ $secao['icone'] }} w-5 text-center text-lg" aria-hidden="true"></i><span class="sre-nav-label">{{ $secao['rotulo'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Símbolo ampliado e cortado pela borda, a 7% de branco (textura de fundo do Manual de Marca). --}}
    <img src="/img/sre/sre-simbolo-mono-branco.svg" alt="" aria-hidden="true"
        class="pointer-events-none absolute -bottom-10 -left-16 w-72 max-w-none opacity-[0.07]">

    {{-- Usuário: Perfil e Sair abrem para cima, dentro da própria sidebar (também funciona recolhida). --}}
    <div x-data="{ aberto: false }" @click.outside="aberto = false" @keydown.escape.window="if (aberto) { aberto = false; $refs.botaoUsuario.focus() }"
        class="relative z-10 border-t border-white/10 !p-3">
        @if($notificacoes ?? false)
            {{-- Sino: o contador, a lista e os estados são desenhados por layouts/notificacoes-script.blade.php (dados vêm do polling de public/js/notifications.js). --}}
            <div class="!pb-1" @keydown.escape.window="sreFecharNotificacoes(true)">
                <button type="button" id="notification-button" onclick="sreAlternarNotificacoes()" aria-haspopup="true" aria-expanded="false" aria-controls="notification-list"
                    title="Notificações" class="sre-nav-link relative w-full aria-expanded:bg-white/10">
                    <span id="notification-icon-bell" class="w-5 text-center text-lg" aria-hidden="true"><i class="far fa-bell"></i></span>
                    <span class="sre-nav-label" aria-hidden="true">Notificações</span>
                    <span id="notification-label" class="sr-only">Notificações</span>
                    <span id="notification-count" class="sre-notif-contador" style="display: none;" aria-hidden="true"></span>
                </button>

            <section id="notification-list" aria-label="Notificações" style="display: none;"
                class="sre-pop sre-notif-painel fixed z-50 flex flex-col overflow-hidden rounded-2xl !border border-musgo/15 bg-white text-tinta">
                <header class="flex items-center justify-between !gap-3 border-b border-musgo/10 bg-papel !px-4 !py-3">
                    <h2 class="m-0 text-base font-bold text-floresta">Notificações</h2>
                    <p id="notification-resumo" class="m-0 rounded-full bg-menta px-2.5 py-0.5 text-xs font-bold text-floresta" role="status"></p>
                </header>
                <ul id="notifications" class="sre-notif-lista m-0 min-h-0 flex-1 list-none divide-y divide-musgo/10 overflow-y-auto overscroll-contain !p-0" aria-busy="true">
                    @foreach(range(1, 3) as $i)
                        <li class="flex animate-pulse !gap-3 !p-4" aria-hidden="true">
                            <span class="h-9 w-9 shrink-0 rounded-xl bg-menta"></span>
                            <span class="flex-1 space-y-2"><span class="block h-3 w-2/3 rounded bg-menta"></span><span class="block h-3 w-full rounded bg-menta/70"></span></span>
                        </li>
                    @endforeach
                </ul>
            </section>
            </div>
        @endif
        <div id="sre-menu-usuario" x-show="aberto" x-cloak class="flex flex-col !gap-1 !pb-1">
            <a href="{{ route('profile.edit') }}" title="Perfil" class="sre-nav-link">
                <i class="fas fa-id-card w-5 text-center text-lg" aria-hidden="true"></i><span class="sre-nav-label">Perfil</span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" title="Sair" class="sre-nav-link w-full">
                    <i class="fas fa-sign-out-alt w-5 text-center text-lg" aria-hidden="true"></i><span class="sre-nav-label">Sair</span>
                </button>
            </form>
        </div>
        <button type="button" x-ref="botaoUsuario" @click="aberto = !aberto" :aria-expanded="aberto.toString()" aria-controls="sre-menu-usuario"
            title="Olá, {{ Auth::user()->username }}" class="sre-nav-link w-full">
            <i class="fas fa-user-circle w-5 text-center text-lg" aria-hidden="true"></i>
            <span class="sre-nav-label min-w-0 truncate">Olá, <strong class="font-bold text-white">{{ Auth::user()->username }}</strong></span>
            <i class="sre-nav-label fas ml-auto text-[11px]" :class="aberto ? 'fa-chevron-down' : 'fa-chevron-up'" aria-hidden="true"></i>
        </button>
    </div>
</aside>

<div x-show="menu" x-cloak class="fixed inset-0 z-30 bg-floresta/60 lg:hidden" @click="menu = false" aria-hidden="true"></div>
