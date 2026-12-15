@props(['requerimento', 'arquivos', 'vazio'])

@if($arquivos->isEmpty())
    <p class="mb-0 text-sm text-musgo">{{ $vazio }}</p>
@else
    <ul class="m-0 grid list-none grid-cols-1 !gap-2 !p-0 sm:grid-cols-2">
        @foreach($arquivos as $caminho)
            @php $extensao = strtolower(pathinfo($caminho, PATHINFO_EXTENSION)); @endphp
            <li class="min-w-0">
                <a href="{{ route('application.anexo', [$requerimento->id, basename($caminho)]) }}" target="_blank" rel="noopener" title="{{ basename($caminho) }}"
                    class="flex items-center !gap-3 rounded-xl !border border-musgo/20 !px-3 !py-2.5 text-sm font-medium text-tinta no-underline transition-colors hover:border-esmeralda/60 hover:bg-menta/50 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-campus/30">
                    <span class="tone-emerald flex size-9 shrink-0 items-center justify-center rounded-lg ring-1 ring-inset"><i class="fas {{ $extensao === 'pdf' ? 'fa-file-pdf' : 'fa-file-image' }}" aria-hidden="true"></i></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate">{{ basename($caminho) }}</span>
                        <span class="block text-xs font-semibold uppercase text-musgo">{{ $extensao }}</span>
                    </span>
                    <i class="fas fa-external-link-alt text-xs text-musgo" aria-hidden="true"></i>
                    <span class="sr-only">(abre em nova aba)</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
