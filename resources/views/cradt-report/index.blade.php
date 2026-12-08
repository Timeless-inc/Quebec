@php
    $total = $porStatus->sum();
    $emAberto = ($porStatus['em_andamento'] ?? 0) + ($porStatus['pendente'] ?? 0);
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $fila = fn (string $status) => route('cradt.index', ['status' => $status]);

    $statusNomes = [
        'em_andamento' => 'Em andamento', 'pendente' => 'Pendente', 'encaminhado' => 'Encaminhado',
        'devolvido' => 'Devolvido', 'finalizado' => 'Finalizado', 'indeferido' => 'Indeferido',
    ];
    $fatiasStatus = collect($statusNomes)->map(fn ($nome, $chave) => [
        'nome' => $nome, 'total' => (int) ($porStatus[$chave] ?? 0), 'cor' => "var(--status-$chave)", 'href' => $fila($chave),
    ]);
    $grupos = \App\Http\Controllers\CradtReportController::GRUPOS;
    $comparacoes = ['total' => 'Total', 'status' => 'Status'] + array_diff_key($grupos, ['situacao' => '']);
    // Mesma paleta das pizzas (validada para daltonismo); status usa as cores de status.
    $coresLinhas = ['#047857', '#0284c7', '#d97706', '#7c3aed', '#db2777', '#65a30d'];
    $graficos = collect($evolucao['series'])->map(fn ($series, $chave) => collect($series)->map(fn ($s, $i) => $chave === 'status'
        ? ['nome' => $statusNomes[$s['nome']] ?? $s['nome'], 'cor' => "var(--status-{$s['nome']})"] + $s
        : ['cor' => empty($s['resto']) ? $coresLinhas[$i] : '#6b7280'] + $s));
    $rotuloCampo = 'mb-1.5 block text-sm font-semibold text-floresta';

    $parametros = ['periodo', 'de', 'ate', 'status', 'tipo', 'curso', 'turno', 'campus', 'situacao', 'responsavel'];
    $filtros = array_filter(request()->only($parametros), fn ($v) => is_string($v) && $v !== '');
    $extras = ['turno' => 'Turno', 'campus' => 'Campus', 'situacao' => 'Situação do aluno', 'responsavel' => 'Responsável'];
    $temExtras = (bool) array_intersect_key($filtros, $extras);
@endphp

<x-app-cradt>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-chart-bar" title="Relatórios" subtitle="Acompanhe os indicadores e resultados dos requerimentos.">
            <x-slot name="actions">
                <a href="{{ route('cradt-report.export', $filtros) }}" class="btn-sre-primary"><i class="fas fa-file-csv" aria-hidden="true"></i>Exportar CSV</a>
                <div class="dropdown">
                    <button class="btn-sre-outline dropdown-toggle" type="button" id="userReportDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-cog text-esmeralda" aria-hidden="true"></i>Meu relatório
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userReportDropdown">
                        <li><a class="dropdown-item user-report-option" href="#" data-period="mes-atual"><i class="fas fa-calendar-day me-2 text-esmeralda" aria-hidden="true"></i>Mês atual</a></li>
                        <li><a class="dropdown-item user-report-option" href="#" data-period="mes-anterior"><i class="fas fa-calendar-week me-2 text-esmeralda" aria-hidden="true"></i>Mês anterior</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item user-report-option" href="#" data-period="ano-atual"><i class="fas fa-calendar me-2 text-esmeralda" aria-hidden="true"></i>Ano atual</a></li>
                        <li><a class="dropdown-item user-report-option" href="#" data-period="personalizado"><i class="fas fa-calendar-alt me-2 text-esmeralda" aria-hidden="true"></i>Período personalizado</a></li>
                    </ul>
                </div>
            </x-slot>
        </x-page-title>

        <form method="GET" action="{{ route('cradt-report') }}" class="sre-card !p-5" aria-label="Filtros do relatório"
            x-data="{ periodo: @js($filtros['periodo'] ?? ''), mais: @js($temExtras) }">
            <div class="grid grid-cols-1 !gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="f-periodo" class="{{ $rotuloCampo }}">Período</label>
                    <select id="f-periodo" name="periodo" class="auth-input" x-model="periodo">
                        <option value="">Todo o período</option>
                        @foreach(\App\Http\Controllers\CradtReportController::PERIODOS as $valor => $nome)<option value="{{ $valor }}">{{ $nome }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="f-status" class="{{ $rotuloCampo }}">Status</label>
                    <select id="f-status" name="status" class="auth-input">
                        <option value="">Todos</option>
                        @foreach(['em_aberto' => 'Em aberto'] + $statusNomes as $valor => $nome)<option value="{{ $valor }}" @selected(($filtros['status'] ?? '') === $valor)>{{ $nome }}</option>@endforeach
                    </select>
                </div>
                @foreach(['tipo' => 'Tipo de requerimento', 'curso' => 'Curso'] as $campo => $rotulo)
                    <div>
                        <label for="f-{{ $campo }}" class="{{ $rotuloCampo }}">{{ $rotulo }}</label>
                        <select id="f-{{ $campo }}" name="{{ $campo }}" class="auth-input">
                            <option value="">Todos</option>
                            @foreach($opcoes[$campo] as $valor)<option value="{{ $valor }}" @selected(($filtros[$campo] ?? '') === (string) $valor)>{{ $valor }}</option>@endforeach
                        </select>
                    </div>
                @endforeach

                @foreach(['de' => 'De', 'ate' => 'Até'] as $campo => $rotulo)
                    <div x-show="periodo === 'personalizado'" x-cloak>
                        <label for="f-{{ $campo }}" class="{{ $rotuloCampo }}">{{ $rotulo }}</label>
                        <input type="date" id="f-{{ $campo }}" name="{{ $campo }}" value="{{ $filtros[$campo] ?? '' }}" class="auth-input" :disabled="periodo !== 'personalizado'">
                    </div>
                @endforeach
            </div>

            <div id="maisFiltros" x-show="mais" x-cloak class="!mt-3 grid grid-cols-1 !gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($extras as $campo => $rotulo)
                    <div>
                        <label for="f-{{ $campo }}" class="{{ $rotuloCampo }}">{{ $rotulo }}</label>
                        <select id="f-{{ $campo }}" name="{{ $campo }}" class="auth-input">
                            <option value="">Todos</option>
                            @foreach($opcoes[$campo] as $valor)<option value="{{ $valor }}" @selected(($filtros[$campo] ?? '') === (string) $valor)>{{ $valor }}</option>@endforeach
                        </select>
                    </div>
                @endforeach
            </div>

            @error('ate')<p role="alert" class="mb-0 !mt-3 text-sm font-semibold text-red-800">{{ $message }}</p>@enderror

            <div class="!mt-4 flex flex-wrap items-center !gap-3">
                <button type="submit" class="btn-sre-primary"><i class="fas fa-filter" aria-hidden="true"></i>Aplicar filtros</button>
                <button type="button" class="btn-sre-outline" @click="mais = !mais" :aria-expanded="mais" aria-controls="maisFiltros">
                    <i class="fas fa-sliders-h text-esmeralda" aria-hidden="true"></i><span x-text="mais ? 'Menos filtros' : 'Mais filtros'">Mais filtros</span>
                </button>
                @if($filtros)
                    <a href="{{ route('cradt-report') }}" class="btn-sre-outline"><i class="fas fa-times text-musgo" aria-hidden="true"></i>Limpar filtros</a>
                    <p class="mb-0 text-sm text-musgo">{{ $n($total) }} {{ $total === 1 ? 'requerimento' : 'requerimentos' }} com os filtros aplicados.</p>
                @endif
            </div>
        </form>

        <section aria-label="Indicadores" class="grid grid-cols-2 gap-6 xl:grid-cols-4">
            <x-kpi-card tone="forest" icon="fa-layer-group" label="Total de requerimentos" :value="$total" :href="$fila('todos')" />
            <x-kpi-card tone="sky" icon="fa-folder-open" label="Em aberto" :value="$emAberto" :note="'Inclui ' . $n($porStatus['pendente'] ?? 0) . ' pendentes'" :href="$fila('em_aberto')" />
            <x-kpi-card tone="emerald" icon="fa-check-circle" label="Finalizados" :value="$porStatus['finalizado'] ?? 0" :href="$fila('finalizado')" />
            <x-kpi-card tone="red" icon="fa-times-circle" label="Indeferidos" :value="$porStatus['indeferido'] ?? 0" :href="$fila('indeferido')" />
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="sre-card !p-5" aria-labelledby="titulo-distribuicao">
                <div class="!mb-4 flex min-h-[2.25rem] items-center justify-between !gap-3">
                    <h2 id="titulo-distribuicao" class="sre-card-title !mb-0">Distribuição por status</h2>
                    <span class="rounded-md bg-papel px-2.5 py-1 text-sm text-musgo">Total: <strong class="tabular-nums text-tinta">{{ $n($total) }}</strong></span>
                </div>
                <x-pizza :itens="$fatiasStatus" rotulo="Pizza com a proporção de requerimentos por status" />
            </section>

            <section class="sre-card !p-5" aria-labelledby="titulo-por-grupo" x-data="{ aba: 'tipo' }">
                <div class="!mb-4 flex min-h-[2.25rem] flex-wrap items-center justify-between !gap-3">
                    <h2 id="titulo-por-grupo" class="sre-card-title !mb-0">Distribuição</h2>
                    <div class="flex items-center !gap-2">
                        <label for="agrupar" class="mb-0 text-sm font-semibold text-floresta">Agrupar por</label>
                        <select id="agrupar" x-model="aba" class="auth-input !w-auto !py-1.5">
                            @foreach($grupos as $chave => $nome)<option value="{{ $chave }}">{{ $nome }}</option>@endforeach
                        </select>
                    </div>
                </div>
                @foreach($grupos as $chave => $nome)
                    <div x-show="aba === '{{ $chave }}'" @if($chave !== 'tipo') x-cloak @endif>
                        <x-pizza :rotulo="'Pizza de requerimentos por ' . mb_strtolower($nome)"
                            :unidade="['tipo' => 'tipos', 'curso' => 'cursos', 'turno' => 'turnos', 'situacao' => 'situações', 'responsavel' => 'responsáveis', 'tempo' => 'faixas'][$chave]"
                            :itens="$distribuicoes[$chave]->map(fn ($qtd, $valor) => ['nome' => (string) $valor, 'total' => (int) $qtd])" />
                        @if(in_array($chave, ['responsavel', 'tempo']))
                            <p class="mb-0 !mt-3 text-xs text-musgo">{{ $chave === 'tempo' ? 'Só entram os requerimentos já resolvidos.' : 'Só entram os requerimentos com responsável.' }}</p>
                        @endif
                    </div>
                @endforeach
            </section>
        </div>

        <section class="sre-card !p-5" aria-labelledby="titulo-evolucao" x-data="{ comparar: 'total' }">
            <div class="flex flex-wrap items-center justify-between !gap-3">
                <div>
                    <h2 id="titulo-evolucao" class="sre-card-title !mb-0">Evolução dos requerimentos</h2>
                    <p class="mb-0 mt-1 text-sm text-musgo">
                        {{ isset($filtros['periodo']) ? 'Recebidos no período filtrado' : 'Recebidos por mês, nos últimos 6 meses' }}<span x-show="comparar !== 'total'" x-cloak> · clique na legenda para ocultar uma linha</span>
                    </p>
                </div>
                <div class="flex items-center !gap-2">
                    <label for="comparar" class="mb-0 text-sm font-semibold text-floresta">Comparar por</label>
                    <select id="comparar" x-model="comparar" class="auth-input !w-auto !py-1.5">
                        @foreach($comparacoes as $chave => $nome)<option value="{{ $chave }}">{{ $nome }}</option>@endforeach
                    </select>
                </div>
            </div>

            @foreach($comparacoes as $chave => $nome)
                <div x-show="comparar === '{{ $chave }}'" @if($chave !== 'total') x-cloak @endif>
                    @if($graficos[$chave]->isEmpty())
                        <p class="mb-0 py-10 text-center text-sm text-musgo">Nenhum requerimento para mostrar neste recorte.</p>
                    @else
                        <div class="relative !mt-3 h-80">
                            <canvas data-chart="{{ json_encode(['type' => 'line', 'labels' => $evolucao['rotulos'], 'series' => $graficos[$chave]]) }}" role="img"
                                aria-label="Gráfico de linhas: {{ mb_strtolower($nome) }} ao longo do tempo. Os valores estão em Ver os números."></canvas>
                        </div>
                        <details class="mt-2 text-sm">
                            <summary class="cursor-pointer rounded font-semibold text-esmeralda focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-esmeralda">Ver os números</summary>
                            <div class="mt-2 max-h-72 overflow-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-esmeralda" tabindex="0">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="bg-menta text-floresta">
                                            <th scope="col" class="sticky left-0 bg-menta px-3 py-2 text-left">{{ mb_strlen($evolucao['rotulos'][0]) === 5 ? 'Dia' : 'Mês' }}</th>
                                            @foreach($graficos[$chave] as $serie)<th scope="col" class="px-3 py-2 text-right">{{ $serie['nome'] }}</th>@endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-musgo/10">
                                        @foreach($evolucao['rotulos'] as $i => $ponto)
                                            <tr>
                                                <th scope="row" class="sticky left-0 bg-white px-3 py-1.5 text-left font-medium">{{ $ponto }}</th>
                                                @foreach($graficos[$chave] as $serie)<td class="px-3 py-1.5 text-right tabular-nums">{{ $n($serie['dados'][$i]) }}</td>@endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endif
                </div>
            @endforeach
        </section>
    </div>

    <div class="modal fade" id="customPeriodModal" tabindex="-1" aria-labelledby="customPeriodModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content rounded-2xl border-0">
                <div class="modal-header border-musgo/10">
                    <h2 class="modal-title text-lg font-bold text-tinta" id="customPeriodModalLabel">Selecione o período</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <form id="customPeriodForm" class="grid grid-cols-1 !gap-6 sm:grid-cols-2">
                        <div>
                            <label for="startDate" class="{{ $rotuloCampo }}">Data inicial</label>
                            <input type="date" class="auth-input" id="startDate" name="startDate" required>
                        </div>
                        <div>
                            <label for="endDate" class="{{ $rotuloCampo }}">Data final</label>
                            <input type="date" class="auth-input" id="endDate" name="endDate" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-musgo/10">
                    <button type="button" class="btn-sre-outline" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn-sre-primary" id="generateCustomPeriodReport">Gerar relatório</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        @vite('resources/js/cradt-charts.js')
    @endpush

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.user-report-option').forEach(option => {
                option.addEventListener('click', function(e) {
                    e.preventDefault();
                    const period = this.getAttribute('data-period');

                    if (period === 'personalizado') {
                        const modal = new bootstrap.Modal(document.getElementById('customPeriodModal'));
                        modal.show();
                    } else {
                        window.location.href = `{{ route('cradt-report.user-pdf') }}?period=${period}`;
                    }
                });
            });

            document.getElementById('generateCustomPeriodReport').addEventListener('click', function() {
                const form = document.getElementById('customPeriodForm');
                const startDate = document.getElementById('startDate').value;
                const endInput = document.getElementById('endDate');
                const endDate = endInput.value;

                // Validação nativa no próprio modal, perto dos campos.
                endInput.setCustomValidity(startDate && endDate && new Date(startDate) > new Date(endDate)
                    ? 'A data final deve ser igual ou posterior à data inicial.' : '');
                if (!form.reportValidity()) {
                    return;
                }

                const modal = bootstrap.Modal.getInstance(document.getElementById('customPeriodModal'));
                modal.hide();

                window.location.href = `{{ route('cradt-report.user-pdf') }}?period=personalizado&startDate=${startDate}&endDate=${endDate}`;
            });

            document.getElementById('customPeriodModal').addEventListener('show.bs.modal', function() {
                const today = new Date();
                const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);

                const formatDate = (date) => {
                    const year = date.getFullYear();
                    const month = String(date.getMonth() + 1).padStart(2, '0');
                    const day = String(date.getDate()).padStart(2, '0');
                    return `${year}-${month}-${day}`;
                };

                document.getElementById('startDate').value = formatDate(firstDayOfMonth);
                document.getElementById('endDate').value = formatDate(today);
            });
        });
    </script>
</x-app-cradt>
