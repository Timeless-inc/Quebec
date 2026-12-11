@php
    // Filtro de status da fila do aluno (cartões do topo, como na CRADT). "Em aberto" inclui encaminhado e devolvido, que o aluno vê como "Em andamento".
    $tituloDaFila = [
        'todos' => 'Todos os requerimentos',
        'em_aberto' => 'Requerimentos em aberto',
        'pendente' => 'Requerimentos com pendência',
        'em_andamento' => 'Requerimentos em andamento',
        'finalizado' => 'Requerimentos finalizados',
        'indeferido' => 'Requerimentos indeferidos',
    ];
    $indicadores = [
        ['todos', 'Todos', 'forest', 'fa-list'],
        ['em_aberto', 'Em aberto', 'sky', 'fa-layer-group'],
        ['pendente', 'Pendente', 'amber', 'fa-hourglass-half'],
        ['finalizado', 'Finalizado', 'emerald', 'fa-check-circle'],
        ['indeferido', 'Indeferido', 'red', 'fa-times-circle'],
    ];
    // Já vêm ordenados por término: o destaque é o primeiro que já começou.
    $eventoDestaque = $events->first(fn ($e) => $e->start_date->lte(today()));
    $eventosEncerrando = $events->filter(fn ($e) => $e->start_date->lte(today()) && $e->isExpiringSoon())->count();
    $total = $statusCounts['todos'];
@endphp

<x-app-layout>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-home" title="Dashboard"
            :subtitle="$total === 0 ? 'Você ainda não tem requerimentos' : $statusCounts['em_aberto'] . ' em aberto de ' . $total . ($total === 1 ? ' requerimento' : ' requerimentos')">
            <x-slot name="actions">
                <a href="{{ route('application') }}" class="btn-sre-primary"><i class="fas fa-plus" aria-hidden="true"></i>Novo requerimento</a>
            </x-slot>
        </x-page-title>

        {{-- Aviso do evento que encerra primeiro; a lista completa fica na página Eventos. --}}
        @if($events->isNotEmpty())
            <section class="sre-card !p-4 sm:!px-5" aria-labelledby="titulo-evento-destaque">
                <h2 id="titulo-evento-destaque" class="!mb-3 text-xs font-bold uppercase tracking-wider text-musgo">
                    {{ $eventosEncerrando > 1 ? "{$eventosEncerrando} eventos encerram em até 3 dias" : 'Próximo evento a encerrar' }}
                </h2>
                <div class="flex flex-col !gap-3 sm:flex-row sm:items-center sm:justify-between sm:!gap-6">
                    @if($eventoDestaque)
                        <x-evento-card :event="$eventoDestaque" destaque leitura />
                    @else
                        <p class="mb-0 text-sm text-musgo">Nenhum período aberto no momento.</p>
                    @endif
                    <a href="{{ route('aluno.events') }}" class="btn-sre-outline shrink-0 self-start sm:self-center">
                        {{ $events->count() > 1 ? "Ver os {$events->count()} eventos" : 'Ver eventos' }}<i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>
            </section>
        @endif

        @if($total > 0)
            <nav aria-label="Filtrar por status" class="grid grid-cols-2 !gap-3 md:grid-cols-5">
                @foreach($indicadores as [$chave, $rotulo, $tom, $icone])
                    <x-kpi-card compact :tone="$tom" :icon="$icone" :label="$rotulo" :value="$statusCounts[$chave] ?? 0"
                        :href="route('dashboard', ['status' => $chave])"
                        :aria-current="$currentStatus === $chave ? 'page' : false"
                        :class="\Illuminate\Support\Arr::toCssClasses([
                            'col-span-2 md:col-span-1' => $chave === 'todos',
                            'ring-2 ring-current shadow-md' => $currentStatus === $chave,
                        ])" />
                @endforeach
            </nav>
        @endif

        {{-- Fila do aluno --}}
        <section aria-labelledby="titulo-fila">
            <h2 id="titulo-fila" class="!mb-3 text-xl font-bold text-floresta">{{ $tituloDaFila[$currentStatus] ?? $tituloDaFila['todos'] }}</h2>

            @if($total > 0)
                <p class="!mb-3 text-sm text-musgo" role="status">
                    <span class="font-semibold tabular-nums text-tinta">{{ $requerimentos->total() }}</span> {{ $requerimentos->total() === 1 ? 'requerimento' : 'requerimentos' }}
                </p>
            @endif

            <div id="requerimentos-container">
                @forelse($requerimentos as $requerimento)
                    <x-justificativa-aluno :requerimento="$requerimento" />
                @empty
                    <div class="rounded-xl !border border-dashed border-musgo/30 bg-white px-6 py-12 text-center">
                        @if($total === 0)
                            <p class="text-base font-bold text-tinta">Você ainda não possui nenhum requerimento</p>
                            <p class="mt-1 text-sm text-musgo">Comece agora mesmo: o requerimento fica aqui para você acompanhar.</p>
                            <a href="{{ route('application') }}" class="btn-sre-primary !mt-4"><i class="fas fa-plus" aria-hidden="true"></i>Fazer requerimento</a>
                        @else
                            <p class="text-base font-bold text-tinta">Nenhum requerimento com esse status</p>
                            <p class="mt-1 text-sm text-musgo">Escolha outro status acima ou veja todos os seus requerimentos.</p>
                            <a href="{{ route('dashboard') }}" class="btn-sre-outline !mt-4">Ver todos os requerimentos</a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if($requerimentos->hasPages())
                <div class="mt-6">{{ $requerimentos->links('pagination::sre') }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
