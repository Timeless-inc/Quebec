{{-- Barra superior (equipe e aluno): abas de acesso rápido (a primeira já aparece; o "x" só quando há mais de uma). Usuário e notificações ficam na sidebar. --}}
<header class="sre-topbar">
    <button type="button" class="relative grid h-10 w-10 shrink-0 place-items-center rounded-lg text-floresta hover:bg-menta focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-esmeralda lg:hidden"
        @click="menu = true" aria-controls="sre-sidebar" :aria-expanded="menu.toString()">
        <i class="fas fa-bars" aria-hidden="true"></i><span class="sr-only">Abrir menu</span>
        @if($notificacoes ?? false)
            <span id="notification-dot-menu" class="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full bg-red-700 ring-2 ring-white" style="display: none;"><span class="sr-only">(há notificações não lidas)</span></span>
        @endif
    </button>

    <nav x-data="cradtTabs(@js(['userId' => auth()->id(), 'sections' => collect($secoes)->map(fn ($s) => ['label' => $s['rotulo']])->all(), 'current' => $secaoAtual, 'closing' => session('fechar_aba')]))"
        x-show="tabs.length" x-cloak aria-label="Páginas abertas" class="-mb-px min-w-0 flex-1 self-end">
        <ul class="m-0 flex list-none gap-1 overflow-x-auto !p-0">
            <template x-for="tab in tabs" :key="tab.key">
                <li class="sre-tab" :data-active="tab.key === current">
                    <a :href="tab.url" :aria-current="tab.key === current ? 'page' : null" :title="sections[tab.key].label" x-text="sections[tab.key].label"></a>
                    <button type="button" x-show="tabs.length > 1" @click="close(tab.key)" :aria-label="'Fechar aba ' + sections[tab.key].label">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </li>
            </template>
        </ul>
    </nav>

</header>
