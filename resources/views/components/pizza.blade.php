{{-- Gráfico de pizza com a legenda embaixo: nome, quantidade e percentual (a legenda é o texto do gráfico).
     itens: [['nome' => , 'total' => , 'cor' => (opcional), 'href' => (opcional)], ...]
     unidade: o que é cada item ("tipos", "cursos"), usado no texto da fatia que soma os menores. --}}
@props(['itens', 'rotulo', 'unidade' => 'itens'])

@php
    // Paleta validada para daltonismo. Passando de 8 itens, os menores são somados numa fatia cinza.
    $paleta = ['#047857', '#0284c7', '#d97706', '#7c3aed', '#db2777', '#65a30d', '#0891b2'];
    $itens = collect($itens)->values();
    $total = $itens->sum('total');
    $resto = collect();

    if ($itens->count() > 8) {
        $resto = $itens->slice(7);
        $itens = $itens->take(7);
    }
    $fatias = $itens->map(fn ($item, $i) => $item + ['cor' => $paleta[$i % count($paleta)]]);
    if ($resto->isNotEmpty()) {
        $fatias->push(['nome' => 'Soma de outros ' . $resto->count() . ' ' . $unidade, 'total' => $resto->sum('total'), 'cor' => '#6b7280']);
    }

    $n = fn ($v) => number_format($v, 0, ',', '.');
    $pct = fn ($v) => number_format($v / max($total, 1) * 100, 1, ',', '.') . '%';
@endphp

@if($total === 0)
    <p class="mb-0 py-10 text-center text-sm text-musgo">Nenhum requerimento com os filtros escolhidos.</p>
@else
    <div class="flex flex-col items-center !gap-5">
        <div class="relative h-52 w-52 shrink-0">
            <canvas data-chart="{{ json_encode(['type' => 'pie', 'labels' => $fatias->pluck('nome'), 'values' => $fatias->pluck('total'), 'colors' => $fatias->pluck('cor')]) }}"
                role="img" aria-label="{{ $rotulo }}. Os valores estão na legenda abaixo."></canvas>
        </div>

        <div class="w-full min-w-0 text-sm">
            <ul class="m-0 list-none divide-y divide-musgo/10 !p-0">
                @foreach($fatias as $fatia)
                    <li>
                        <{{ isset($fatia['href']) ? 'a' : 'div' }} @isset($fatia['href']) href="{{ $fatia['href'] }}" @endisset
                            class="flex items-center !gap-2.5 rounded py-1.5 text-tinta no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-esmeralda {{ isset($fatia['href']) ? 'hover:bg-menta/50' : '' }}">
                            <span class="h-3 w-3 shrink-0 rounded-sm" style="background: {{ $fatia['cor'] }}" aria-hidden="true"></span>
                            <span class="min-w-0 flex-1">{{ $fatia['nome'] }}</span>
                            <strong class="tabular-nums">{{ $n($fatia['total']) }}</strong>
                            <span class="w-14 shrink-0 text-right tabular-nums text-musgo">{{ $pct($fatia['total']) }}</span>
                        </{{ isset($fatia['href']) ? 'a' : 'div' }}>
                    </li>
                @endforeach
            </ul>

            @if($resto->isNotEmpty())
                <details class="mt-2">
                    <summary class="cursor-pointer rounded font-semibold text-esmeralda focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-esmeralda">Ver os {{ $resto->count() }} {{ $unidade }} somados</summary>
                    <ul class="m-0 mt-1 max-h-48 list-none divide-y divide-musgo/10 overflow-y-auto !p-0">
                        @foreach($resto as $item)
                            <li class="flex items-center !gap-2.5 py-1.5">
                                <span class="min-w-0 flex-1">{{ $item['nome'] }}</span>
                                <strong class="tabular-nums">{{ $n($item['total']) }}</strong>
                                <span class="w-14 shrink-0 text-right tabular-nums text-musgo">{{ $pct($item['total']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </div>
    </div>
@endif
