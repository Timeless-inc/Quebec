@php
    // Filtro de status da fila. "em_aberto" não tem cartão: vem do dashboard e marca "Em andamento" e "Pendente" juntos.
    $indicadores = [
        'todos' => ['Todos', 'forest', 'fa-list'],
        'em_andamento' => ['Em andamento', 'sky', 'fa-clock'],
        'pendente' => ['Pendente', 'amber', 'fa-hourglass-half'],
        'encaminhado' => ['Encaminhado', 'violet', 'fa-share'],
        'devolvido' => ['Devolvido', 'pink', 'fa-undo'],
        'finalizado' => ['Finalizado', 'emerald', 'fa-check-circle'],
        'indeferido' => ['Indeferido', 'red', 'fa-times-circle'],
    ];
    $tituloDaFila = [
        'todos' => 'Todos os processos',
        'em_aberto' => 'Processos em aberto: em andamento e pendentes',
        'pendente' => 'Processos em atenção',
        'em_andamento' => 'Processos em andamento',
        'encaminhado' => 'Processos encaminhados',
        'devolvido' => 'Processos devolvidos',
        'finalizado' => 'Processos finalizados',
        'indeferido' => 'Processos indeferidos',
    ];
    $temBuscaOuData = request()->filled('search') || request()->filled('date_filter');
@endphp

@php
    $eventosEncerrando = $events->filter(fn ($e) => $e->isExpiringSoon())->count();
    $eventoDestaque = $events->first(); // já ordenados por término, e o Event só traz os vigentes
    $manterBusca = request()->only('search', 'date_filter', 'sort');
    $marcados = $currentStatus === 'em_aberto' ? ['em_andamento', 'pendente'] : [$currentStatus];
@endphp

<x-app-cradt>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-layer-group" title="Requerimentos"
            :subtitle="$statusCounts['em_aberto'] . ' em aberto'">
        </x-page-title>

        {{-- Aviso do evento que encerra primeiro, só para leitura: a gestão fica na página Eventos. --}}
        <section class="sre-card !p-4 sm:!px-5" aria-labelledby="titulo-evento-destaque">
            <h2 id="titulo-evento-destaque" class="!mb-3 text-xs font-bold uppercase tracking-wider text-musgo">
                {{ $eventosEncerrando > 1 ? "{$eventosEncerrando} eventos encerram em até 3 dias" : 'Próximo evento a encerrar' }}
            </h2>
            <div class="flex flex-col !gap-3 sm:flex-row sm:items-center sm:justify-between sm:!gap-6">
                @if($eventoDestaque)
                    <x-evento-card :event="$eventoDestaque" destaque />
                @else
                    <p class="mb-0 text-sm text-musgo">Nenhum evento vigente.</p>
                @endif
                <a href="{{ route('cradt.events') }}" class="btn-sre-outline shrink-0 self-start sm:self-center">
                    {{ $events->count() > 1 ? "Ver os {$events->count()} eventos" : 'Ver eventos' }}<i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </section>

        {{-- Filtro por status. Sete colunas só onde cabem sem apertar o rótulo mais longo; abaixo disso, "Todos" ocupa a linha inteira. --}}
        <nav aria-label="Filtrar por status" class="grid grid-cols-2 !gap-3 md:grid-cols-3 min-[1440px]:grid-cols-[repeat(7,auto)]">
            @foreach($indicadores as $chave => [$rotulo, $tom, $icone])
                <x-kpi-card compact :tone="$tom" :icon="$icone" :label="$rotulo" :value="$statusCounts[$chave] ?? 0"
                    :href="route('cradt.index', array_merge($manterBusca, ['status' => $chave]))"
                    :aria-current="in_array($chave, $marcados) ? 'true' : false"
                    :class="\Illuminate\Support\Arr::toCssClasses([
                        'col-span-2 md:col-span-3 min-[1440px]:col-span-1' => $chave === 'todos',
                        'ring-2 ring-current shadow-md' => in_array($chave, $marcados),
                    ])" />
            @endforeach
        </nav>

        {{-- Fila de requerimentos --}}
        <section aria-labelledby="titulo-fila">
            <h2 id="titulo-fila" class="!mb-3 text-xl font-bold text-floresta">{{ $tituloDaFila[$currentStatus] ?? $tituloDaFila['todos'] }}</h2>

            <div class="sre-card !p-4 sm:!p-5">
                <form action="{{ route('cradt.index') }}" method="GET" role="search" aria-label="Buscar requerimentos" class="flex flex-col !gap-3 sm:flex-row sm:items-end">
                    <input type="hidden" name="status" value="{{ $currentStatus }}">

                    <div class="sm:flex-1">
                        <label for="busca-requerimento" class="mb-1.5 block text-sm font-semibold text-floresta">Buscar</label>
                        <div class="relative">
                            <i class="fas fa-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-musgo" aria-hidden="true"></i>
                            <input type="search" id="busca-requerimento" name="search" value="{{ request('search') }}"
                                placeholder="Nome, CPF ou matrícula" enterkeyhint="search" autocomplete="off" class="auth-input h-11 pl-10 sm:h-10">
                        </div>
                    </div>

                    <div>
                        <label for="filtro-data" class="mb-1.5 block text-sm font-semibold text-floresta">Data de criação</label>
                        <input type="date" id="filtro-data" name="date_filter" value="{{ request('date_filter') }}" class="auth-input h-11 sm:h-10 sm:w-48">
                    </div>

                    <div>
                        <label for="ordenar-requerimentos" class="mb-1.5 block text-sm font-semibold text-floresta">Ordenar por</label>
                        <select id="ordenar-requerimentos" name="sort" class="auth-input h-11 sm:h-10 sm:w-44">
                            <option value="recentes" @selected($currentSort === 'recentes')>Mais recentes</option>
                            <option value="antigos" @selected($currentSort === 'antigos')>Mais antigos</option>
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="btn-sre-primary flex-1 sm:h-10 sm:flex-none"><i class="fas fa-search" aria-hidden="true"></i>Buscar</button>
                        @if($temBuscaOuData)
                            <a href="{{ route('cradt.index', ['status' => $currentStatus, 'sort' => $currentSort]) }}" class="btn-sre-outline flex-1 sm:h-10 sm:flex-none">Limpar</a>
                        @endif
                    </div>
                </form>
            </div>

            <p class="!mb-3 !mt-4 text-sm text-musgo" role="status">
                <span class="font-semibold tabular-nums text-tinta">{{ $requerimentos->total() }}</span> {{ $requerimentos->total() === 1 ? 'requerimento' : 'requerimentos' }}
                @if(request()->filled('search'))
                    <span aria-hidden="true">·</span> busca por <span class="font-semibold text-tinta">"{{ request('search') }}"</span>
                @endif
                @if(request()->filled('date_filter'))
                    <span aria-hidden="true">·</span> criados em <span class="font-semibold tabular-nums text-tinta">{{ \Carbon\Carbon::hasFormat(request('date_filter'), 'Y-m-d') ? \Carbon\Carbon::createFromFormat('Y-m-d', request('date_filter'))->format('d/m/Y') : request('date_filter') }}</span>
                @endif
            </p>

            <div id="requerimentos-container">
                @if($requerimentos->isNotEmpty())
                    @foreach($requerimentos as $requerimento)
                        <x-justificativa :requerimento="$requerimento" />
                    @endforeach
                    @stack('modais-requerimento')
                @else
                    <div class="rounded-xl !border border-dashed border-musgo/30 bg-white px-6 py-12 text-center">
                        <p class="text-base font-bold text-tinta">Nenhum requerimento encontrado</p>
                        <p class="mt-1 text-sm text-musgo">
                            @if($temBuscaOuData || $currentStatus !== 'todos')
                                Nada corresponde aos filtros atuais. Tente outro status ou limpe a busca.
                            @else
                                Quando um aluno abrir um requerimento, ele aparece aqui.
                            @endif
                        </p>
                        @if($temBuscaOuData || $currentStatus !== 'todos')
                            <a href="{{ route('cradt.index') }}" class="btn-sre-outline !mt-4">Ver todos os requerimentos</a>
                        @endif
                    </div>
                @endif
            </div>

            @if($requerimentos->hasPages())
                <div class="mt-6">{{ $requerimentos->links('pagination::sre') }}</div>
            @endif
        </section>
    </div>
</x-app-cradt>
