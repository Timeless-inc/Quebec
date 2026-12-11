@props(['status'])

@php
    // Fonte única do vocabulário de status (cores em .tone-* no app.css). Cor sempre acompanhada de ícone e texto.
    $statusVisual = [
        'em_andamento' => ['Em andamento', 'fa-clock', 'tone-sky'],
        'pendente'     => ['Pendente', 'fa-exclamation-circle', 'tone-amber'],
        'finalizado'   => ['Finalizado', 'fa-check-circle', 'tone-emerald'],
        'indeferido'   => ['Indeferido', 'fa-times-circle', 'tone-red'],
        'encaminhado'  => ['Encaminhado', 'fa-share', 'tone-violet'],
        'devolvido'    => ['Devolvido', 'fa-reply', 'tone-pink'],
    ];
    [$label, $icon, $tone] = $statusVisual[$status] ?? ['Desconhecido', 'fa-question-circle', 'tone-forest'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[13px] font-semibold ring-1 ring-inset $tone"]) }}>
    <i class="fas {{ $icon }}" aria-hidden="true"></i>{{ $label }}
</span>
