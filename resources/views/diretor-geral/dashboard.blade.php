@php
    $indicadores = [
        'todos' => ['Todos', 'forest', 'fa-list', 'Requerimentos encaminhados'],
        'em_aberto' => ['Em aberto', 'violet', 'fa-folder-open', 'Aguardando decisão'],
        'processados' => ['Processados', 'emerald', 'fa-check-circle', 'Requerimentos processados'],
        'devolvidos' => ['Devolvidos', 'pink', 'fa-undo', 'Requerimentos devolvidos'],
    ];
    $manterBusca = array_filter(['search' => $busca, 'sort' => $ordem === 'antigos' ? $ordem : null]);
    $total = $forwardings->count();
@endphp

<x-app-diretor-geral-layout>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-home" title="Dashboard" :subtitle="$statusCounts['em_aberto'] . ' em aberto, encaminhados para você'" />

        <x-alertas-sessao />

        <nav aria-label="Filtrar por status" class="grid grid-cols-2 !gap-3 lg:grid-cols-4">
            @foreach($indicadores as $chave => [$rotulo, $tom, $icone])
                <x-kpi-card compact :tone="$tom" :icon="$icone" :label="$rotulo" :value="$statusCounts[$chave]"
                    :href="route($routePrefix . '.dashboard', $parametros + $manterBusca + ['status' => $chave])"
                    :aria-current="$chave === $currentStatus ? 'true' : false"
                    :class="$chave === $currentStatus ? 'ring-2 ring-current shadow-md' : ''" />
            @endforeach
        </nav>

        <section aria-labelledby="titulo-fila">
            <h2 id="titulo-fila" class="!mb-3 text-xl font-bold text-floresta">{{ $indicadores[$currentStatus][3] }}</h2>

            <div class="sre-card !p-4 sm:!p-5">
                <form action="{{ route($routePrefix . '.dashboard', $parametros) }}" method="GET" role="search" aria-label="Buscar requerimentos" class="flex flex-col !gap-3 sm:flex-row sm:items-end">
                    <input type="hidden" name="status" value="{{ $currentStatus }}">

                    <div class="sm:flex-1">
                        <label for="busca-requerimento" class="mb-1.5 block text-sm font-semibold text-floresta">Buscar</label>
                        <div class="relative">
                            <i class="fas fa-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-musgo" aria-hidden="true"></i>
                            <input type="search" id="busca-requerimento" name="search" value="{{ $busca }}"
                                placeholder="Nome, CPF ou matrícula" enterkeyhint="search" autocomplete="off" class="auth-input h-11 pl-10 sm:h-10">
                        </div>
                    </div>

                    <div>
                        <label for="ordenar-requerimentos" class="mb-1.5 block text-sm font-semibold text-floresta">Ordenar por</label>
                        <select id="ordenar-requerimentos" name="sort" class="auth-input h-11 sm:h-10 sm:w-44">
                            <option value="recentes" @selected($ordem === 'recentes')>Mais recentes</option>
                            <option value="antigos" @selected($ordem === 'antigos')>Mais antigos</option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="btn-sre-primary flex-1 sm:h-10 sm:flex-none"><i class="fas fa-search" aria-hidden="true"></i>Buscar</button>
                        @if($busca !== '')
                            <a href="{{ route($routePrefix . '.dashboard', $parametros + ['status' => $currentStatus, 'sort' => $ordem]) }}" class="btn-sre-outline flex-1 sm:h-10 sm:flex-none">Limpar</a>
                        @endif
                    </div>
                </form>
            </div>

            <p class="!mb-3 !mt-4 text-sm text-musgo" role="status">
                <span class="font-semibold tabular-nums text-tinta">{{ $total }}</span> {{ $total === 1 ? 'requerimento' : 'requerimentos' }}
                @if($busca !== '')
                    <span aria-hidden="true">·</span> busca por <span class="font-semibold text-tinta">"{{ $busca }}"</span>
                @endif
            </p>

            @forelse($forwardings as $forwarding)
                <x-justificativa :requerimento="$forwarding->requerimento" :forwarding="$forwarding" />
            @empty
                <div class="rounded-xl !border border-dashed border-musgo/30 bg-white px-6 py-12 text-center">
                    <p class="text-base font-bold text-tinta">Nenhum requerimento encontrado</p>
                    <p class="mb-0 mt-1 text-sm text-musgo">
                        {{ $busca !== '' || $currentStatus !== 'todos' ? 'Nada corresponde aos filtros atuais. Tente outro status ou limpe a busca.' : 'Quando um requerimento for encaminhado para você, ele aparece aqui.' }}
                    </p>
                </div>
            @endforelse
            @stack('modais-requerimento')
        </section>
    </div>
</x-app-diretor-geral-layout>
