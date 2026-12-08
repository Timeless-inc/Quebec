@php
    [$excecoes, $comuns] = $events->partition(fn ($e) => $e->is_exception);
    [$abertos, $emBreve] = $comuns->partition(fn ($e) => $e->start_date->lte(today()));
    // Dentro de cada grupo, o que vence (ou abre) primeiro vem antes.
    $grupos = ['Abertos agora' => $abertos, 'Em breve' => $emBreve->sortBy('start_date'), 'Exceções por aluno' => $excecoes];
@endphp

<x-app-cradt>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-calendar-alt" title="Eventos"
            :subtitle="$abertos->count() . ($abertos->count() === 1 ? ' período aberto' : ' períodos abertos') . ' para os alunos'">
            <x-slot name="actions"><x-eventos-acoes /></x-slot>
        </x-page-title>

        @foreach(['success' => ['tone-emerald', 'fa-check-circle'], 'error' => ['tone-red', 'fa-exclamation-circle']] as $chave => [$tom, $icone])
            @if(session($chave))
                <div class="{{ $tom }} flex items-center !gap-3 rounded-xl !px-4 py-2.5 text-sm font-semibold ring-1 ring-inset" role="alert">
                    <i class="fas {{ $icone }}" aria-hidden="true"></i>{{ session($chave) }}
                </div>
            @endif
        @endforeach

        @if($events->isEmpty())
            <div class="rounded-xl !border border-dashed border-musgo/30 bg-white px-6 py-12 text-center">
                <p class="mb-1 text-base font-bold text-tinta">Nenhum evento vigente</p>
                <p class="mb-0 text-sm text-musgo">Use "Novo evento" para abrir um período de requerimentos.</p>
            </div>
        @endif

        @foreach($grupos as $titulo => $grupo)
            @continue($grupo->isEmpty())
            <section aria-label="{{ $titulo }}">
                <h2 class="!mb-3 text-xl font-bold text-floresta">{{ $titulo }} <span class="text-base font-semibold text-musgo">({{ $grupo->count() }})</span></h2>
                <ul class="m-0 grid list-none grid-cols-1 !gap-4 !p-0 md:grid-cols-2 2xl:grid-cols-3">
                    @foreach($grupo as $evento)
                        <li class="sre-card flex min-w-0 flex-col !gap-4 !p-4 sm:!p-5">
                            <x-evento-card :event="$evento" destaque />

                            <p class="mb-0 break-words text-sm text-musgo">Requerimento: <strong class="text-tinta">{{ $tipos[$evento->requisition_type_id] ?? 'Tipo não encontrado' }}</strong></p>

                            <div class="mt-auto"><x-evento-prazo :evento="$evento" /></div>

                            <div class="flex !gap-2 border-t border-musgo/10 !pt-3">
                                @unless($evento->is_exception)
                                    <button type="button" class="btn-sre-outline flex-1" data-bs-toggle="modal" data-bs-target="#editEventModal{{ $evento->id }}">
                                        <i class="fas fa-edit text-esmeralda" aria-hidden="true"></i>Editar<span class="sr-only"> evento {{ $evento->title }}</span>
                                    </button>
                                @endunless
                                <form action="{{ route('events.destroy', $evento->id) }}" method="POST" class="m-0 flex flex-1" onsubmit="return confirm('Excluir este evento? Esta ação não pode ser desfeita.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-sre-danger flex-1"><i class="fas fa-trash" aria-hidden="true"></i>Excluir<span class="sr-only"> evento {{ $evento->title }}</span></button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>

    <x-eventos-modais :events="$events" />
</x-app-cradt>
