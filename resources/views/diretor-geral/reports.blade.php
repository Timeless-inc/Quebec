@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $painel = fn (string $status) => route($routePrefix . '.dashboard', $parametros + ['status' => $status]);
    $statusNomes = [
        'encaminhado' => 'Aguardando decisão', 'finalizado' => 'Deferido', 'indeferido' => 'Indeferido',
        'devolvido' => 'Devolvido', 'pendente' => 'Pendente', 'reencaminhado' => 'Reencaminhado',
    ];
    $porStatus = $data['estatisticasPorStatus']->pluck('total', 'status');
    $fatiasStatus = collect($statusNomes)->map(fn ($nome, $chave) => [
        'nome' => $nome, 'total' => (int) ($porStatus[$chave] ?? 0),
        'cor' => $chave === 'reencaminhado' ? '#6b7280' : "var(--status-$chave)",
    ])->filter(fn ($fatia) => $fatia['total'] > 0);
    $grupos = [
        'tipo' => ['Tipo', 'tipos', $data['tiposFrequentes']->map(fn ($l) => ['nome' => $l->tipoRequisicao ?: 'Não informado', 'total' => (int) $l->total])],
        'tempo' => ['Tempo de resolução', 'faixas', $data['resolucaoEficiente']->map(fn ($l) => ['nome' => $l->faixa_tempo, 'total' => (int) $l->total])],
    ];
    $temDados = collect($evolucao['series'])->flatMap(fn ($s) => $s['dados'])->sum() > 0;
    $rotuloCampo = 'mb-1.5 block text-sm font-semibold text-floresta';
@endphp

<x-app-diretor-geral-layout>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-chart-bar" title="Relatórios" subtitle="Acompanhe os indicadores dos requerimentos que você recebeu.">
            <x-slot name="actions">
                <a href="{{ route($routePrefix . '.reports.processed', $filtrosPdf) }}" class="btn-sre-primary"><i class="fas fa-file-pdf" aria-hidden="true"></i>PDF de processados</a>
                <a href="{{ route($routePrefix . '.reports.period', $filtrosPdf) }}" class="btn-sre-outline"><i class="fas fa-calendar-alt text-esmeralda" aria-hidden="true"></i>PDF do período</a>
            </x-slot>
        </x-page-title>

        <form method="GET" action="{{ route($routePrefix . '.reports', $parametros) }}" class="sre-card !p-5" aria-label="Filtros do relatório"
            x-data="{ periodo: @js(old('period', $periodo)) }">
            <div class="grid grid-cols-1 !gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="f-periodo" class="{{ $rotuloCampo }}">Período</label>
                    <select id="f-periodo" name="period" class="auth-input" x-model="periodo">
                        @foreach(['todos' => 'Todo o período', 'mes-atual' => 'Mês atual', 'mes-anterior' => 'Mês anterior', 'ano-atual' => 'Ano atual', 'personalizado' => 'Personalizado'] as $valor => $nome)
                            <option value="{{ $valor }}" @selected($periodo === $valor)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>
                @foreach(['startDate' => 'De', 'endDate' => 'Até'] as $campo => $rotulo)
                    <div x-show="periodo === 'personalizado'" x-cloak>
                        <label for="{{ $campo }}" class="{{ $rotuloCampo }}">{{ $rotulo }}</label>
                        <input type="date" id="{{ $campo }}" name="{{ $campo }}" value="{{ old($campo, request($campo)) }}" class="auth-input"
                            :disabled="periodo !== 'personalizado'" :required="periodo === 'personalizado'">
                    </div>
                @endforeach
            </div>

            @foreach($errors->all() as $erro)<p role="alert" class="mb-0 !mt-3 text-sm font-semibold text-red-800">{{ $erro }}</p>@endforeach

            <div class="!mt-4 flex flex-wrap items-center !gap-3">
                <button type="submit" class="btn-sre-primary"><i class="fas fa-filter" aria-hidden="true"></i>Aplicar filtros</button>
                @if($periodo !== 'todos')
                    <a href="{{ route($routePrefix . '.reports', $parametros) }}" class="btn-sre-outline"><i class="fas fa-times text-musgo" aria-hidden="true"></i>Limpar filtros</a>
                @endif
            </div>
        </form>

        <section aria-label="Indicadores" class="grid grid-cols-2 gap-6 xl:grid-cols-4">
            <x-kpi-card tone="forest" icon="fa-layer-group" label="Recebidos" :value="$data['totalRecebidos']" :href="$painel('todos')" />
            <x-kpi-card tone="violet" icon="fa-hourglass-half" label="Aguardando decisão" :value="$porStatus['encaminhado'] ?? 0" :href="$painel('em_aberto')" />
            <x-kpi-card tone="emerald" icon="fa-check-circle" label="Processados" :value="$data['totalProcessados']" :href="$painel('processados')"
                :note="$data['totalProcessados'] ? 'Tempo médio: ' . number_format($data['tempoMedioDias'], 1, ',', '.') . ' dias' : null" />
            <x-kpi-card tone="pink" icon="fa-undo" label="Devolvidos" :value="$data['totalDevolvidos']" :href="$painel('devolvidos')" />
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="sre-card !p-5" aria-labelledby="titulo-distribuicao">
                <div class="!mb-4 flex min-h-[2.25rem] items-center justify-between !gap-3">
                    <h2 id="titulo-distribuicao" class="sre-card-title !mb-0">Distribuição por status</h2>
                    <span class="rounded-md bg-papel px-2.5 py-1 text-sm text-musgo">Total: <strong class="tabular-nums text-tinta">{{ $n($data['totalRecebidos']) }}</strong></span>
                </div>
                <x-pizza :itens="$fatiasStatus" rotulo="Pizza com a proporção de requerimentos recebidos por status" />
            </section>

            <section class="sre-card !p-5" aria-labelledby="titulo-por-grupo" x-data="{ aba: 'tipo' }">
                <div class="!mb-4 flex min-h-[2.25rem] flex-wrap items-center justify-between !gap-3">
                    <h2 id="titulo-por-grupo" class="sre-card-title !mb-0">Distribuição</h2>
                    <div class="flex items-center !gap-2">
                        <label for="agrupar" class="mb-0 text-sm font-semibold text-floresta">Agrupar por</label>
                        <select id="agrupar" x-model="aba" class="auth-input !w-auto !py-1.5">
                            @foreach($grupos as $chave => [$nome])<option value="{{ $chave }}">{{ $nome }}</option>@endforeach
                        </select>
                    </div>
                </div>
                @foreach($grupos as $chave => [$nome, $unidade, $itens])
                    <div x-show="aba === '{{ $chave }}'" @if($chave !== 'tipo') x-cloak @endif>
                        <x-pizza :rotulo="'Pizza de requerimentos por ' . mb_strtolower($nome)" :unidade="$unidade" :itens="$itens" />
                        <p class="mb-0 !mt-3 text-xs text-musgo">{{ $chave === 'tipo' ? 'Os 10 tipos mais frequentes entre os recebidos.' : 'Só entram os requerimentos já processados.' }}</p>
                    </div>
                @endforeach
            </section>
        </div>

        <section class="sre-card !p-5" aria-labelledby="titulo-evolucao">
            <h2 id="titulo-evolucao" class="sre-card-title !mb-0">Evolução dos requerimentos</h2>
            <p class="mb-0 mt-1 text-sm text-musgo">Por mês, nos 6 meses até o fim do período · clique na legenda para ocultar uma linha</p>

            @if($temDados)
                <div class="relative !mt-3 h-80">
                    <canvas data-chart="{{ json_encode(['type' => 'line', 'labels' => $evolucao['rotulos'], 'series' => $evolucao['series']]) }}" role="img"
                        aria-label="Gráfico de linhas: recebidos, processados e devolvidos por mês. Os valores estão em Ver os números."></canvas>
                </div>
                <details class="mt-2 text-sm">
                    <summary class="cursor-pointer rounded font-semibold text-esmeralda focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-esmeralda">Ver os números</summary>
                    <div class="mt-2 overflow-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-esmeralda" tabindex="0">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-menta text-floresta">
                                    <th scope="col" class="px-3 py-2 text-left">Mês</th>
                                    @foreach($evolucao['series'] as $serie)<th scope="col" class="px-3 py-2 text-right">{{ $serie['nome'] }}</th>@endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-musgo/10">
                                @foreach($evolucao['rotulos'] as $i => $mes)
                                    <tr>
                                        <th scope="row" class="px-3 py-1.5 text-left font-medium">{{ $mes }}</th>
                                        @foreach($evolucao['series'] as $serie)<td class="px-3 py-1.5 text-right tabular-nums">{{ $n($serie['dados'][$i]) }}</td>@endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @else
                <p class="mb-0 py-10 text-center text-sm text-musgo">Nenhum requerimento para mostrar neste recorte.</p>
            @endif
        </section>
    </div>

    @push('scripts')
        @vite('resources/js/cradt-charts.js')
    @endpush
</x-app-diretor-geral-layout>
