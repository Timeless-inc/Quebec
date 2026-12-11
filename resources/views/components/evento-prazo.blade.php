@props(['evento'])

@php
    $aberto = $evento->start_date->lte(today());
    $duracao = (int) abs($evento->start_date->diffInDays($evento->end_date)) + 1;
    $passados = (int) abs($evento->start_date->diffInDays(today())) + 1;
    $percentual = min(100, (int) round($passados / $duracao * 100));
    $faltam = (int) abs(today()->diffInDays($aberto ? $evento->end_date : $evento->start_date));
    $barra = $evento->isEndingToday() ? 'bg-red-600' : ($evento->isExpiringSoon() ? 'bg-amber-500' : 'bg-campus');
@endphp

@if($aberto)
    {{-- Quanto do período já passou. O prazo também está escrito no cartão. --}}
    <div class="h-2 overflow-hidden rounded-full bg-musgo/10" aria-hidden="true">
        <div class="h-full rounded-full {{ $barra }}" style="width: {{ $percentual }}%"></div>
    </div>
    @unless($evento->isExpiringSoon())
        <p class="mb-0 !mt-1.5 text-sm font-semibold text-floresta">Restam {{ $faltam }} dias</p>
    @endunless
@else
    <p class="mb-0 text-sm font-semibold text-musgo"><i class="far fa-clock mr-1.5" aria-hidden="true"></i>Abre em {{ $faltam }} {{ $faltam === 1 ? 'dia' : 'dias' }}, em {{ $evento->start_date->format('d/m') }}</p>
@endif
