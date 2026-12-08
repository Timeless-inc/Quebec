@props([
    'id', 'titulo', 'icone', 'action', 'confirmar',
    'descricao' => null,
    'tom' => 'emerald',
    'metodo' => 'POST',
    'formClass' => '',
    'tamanho' => '',          // ex.: modal-lg
    'confirmarId' => null,
    'desabilitar' => false,
])

{{-- Modal de formulário (Bootstrap) do painel: cabeçalho com ícone, corpo, rodapé com Cancelar e a ação principal. --}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered {{ $tamanho }}">
        <div class="modal-content overflow-hidden rounded-2xl border-0 bg-white text-left shadow-xl">
            <form action="{{ $action }}" method="POST" class="{{ $formClass }}">
                @csrf
                @if($metodo !== 'POST') @method($metodo) @endif

                <div class="flex items-start justify-between !gap-4 border-b border-musgo/15 px-6 !py-4">
                    <div class="flex min-w-0 items-center !gap-3">
                        <span class="tone-{{ $tom }} flex size-10 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset"><i class="fas {{ $icone }}" aria-hidden="true"></i></span>
                        <div class="min-w-0">
                            <h2 class="mb-0 text-lg font-bold text-tinta" id="{{ $id }}-titulo">{{ $titulo }}</h2>
                            @if($descricao)<p class="mb-0 text-sm text-musgo">{{ $descricao }}</p>@endif
                        </div>
                    </div>
                    <button type="button" class="flex size-9 shrink-0 items-center justify-center rounded-lg text-musgo transition-colors hover:bg-menta/60 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-campus/30" data-bs-dismiss="modal" aria-label="Fechar">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="flex flex-col !gap-4 px-6 !py-5">{{ $slot }}</div>

                <div class="flex flex-wrap items-center justify-end !gap-2 border-t border-musgo/15 bg-papel px-6 !py-3">
                    @isset($nota)<p class="mb-0 mr-auto text-sm text-musgo">{{ $nota }}</p>@endisset
                    <button type="button" class="btn-sre-outline" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-sre-primary submit-btn" @if($confirmarId) id="{{ $confirmarId }}" @endif @disabled($desabilitar)>
                        <i class="fas fa-check" aria-hidden="true"></i>{{ $confirmar }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
