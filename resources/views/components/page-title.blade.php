@props(['icon', 'title', 'subtitle' => null])

{{-- Título de página do painel: ícone, h1, resumo e (opcional) ações à direita. --}}
<div class="flex flex-wrap items-start justify-between !gap-4">
    <div class="flex min-w-0 items-center !gap-3">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-menta text-xl text-esmeralda" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
        <div class="min-w-0">
            <h1 class="mb-0 text-2xl font-extrabold leading-tight tracking-tight text-floresta sm:text-3xl">{{ $title }}</h1>
            @if($subtitle)
                <p class="mb-0 mt-0.5 text-sm text-musgo sm:text-base">{{ $subtitle }}</p>
            @endif
        </div>
    </div>
    @isset($actions)
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
