@props(['event', 'destaque' => false, 'leitura' => false])

@php
    $diasParaEncerrar = $event->daysUntilExpiration();
    $encerraHoje = $event->isEndingToday();
    $encerraEmBreve = !$encerraHoje && $diasParaEncerrar >= 1 && $diasParaEncerrar <= 3;
@endphp

{{-- Resumo de um evento acadêmico. Com `leitura` (tela do aluno) não mostra o aluno beneficiado por um evento de exceção. --}}
<div {{ $attributes->class(['flex min-w-0 flex-col !gap-3', 'sm:flex-row sm:items-center sm:justify-between sm:!gap-6' => $destaque]) }}>
    <div class="flex min-w-0 items-start !gap-4">
    @if($destaque)
        {{-- Dia de término. Decorativo para leitor de tela: o período já está escrito ao lado. --}}
        @php $termino = \Carbon\Carbon::parse($event->end_date)->locale('pt_BR'); @endphp
        <div class="{{ $encerraHoje ? 'tone-red' : ($encerraEmBreve ? 'tone-amber' : 'tone-emerald') }} flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-xl ring-1 ring-inset" aria-hidden="true">
            <span class="text-2xl font-extrabold leading-none tabular-nums">{{ $termino->format('d') }}</span>
            <span class="mt-1 text-xs font-bold uppercase leading-none">{{ rtrim($termino->isoFormat('MMM'), '.') }}</span>
        </div>
    @endif
    <div class="min-w-0">
        <h3 class="mb-0 break-words {{ $destaque ? 'text-lg' : 'text-[15px]' }} font-bold leading-snug text-tinta">{{ $event->title }}</h3>
        <div class="flex flex-wrap items-center !gap-x-3 !gap-y-1.5 !mt-1">
            <p class="mb-0 text-sm tabular-nums text-musgo">{{ \Carbon\Carbon::parse($event->start_date)->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($event->end_date)->format('d/m/Y') }}</p>
            @if($event->is_exception)
                <span class="tone-forest inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset" @unless($leitura) title="Eventos de exceção não podem ser editados" @endunless><i class="fas fa-lock" aria-hidden="true"></i>Exceção</span>
            @endif
            @if($encerraHoje)
                <span class="tone-red inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-bold ring-1 ring-inset"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i>Encerra hoje</span>
            @elseif($encerraEmBreve)
                <span class="tone-amber inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-bold ring-1 ring-inset"><i class="fas fa-clock" aria-hidden="true"></i>Encerra em {{ $diasParaEncerrar }} {{ $diasParaEncerrar == 1 ? 'dia' : 'dias' }}</span>
            @endif
        </div>
        @if($event->is_exception && $event->exceptionUser && ! $leitura)
            <p class="mb-0 mt-1 text-sm text-musgo">Aluno: <span class="font-semibold text-tinta">{{ $event->exceptionUser->name }}</span> <span class="tabular-nums">({{ $event->exceptionUser->cpf }})</span></p>
        @endif
    </div>
    </div>
</div>
