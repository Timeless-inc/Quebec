@props(['requerimento'])

@php
    // O aluno vê encaminhado e devolvido como "Em andamento": são etapas internas da equipe.
    $status = in_array($requerimento->status, ['encaminhado', 'devolvido']) ? 'em_andamento' : $requerimento->status;
    $mostrarResponsavel = in_array($status, ['finalizado', 'indeferido', 'pendente']) && $requerimento->finalizado_por;
    $resposta = in_array($status, ['finalizado', 'indeferido', 'pendente']) ? $requerimento->resposta : null;
    $ehNovo = $requerimento->created_at->diffInDays(now()) < 7;

    // Cor e ícone do status (os mesmos da tag) na faixa, no número e nos ícones. A informação em si segue na tag.
    [$faixa, $cor, $fundo, $iconeStatus] = [
        'em_andamento' => ['border-l-sky-600', 'text-sky-700', 'bg-sky-50', 'fa-clock'],
        'pendente'     => ['border-l-amber-500', 'text-amber-700', 'bg-amber-50', 'fa-exclamation-circle'],
        'finalizado'   => ['border-l-campus', 'text-esmeralda', 'bg-menta', 'fa-check-circle'],
        'indeferido'   => ['border-l-red-600', 'text-red-700', 'bg-red-50', 'fa-times-circle'],
    ][$status] ?? ['border-l-musgo', 'text-floresta', 'bg-menta', 'fa-question-circle'];
@endphp

{{-- Requerimento na lista do aluno: mesmo desenho do cartão da CRADT, sem dados do solicitante nem ações de decisão. --}}
<article class="justificativa-item !mb-4 scroll-mt-20 overflow-hidden rounded-2xl !border !border-l-[6px] border-musgo/15 {{ $faixa }} bg-white shadow-sm transition-shadow hover:shadow-md"
    id="justificativa-{{ $requerimento->id }}" data-status="{{ $status }}" aria-labelledby="titulo-requerimento-{{ $requerimento->id }}">
    <div class="relative grid grid-cols-1 !gap-x-5 !gap-y-4 !p-4 sm:!px-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.9fr)] xl:items-center min-[1440px]:!pr-32">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center !gap-1.5">
                <x-status-tag :status="$status" />
                @if($ehNovo)
                    <span class="inline-flex items-center gap-1.5 rounded-md bg-lima px-2 py-1 text-[13px] font-bold text-floresta" title="Criado há menos de 7 dias">
                        <i class="fas fa-star" aria-hidden="true"></i>Novo
                    </span>
                @endif
            </div>
            <h3 id="titulo-requerimento-{{ $requerimento->id }}" class="mb-0 !mt-2 break-words text-xl font-bold leading-snug text-tinta">
                <span class="block text-lg tabular-nums {{ $cor }}">#{{ $requerimento->id }}</span>
                {{ $requerimento->tipoRequisicao }}
            </h3>
        </div>

        <dl class="mb-0 grid grid-cols-1 !gap-y-3 sm:grid-cols-[auto_minmax(0,1fr)]">
            <div class="flex !gap-2.5 sm:!pr-4 xl:border-l xl:border-musgo/15 xl:!pl-4">
                <i class="far fa-calendar-alt !mt-0.5 w-5 shrink-0 text-center text-lg {{ $cor }}" aria-hidden="true"></i>
                <div>
                    <dt class="text-sm font-normal text-musgo">Criado em</dt>
                    <dd class="mb-0">
                        <time class="block whitespace-nowrap text-[15px] font-bold leading-snug tabular-nums text-tinta" datetime="{{ $requerimento->created_at->toIso8601String() }}">{{ $requerimento->created_at->format('d/m/Y') }} às {{ $requerimento->created_at->format('H:i') }}</time>
                        <span class="!mt-1 inline-flex items-center gap-1.5 rounded-md bg-musgo/10 !px-2 !py-0.5 text-[13px] text-musgo"><i class="far fa-clock" aria-hidden="true"></i>{{ ucfirst($requerimento->created_at->locale('pt_BR')->diffForHumans()) }}</span>
                    </dd>
                </div>
            </div>
            @if($resposta)
                {{-- Resposta e quem respondeu no mesmo bloco: três colunas esmagavam os textos. Duas linhas não esticam o cartão; o texto inteiro está em Detalhes. --}}
                <div class="flex min-w-0 !gap-2.5 sm:border-l sm:border-musgo/15 sm:!pl-4">
                    <i class="far fa-comment-dots !mt-0.5 w-5 shrink-0 text-center text-lg {{ $cor }}" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <dt class="text-sm font-normal text-musgo">Resposta da equipe</dt>
                        <dd class="mb-0 line-clamp-2 break-words text-[15px] leading-snug text-tinta">{{ $resposta }}</dd>
                        @if($mostrarResponsavel)
                            <dd class="mb-0 !mt-1 break-words text-sm text-musgo">Servidor(a) responsável: <strong class="text-tinta">{{ $requerimento->finalizado_por }}</strong></dd>
                        @endif
                    </div>
                </div>
            @elseif($mostrarResponsavel)
                <div class="flex min-w-0 !gap-2.5 sm:border-l sm:border-musgo/15 sm:!pl-4">
                    <i class="far fa-user !mt-0.5 w-5 shrink-0 text-center text-lg {{ $cor }}" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <dt class="text-sm font-normal text-musgo">Servidor(a) responsável</dt>
                        <dd class="mb-0 break-words text-[15px] font-bold leading-snug text-tinta">{{ $requerimento->finalizado_por }}</dd>
                    </div>
                </div>
            @endif
        </dl>

        <div class="pointer-events-none absolute inset-y-0 right-0 hidden w-28 items-center justify-center rounded-tl-[100%] {{ $fundo }} text-6xl {{ $cor }} min-[1440px]:flex" aria-hidden="true">
            <i class="fas {{ $iconeStatus }} opacity-20"></i>
        </div>
    </div>

    <div class="flex flex-col !gap-3 border-t border-musgo/10 bg-menta/25 !p-3 sm:!px-5 lg:flex-row lg:items-center">
        <div class="grid grid-cols-2 gap-2 sm:flex" role="group" aria-label="Consultar requerimento #{{ $requerimento->id }}">
            <button type="button" class="btn-sre-outline sm:min-w-[7.5rem]" data-bs-toggle="modal" data-bs-target="#detalhesModal-{{ $requerimento->id }}">
                <i class="fas fa-eye" aria-hidden="true"></i>Detalhes
            </button>
            <a class="btn-sre-outline sm:min-w-[6rem]" target="_blank" rel="noopener" href="{{ route('requerimento.pdf', ['id' => $requerimento->id]) }}">
                <i class="far fa-file-alt" aria-hidden="true"></i>PDF<span class="sr-only"> (abre em nova aba)</span>
            </a>
        </div>

        @if($status === 'pendente')
            <span class="hidden h-8 w-px bg-musgo/20 lg:block" aria-hidden="true"></span>
            <div class="flex flex-col !gap-3 sm:flex-row sm:items-center lg:ml-auto">
                <p class="mb-0 text-sm font-semibold text-amber-900"><i class="fas fa-exclamation-circle mr-1.5" aria-hidden="true"></i>Aguardando correção do aluno</p>
                <a href="{{ route('application.edit', $requerimento->id) }}" class="btn-sre-primary">
                    <i class="fas fa-edit" aria-hidden="true"></i>Corrigir requerimento<span class="sr-only"> #{{ $requerimento->id }}</span>
                </a>
            </div>
        @endif
    </div>

    <x-requerimento-detalhes :requerimento="$requerimento" aluno />
</article>
