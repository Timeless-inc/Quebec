@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $total = $statusCounts['todos'];
    $filaDoStatus = fn (string $status) => route('cradt.index', ['status' => $status]);

    // Status do gráfico e da tabela (a tabela é a alternativa textual do gráfico). Cores: variáveis --status-* do app.css.
    $fatias = [
        'em_andamento' => 'Em andamento',
        'pendente' => 'Pendente',
        'encaminhado' => 'Encaminhado',
        'devolvido' => 'Devolvido',
        'finalizado' => 'Finalizado',
        'indeferido' => 'Indeferido',
    ];
    $configGrafico = [
        'type' => 'doughnut',
        'labels' => array_values($fatias),
        'statuses' => array_keys($fatias),
        'values' => array_map(fn ($chave) => (int) ($statusCounts[$chave] ?? 0), array_keys($fatias)),
    ];

    // Fatias abaixo de 2% do total ganham largura mínima no desenho (cradt-charts.js); o aviso explica isso.
    $temFatiaMinima = collect($configGrafico['values'])->contains(fn ($v) => $v > 0 && $v < $total * 0.02);

    $plural = fn ($qtd, $um, $varios) => $qtd == 1 ? $um : $varios;
    $alertas = array_values(array_filter([
        $muitoAntigos > 0 ? ['red', 'fa-hourglass-end', $muitoAntigos . ' ' . $plural($muitoAntigos, 'requerimento muito antigo', 'requerimentos muito antigos'), "Em aberto há mais de {$diasMuitoAntigo} dias.", route('cradt.index', ['status' => 'em_aberto', 'sort' => 'antigos'])] : null,
        ($statusCounts['pendente'] ?? 0) > 0 ? ['amber', 'fa-exclamation-circle', $statusCounts['pendente'] . ' ' . $plural($statusCounts['pendente'], 'requerimento com pendência', 'requerimentos com pendência'), 'Aguardando correção do aluno.', $filaDoStatus('pendente')] : null,
        $solicitacoesPerfil > 0 ? ['violet', 'fa-user-edit', $solicitacoesPerfil . ' ' . $plural($solicitacoesPerfil, 'solicitação de alteração de perfil', 'solicitações de alteração de perfil'), 'Aguardando decisão da equipe.', route('users.index') . '#titulo-perfil'] : null,
        $eventosEncerrando > 0 ? ['amber', 'fa-calendar-times', $eventosEncerrando . ' ' . $plural($eventosEncerrando, 'evento encerra', 'eventos encerram') . ' em até 3 dias', 'Confira as datas na página Eventos.', route('cradt.events')] : null,
    ]));
@endphp

<x-app-cradt>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-home" title="Dashboard" subtitle="Visão geral do atendimento e dos processos acadêmicos" />

        <section aria-label="Indicadores" class="grid grid-cols-2 gap-6 xl:grid-cols-6">
            <x-kpi-card class="col-span-2 border-l-4 border-esmeralda" tone="emerald" icon="fa-clipboard-list" label="Em aberto" :value="$statusCounts['em_aberto']"
                note="Em andamento e pendentes" :href="$filaDoStatus('em_aberto')" />
            <x-kpi-card tone="forest" icon="fa-layer-group" label="Total" :value="$total" :href="$filaDoStatus('todos')" />
            <x-kpi-card tone="amber" icon="fa-hourglass-half" label="Pendentes" :value="$statusCounts['pendente'] ?? 0" :href="$filaDoStatus('pendente')" />
            <x-kpi-card tone="emerald" icon="fa-check-circle" label="Finalizados" :value="$statusCounts['finalizado'] ?? 0" :href="$filaDoStatus('finalizado')" />
            <x-kpi-card tone="red" icon="fa-times-circle" label="Indeferidos" :value="$statusCounts['indeferido'] ?? 0" :href="$filaDoStatus('indeferido')" />
        </section>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="min-w-0 space-y-6">
                <section class="sre-card !p-5" aria-labelledby="titulo-visao">
                    <h2 id="titulo-visao" class="sre-card-title !mb-0"><i class="fas fa-chart-pie" aria-hidden="true"></i>Visão geral da fila</h2>
                    <p class="mb-0 mt-1 text-sm text-musgo">Distribuição dos requerimentos por status{{ $temFatiaMinima ? '. Fatias muito pequenas aparecem com largura mínima; os números exatos estão na tabela.' : '' }}</p>

                    <div class="!mt-5 flex flex-col items-center !gap-6 sm:flex-row">
                        <div class="relative h-48 w-48 shrink-0">
                            <canvas data-chart="{{ json_encode($configGrafico) }}" role="img"
                                aria-label="Gráfico de rosca com {{ $n($total) }} requerimentos por status. Os valores estão na tabela ao lado."></canvas>
                            <div class="pointer-events-none absolute inset-0 grid place-items-center text-center" aria-hidden="true">
                                <span>
                                    <span class="block text-3xl font-extrabold leading-none tracking-tight tabular-nums text-floresta">{{ $n($total) }}</span>
                                    <span class="block text-xs font-medium text-musgo">requerimentos</span>
                                </span>
                            </div>
                        </div>

                        <table class="w-full text-sm">
                            <caption class="sr-only">Requerimentos por status</caption>
                            <thead class="sr-only"><tr><th scope="col">Status</th><th scope="col">Quantidade</th><th scope="col">Percentual</th></tr></thead>
                            <tbody>
                                @foreach($fatias as $chave => $rotulo)
                                    @php $qtd = $statusCounts[$chave] ?? 0; @endphp
                                    <tr class="border-b border-musgo/10 last:border-0">
                                        <th scope="row" class="py-2 font-medium text-tinta">
                                            <a href="{{ $filaDoStatus($chave) }}" class="inline-flex items-center gap-2.5 rounded hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-esmeralda">
                                                <span class="inline-block h-3 w-3 shrink-0 rounded-sm" style="background: var(--status-{{ $chave }})" aria-hidden="true"></span>{{ $rotulo }}
                                            </a>
                                        </th>
                                        <td class="py-2 text-right font-bold tabular-nums text-tinta">{{ $n($qtd) }}</td>
                                        <td class="w-20 py-2 text-right tabular-nums text-musgo">{{ $total ? number_format($qtd / $total * 100, 1, ',', '.') : '0,0' }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="sre-card !p-5" aria-labelledby="titulo-recentes">
                    <div class="flex items-center justify-between !gap-3">
                        <h2 id="titulo-recentes" class="sre-card-title !mb-0"><i class="fas fa-clipboard-list" aria-hidden="true"></i>Requerimentos recentes</h2>
                        <a href="{{ route('cradt.index') }}" class="auth-link inline-flex items-center gap-1.5 text-sm">Ver todos<i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
                    </div>

                    @forelse($recentes as $r)
                        @if($loop->first)<ul class="m-0 !mt-3 list-none divide-y divide-musgo/10 !p-0">@endif
                        <li class="flex flex-col !gap-2 !py-3 sm:flex-row sm:items-center sm:!gap-4">
                            <div class="min-w-0 sm:flex-1">
                                <p class="mb-0 break-words font-bold text-tinta"><span class="tabular-nums text-musgo">#{{ $r->id }}</span> · {{ $r->tipoRequisicao }}</p>
                                <p class="mb-0 break-words text-sm text-musgo">{{ $r->nomeCompleto }}</p>
                            </div>
                            <div class="flex flex-wrap items-center !gap-x-4 gap-y-2 sm:shrink-0">
                                <x-status-tag :status="$r->status" />
                                <span class="whitespace-nowrap text-sm text-musgo"><i class="far fa-clock mr-1" aria-hidden="true"></i>{{ $r->created_at->locale('pt_BR')->diffForHumans() }}</span>
                                <a href="{{ route('cradt.index', ['status' => $r->status]) }}#justificativa-{{ $r->id }}" class="btn-sre-outline">
                                    Abrir na fila<span class="sr-only"> o requerimento #{{ $r->id }}</span>
                                </a>
                            </div>
                        </li>
                        @if($loop->last)</ul>@endif
                    @empty
                        <p class="mb-0 !mt-3 rounded-xl border border-dashed border-musgo/30 px-4 py-8 text-center text-sm text-musgo">Quando um aluno abrir um requerimento, ele aparece aqui.</p>
                    @endforelse
                </section>
            </div>

            <div class="min-w-0 space-y-6">
                <section class="sre-card !p-5" aria-labelledby="titulo-acoes">
                    <h2 id="titulo-acoes" class="sre-card-title !mb-0"><i class="fas fa-bolt" aria-hidden="true"></i>Ações rápidas</h2>

                    <form action="{{ route('cradt.index') }}" method="GET" role="search" class="mb-0 !mt-3">
                        <label for="busca-rapida" class="mb-1.5 block text-sm font-semibold text-floresta">Buscar requerimento</label>
                        <div class="flex gap-2">
                            <input type="search" id="busca-rapida" name="search" required placeholder="Nome, CPF ou matrícula" autocomplete="off" enterkeyhint="search" class="auth-input h-11 min-w-0 flex-1 sm:h-10">
                            <button type="submit" class="btn-sre-outline shrink-0 sm:h-10"><i class="fas fa-search" aria-hidden="true"></i><span class="sr-only">Buscar</span></button>
                        </div>
                    </form>

                    <div class="grid grid-cols-1 gap-2 !mt-3 min-[420px]:grid-cols-2">
                        <button type="button" class="btn-sre-outline" data-bs-toggle="modal" data-bs-target="#eventModal"><i class="fas fa-plus text-esmeralda" aria-hidden="true"></i>Novo evento</button>
                        <a href="{{ route('cradt-report') }}" class="btn-sre-outline"><i class="fas fa-chart-bar text-musgo" aria-hidden="true"></i>Ver relatórios</a>
                    </div>
                </section>

                <section class="sre-card !p-5" aria-labelledby="titulo-alertas">
                    <h2 id="titulo-alertas" class="sre-card-title !mb-0"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i>Alertas</h2>
                    @forelse($alertas as [$tom, $icone, $titulo, $texto, $href])
                        @if($loop->first)<ul class="m-0 !mt-3 flex list-none flex-col !gap-2 !p-0">@endif
                        <li>
                            <a href="{{ $href }}" class="tone-{{ $tom }} flex items-center !gap-3 rounded-xl !p-3 ring-1 ring-inset transition-shadow hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-esmeralda">
                                <i class="fas {{ $icone }} w-5 shrink-0 text-center text-lg" aria-hidden="true"></i>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-bold">{{ $titulo }}</span>
                                    <span class="block text-sm">{{ $texto }}</span>
                                </span>
                                <i class="fas fa-arrow-right shrink-0 text-xs" aria-hidden="true"></i>
                            </a>
                        </li>
                        @if($loop->last)</ul>@endif
                    @empty
                        <p class="mb-0 !mt-3 flex items-center gap-2 text-sm text-musgo"><i class="fas fa-check-circle text-campus" aria-hidden="true"></i>Nenhum alerta no momento.</p>
                    @endforelse
                </section>

                {{-- Só visualização: os 3 que encerram primeiro, ou mais se houver mais de 3 vencendo em até 3 dias. A gestão fica na página Eventos. --}}
                @php $eventosProximos = $events->take(max(3, $events->filter(fn ($e) => $e->isExpiringSoon())->count())); @endphp
                <section class="sre-card !p-5" aria-labelledby="titulo-eventos">
                    <h2 id="titulo-eventos" class="sre-card-title !mb-0"><i class="fas fa-calendar-alt" aria-hidden="true"></i>Eventos próximos do fim</h2>

                    @forelse($eventosProximos as $event)
                        @if($loop->first)<div class="!mt-3 divide-y divide-musgo/10">@endif
                        <x-evento-card :event="$event" class="!py-3 first:!pt-0 last:!pb-0" />
                        @if($loop->last)</div>@endif
                    @empty
                        <p class="mb-0 !mt-3 text-sm text-musgo">Nenhum evento vigente.</p>
                    @endforelse

                    <div class="!mt-3 border-t border-musgo/10 !pt-3">
                        <a href="{{ route('cradt.events') }}" class="auth-link inline-flex items-center gap-1.5 text-sm">Ver todos os eventos<i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
                    </div>
                </section>
            </div>
        </div>
    </div>

    {{-- Modal do "Novo evento" das ações rápidas. --}}
    <x-event-add />

    @push('scripts')
        @vite('resources/js/cradt-charts.js')
    @endpush
</x-app-cradt>
