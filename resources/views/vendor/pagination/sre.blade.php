{{-- Paginação do painel CRADT: português, paleta SRE, foco visível e alvo de 40px. Usada via links('pagination::sre'). --}}
@if ($paginator->hasPages())
    @php
        $classeItem = 'inline-flex h-10 min-w-10 items-center justify-center gap-2 rounded-lg border px-3 text-sm font-semibold tabular-nums transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-esmeralda';
        $classeAtivo = 'border-musgo/30 bg-white text-floresta hover:border-musgo/50 hover:bg-menta/60';
        $classeDesabilitado = 'cursor-not-allowed border-musgo/15 bg-papel text-musgo/60';
    @endphp

    <nav role="navigation" aria-label="Paginação" class="flex flex-col !gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="mb-0 text-sm text-musgo">
            Exibindo
            <span class="font-semibold tabular-nums text-tinta">{{ $paginator->firstItem() }}</span> a
            <span class="font-semibold tabular-nums text-tinta">{{ $paginator->lastItem() }}</span> de
            <span class="font-semibold tabular-nums text-tinta">{{ $paginator->total() }}</span> resultados
        </p>

        <div class="flex min-w-0 items-center justify-between gap-2 sm:justify-end">
            @if ($paginator->onFirstPage())
                <span class="{{ $classeItem }} {{ $classeDesabilitado }}" aria-disabled="true"><i class="fas fa-chevron-left text-xs" aria-hidden="true"></i><span class="sm:sr-only">Anterior</span></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $classeItem }} {{ $classeAtivo }}"><i class="fas fa-chevron-left text-xs" aria-hidden="true"></i><span class="sm:sr-only">Anterior</span></a>
            @endif

            {{-- Celular: só a posição atual, os números não cabem. --}}
            <span class="text-sm text-musgo sm:hidden">Página <span class="font-semibold tabular-nums text-tinta">{{ $paginator->currentPage() }}</span> de <span class="font-semibold tabular-nums text-tinta">{{ $paginator->lastPage() }}</span></span>

            <div class="hidden min-w-0 flex-wrap items-center justify-center gap-1.5 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-1 text-sm text-musgo" aria-hidden="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="{{ $classeItem }} border-esmeralda bg-esmeralda text-white" aria-current="page"><span class="sr-only">Página </span>{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $classeItem }} {{ $classeAtivo }}"><span class="sr-only">Ir para a página </span>{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $classeItem }} {{ $classeAtivo }}"><span class="sm:sr-only">Próxima</span><i class="fas fa-chevron-right text-xs" aria-hidden="true"></i></a>
            @else
                <span class="{{ $classeItem }} {{ $classeDesabilitado }}" aria-disabled="true"><span class="sm:sr-only">Próxima</span><i class="fas fa-chevron-right text-xs" aria-hidden="true"></i></span>
            @endif
        </div>
    </nav>
@endif
