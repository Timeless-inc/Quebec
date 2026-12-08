@props([
    'requerimento',
    'modal',          // prefixo do id: finalizacao, indeferimento, pendencia, encaminhar
    'titulo',
    'icone',
    'action',
    'confirmar',
    'iconeConfirmar' => 'fa-check',
    'variante' => 'primary',
    'tom' => 'emerald',   // cor do status que a decisão produz (.tone-* no app.css)
    'formClass' => '',
    'multipart' => false,
    'metodo' => 'PATCH',
    'desabilitar' => false,
])

@php
    $botaoConfirmar = $variante === 'danger'
        ? 'btn-sre border-red-700 bg-red-700 text-white hover:border-red-800 hover:bg-red-800 focus-visible:ring-red-500/30'
        : 'btn-sre-primary';
    $modalId = "{$modal}Modal-{$requerimento->id}";
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden rounded-2xl border-0 bg-white shadow-xl">
            <form action="{{ $action }}" method="POST" class="{{ $formClass }}" @if($multipart) enctype="multipart/form-data" @endif>
                @csrf
                @if($metodo !== 'POST') @method($metodo) @endif

                <div class="flex items-start justify-between !gap-4 border-b border-musgo/15 px-6 !py-4">
                    <div class="flex min-w-0 items-center !gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset tone-{{ $tom }}">
                            <i class="fas {{ $icone }}" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold text-tinta" id="{{ $modalId }}-titulo">{{ $titulo }}</h2>
                            <p class="truncate text-sm text-musgo"><span class="tabular-nums">#{{ $requerimento->id }}</span> · {{ $requerimento->nomeCompleto }}</p>
                        </div>
                    </div>
                    <button type="button" class="flex size-9 shrink-0 items-center justify-center rounded-lg text-musgo transition-colors hover:bg-menta/60 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-campus/30" data-bs-dismiss="modal" aria-label="Fechar">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="flex flex-col !gap-4 px-6 !py-5">
                    {{ $slot }}
                </div>

                <div class="flex justify-end gap-2 border-t border-musgo/15 bg-papel px-6 !py-3">
                    <button type="button" class="btn-sre-outline" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="{{ $botaoConfirmar }} submit-btn" @disabled($desabilitar)>
                        <i class="fas {{ $iconeConfirmar }}" aria-hidden="true"></i>{{ $confirmar }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
