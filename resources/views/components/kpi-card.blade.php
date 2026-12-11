@props(['label', 'value', 'icon', 'href', 'tone' => 'forest', 'note' => null, 'compact' => false])

@php
    // Nomes literais (e não "tone-$tone"): o Tailwind só gera as classes que aparecem escritas por inteiro no código.
    $tons = [
        'forest' => 'tone-forest', 'sky' => 'tone-sky', 'amber' => 'tone-amber', 'emerald' => 'tone-emerald',
        'red' => 'tone-red', 'violet' => 'tone-violet', 'pink' => 'tone-pink',
    ];
    $classeTom = $tons[$tone];
@endphp

{{-- Indicador que leva à fila filtrada. Tons em .tone-* (app.css): cor sempre junto de ícone e rótulo. --}}
<a href="{{ $href }}" {{ $attributes->class(["sre-kpi", $classeTom, '!p-3 !gap-2' => $compact]) }}>
    <span class="sre-kpi-icon {{ $compact ? '!h-9 !w-9' : '' }}" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
    <span class="min-w-0">
        <span class="block text-sm font-semibold leading-tight {{ $compact ? 'min-[1440px]:whitespace-nowrap' : '' }}">{{ $label }}</span>
        <span class="block text-3xl font-extrabold leading-tight tracking-tight tabular-nums">{{ number_format($value, 0, ',', '.') }}</span>
        @if($note)
            <span class="block text-xs font-medium opacity-90">{{ $note }}</span>
        @endif
    </span>
</a>
