{{-- Com "forwarding" é o cartão do Diretor Geral (e cargos): mesmas informações, decisões próprias. --}}
@props(['requerimento', 'forwarding' => null])

@php
    $status = $requerimento->status;
    $diasDesdeCriacao = $requerimento->created_at->diffInDays(now());
    $estaEmAberto = in_array($status, ['em_andamento', 'pendente']);
    $podeDecidir = $forwarding ? $forwarding->status === 'encaminhado' : in_array($status, ['em_andamento', 'devolvido']);
    // [janela, classe, ícone, rótulo]; a principal por último.
    $decisoes = [
        ['indeferimentoModal', 'btn-sre-danger', 'fa-times', 'Indeferir'],
        $forwarding ? ['devolucaoModal', 'btn-sre-pink', 'fa-reply', 'Devolver'] : ['pendenciaModal', 'btn-sre-amber', 'fa-exclamation', 'Pendência'],
        ['encaminharModal', 'btn-sre-violet', 'fa-share', 'Encaminhar'],
        ['finalizacaoModal', 'btn-sre-primary', 'fa-check', $forwarding ? 'Deferir' : 'Finalizar'],
    ];
    if ($forwarding && Gate::denies('decidir')) {
        $decisoes = array_filter($decisoes, fn ($d) => ! in_array($d[0], ['indeferimentoModal', 'finalizacaoModal']));
    }
    $mostrarResponsavel = in_array($status, ['finalizado', 'indeferido', 'pendente']) && $requerimento->finalizado_por;

    // Idade do requerimento: "Novo" some quando alguém abre os detalhes (ver requerimentoVisualizacao.js).
    $ehNovo = $diasDesdeCriacao < 2 && !$requerimento->visualizado;
    $ehAntigo = $estaEmAberto && $diasDesdeCriacao >= 2 && $diasDesdeCriacao <= 5;
    $ehMuitoAntigo = $estaEmAberto && $diasDesdeCriacao > 5;

    // Cor e ícone do status (os mesmos da tag) na faixa, no número e nos ícones. A informação em si segue na tag, com ícone e texto.
    [$faixa, $cor, $fundo, $iconeStatus] = [
        'em_andamento' => ['border-l-sky-600', 'text-sky-700', 'bg-sky-50', 'fa-clock'],
        'pendente'     => ['border-l-amber-500', 'text-amber-700', 'bg-amber-50', 'fa-exclamation-circle'],
        'finalizado'   => ['border-l-campus', 'text-esmeralda', 'bg-menta', 'fa-check-circle'],
        'indeferido'   => ['border-l-red-600', 'text-red-700', 'bg-red-50', 'fa-times-circle'],
        'encaminhado'  => ['border-l-violet-500', 'text-violet-700', 'bg-violet-50', 'fa-share'],
        'devolvido'    => ['border-l-pink-500', 'text-pink-700', 'bg-pink-50', 'fa-reply'],
    ][$status] ?? ['border-l-musgo', 'text-floresta', 'bg-menta', 'fa-question-circle'];
@endphp

{{--
    Cartão da fila. Em cima: situação, número e tipo, e os dados do pedido. Embaixo: consulta à esquerda e, quando
    permitida, decisão à direita (a principal por último). As janelas vão para fora do cartão (@stack em cradt/index).
--}}
<article class="justificativa-item !mb-4 scroll-mt-20 overflow-hidden rounded-2xl !border !border-l-[6px] border-musgo/15 {{ $faixa }} bg-white shadow-sm transition-shadow hover:shadow-md"
    id="justificativa-{{ $requerimento->id }}" data-status="{{ $status }}" aria-labelledby="titulo-requerimento-{{ $requerimento->id }}">
    <div class="relative grid grid-cols-1 !gap-x-5 !gap-y-4 !p-4 sm:!px-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.9fr)] xl:items-center min-[1440px]:!pr-32">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center !gap-1.5">
            <x-status-tag :status="$status" />
            {{-- Idade: formato retangular e ícone próprios, para não parecer um status (pílula). --}}
            @if($ehNovo)
                <span class="novo-badge inline-flex items-center gap-1.5 rounded-md bg-lima px-2 py-1 text-[13px] font-bold text-floresta" id="novo-badge-{{ $requerimento->id }}" title="Aberto há menos de 2 dias e ainda não visualizado">
                    <i class="fas fa-star" aria-hidden="true"></i>Novo
                </span>
            @elseif($ehAntigo)
                <span class="inline-flex items-center gap-1.5 rounded-md bg-amber-100 px-2 py-1 text-[13px] font-bold text-amber-900" title="Criado há 2 a 5 dias e ainda sem conclusão">
                    <i class="fas fa-hourglass-half" aria-hidden="true"></i>Antigo
                </span>
            @elseif($ehMuitoAntigo)
                <span class="inline-flex items-center gap-1.5 rounded-md bg-red-100 px-2 py-1 text-[13px] font-bold text-red-800" title="Criado há mais de 5 dias e ainda sem conclusão">
                    <i class="fas fa-hourglass-end" aria-hidden="true"></i>Muito antigo
                </span>
            @endif
            </div>
            <h3 id="titulo-requerimento-{{ $requerimento->id }}" class="mb-0 !mt-2 break-words text-xl font-bold leading-snug text-tinta">
                <span class="block text-lg tabular-nums {{ $cor }}">#{{ $requerimento->id }}</span>
                {{ $requerimento->tipoRequisicao }}
            </h3>
            @if($forwarding)
                <p class="mb-0 !mt-1 text-sm text-musgo">Encaminhado por {{ $forwarding->sender?->name ?? 'não informado' }} em <span class="tabular-nums">{{ $forwarding->created_at->format('d/m/Y H:i') }}</span></p>
            @endif
        </div>

        <dl class="mb-0 grid grid-cols-1 !gap-y-3 sm:grid-cols-[minmax(0,1fr)_auto_auto]">
            <div class="flex min-w-0 !gap-2.5 sm:!pr-4 xl:border-l xl:border-musgo/15 xl:!pl-4">
                <i class="far fa-user !mt-0.5 w-5 shrink-0 text-center text-lg {{ $cor }}" aria-hidden="true"></i>
                <div class="min-w-0">
                    <dt class="text-sm font-normal text-musgo">Solicitante</dt>
                    <dd class="mb-0 break-words text-[15px] font-bold leading-snug text-tinta">{{ $requerimento->nomeCompleto }}</dd>
                </div>
            </div>
            <div class="flex !gap-2.5 sm:border-l sm:border-musgo/15 sm:!px-4">
                <i class="fas fa-graduation-cap !mt-0.5 w-5 shrink-0 text-center text-lg {{ $cor }}" aria-hidden="true"></i>
                <div class="min-w-0">
                    <dt class="text-sm font-normal text-musgo">Matrícula</dt>
                    <dd class="mb-0 text-[15px] font-bold leading-snug tabular-nums text-tinta [overflow-wrap:anywhere]">{{ $requerimento->matricula }}</dd>
                </div>
            </div>
            <div class="flex !gap-2.5 sm:border-l sm:border-musgo/15 sm:!pl-4">
                <i class="far fa-calendar-alt !mt-0.5 w-5 shrink-0 text-center text-lg {{ $cor }}" aria-hidden="true"></i>
                <div>
                    <dt class="text-sm font-normal text-musgo">Criado em</dt>
                    <dd class="mb-0">
                        <time class="block whitespace-nowrap text-[15px] font-bold leading-snug tabular-nums text-tinta" datetime="{{ $requerimento->created_at->toIso8601String() }}">{{ $requerimento->created_at->format('d/m/Y') }} às {{ $requerimento->created_at->format('H:i') }}</time>
                        <span class="!mt-1 inline-flex items-center gap-1.5 rounded-md bg-musgo/10 !px-2 !py-0.5 text-[13px] text-musgo"><i class="far fa-clock" aria-hidden="true"></i>{{ ucfirst($requerimento->created_at->locale('pt_BR')->diffForHumans()) }}</span>
                    </dd>
                </div>
            </div>
        </dl>

        <div class="pointer-events-none absolute inset-y-0 right-0 hidden w-28 items-center justify-center rounded-tl-[100%] {{ $fundo }} text-6xl {{ $cor }} min-[1440px]:flex" aria-hidden="true">
            <i class="fas {{ $iconeStatus }} opacity-20"></i>
        </div>
    </div>

    <div class="flex flex-col !gap-3 border-t border-musgo/10 bg-menta/25 !p-3 sm:!px-5 xl:flex-row xl:items-center">
        <div class="grid grid-cols-2 gap-2 sm:flex" role="group" aria-label="Consultar requerimento #{{ $requerimento->id }}">
            <button type="button" class="btn-sre-outline ver-detalhes-btn sm:min-w-[7.5rem]" data-bs-toggle="modal"
                data-bs-target="#detalhesModal-{{ $requerimento->id }}" data-requerimento-id="{{ $requerimento->id }}">
                <i class="fas fa-eye" aria-hidden="true"></i>Detalhes
            </button>
            <a class="btn-sre-outline sm:min-w-[6rem]" target="_blank" rel="noopener" href="{{ route('requerimento.pdf', ['id' => $requerimento->id]) }}">
                <i class="far fa-file-alt" aria-hidden="true"></i>PDF<span class="sr-only"> (abre em nova aba)</span>
            </a>
        </div>

        @if($podeDecidir)
            <span class="hidden h-8 w-px bg-musgo/20 xl:block" aria-hidden="true"></span>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap xl:ml-auto xl:justify-end" role="group" aria-label="Decidir requerimento #{{ $requerimento->id }}">
                @foreach($decisoes as [$janela, $classe, $icone, $rotulo])
                    <button type="button" class="{{ $classe }} sm:min-w-[8rem]" data-bs-toggle="modal" data-bs-target="#{{ $janela }}-{{ $requerimento->id }}">
                        <i class="fas {{ $icone }}" aria-hidden="true"></i>{{ $rotulo }}
                    </button>
                @endforeach
            </div>
        @elseif($mostrarResponsavel)
            <p class="mb-0 break-words text-sm text-musgo xl:ml-auto">Responsável: <strong class="text-tinta">{{ $requerimento->finalizado_por }}</strong></p>
        @endif
    </div>
</article>

@push('modais-requerimento')
    <x-requerimento-detalhes :requerimento="$requerimento" :completo="(bool) $forwarding" />

    @if($podeDecidir && $forwarding)
        <x-modais-diretor :requerimento="$requerimento" :forwarding="$forwarding" />
    @elseif($podeDecidir)
        <x-approve-modal :requerimento="$requerimento" />
        <x-deny-modal :requerimento="$requerimento" />
        <x-pendent-modal :requerimento="$requerimento" />
        <x-forward-modal :requerimento="$requerimento" />
    @endif
@endpush
