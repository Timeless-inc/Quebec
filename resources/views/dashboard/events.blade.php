@php
    [$abertos, $emBreve] = $events->partition(fn ($e) => $e->start_date->lte(today()));
@endphp

{{-- Eventos para o aluno: o que dá para pedir agora (do que encerra primeiro) e o que ainda vai abrir. --}}
<x-app-layout>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-calendar-alt" title="Eventos"
            :subtitle="$abertos->count() . ($abertos->count() === 1 ? ' período aberto' : ' períodos abertos') . ' para fazer requerimentos'" />

        @if($events->isEmpty())
            <div class="rounded-xl !border border-dashed border-musgo/30 bg-white px-6 py-12 text-center">
                <p class="text-base font-bold text-tinta">Nenhum evento no momento</p>
                <p class="mb-0 mt-1 text-sm text-musgo">Quando a CRADT abrir um período, ele aparece aqui.</p>
            </div>
        @endif

        @foreach(['Abertos agora' => $abertos, 'Em breve' => $emBreve->sortBy('start_date')] as $titulo => $grupo)
            @continue($grupo->isEmpty())
            <section aria-label="{{ $titulo }}">
                <h2 class="!mb-3 text-xl font-bold text-floresta">{{ $titulo }}</h2>
                <ul class="m-0 grid list-none grid-cols-1 !gap-4 !p-0 md:grid-cols-2 2xl:grid-cols-3">
                    @foreach($grupo as $evento)
                        @php
                            $aberto = $evento->start_date->lte(today());
                            $tipo = $tipos[$evento->requisition_type_id] ?? null;
                        @endphp
                        <li class="sre-card flex min-w-0 flex-col !gap-4 !p-4 sm:!p-5">
                            <x-evento-card :event="$evento" destaque leitura />

                            @if($tipo)
                                <p class="mb-0 break-words text-sm text-musgo">Requerimento: <strong class="text-tinta">{{ $tipo }}</strong></p>
                            @endif

                            <div class="mt-auto">
                                <x-evento-prazo :evento="$evento" />
                                @if($aberto && $tipo)
                                    <a href="{{ route('application', ['tipo' => $evento->requisition_type_id]) }}" class="btn-sre-primary !mt-3 w-full">
                                        <i class="fas fa-plus" aria-hidden="true"></i>Fazer requerimento<span class="sr-only">: {{ $tipo }}</span>
                                    </a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-app-layout>
