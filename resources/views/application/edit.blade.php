@php
    $comPendencia = $requerimento->status === 'pendente';
@endphp

<x-app-layout>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-edit" :title="$comPendencia ? 'Corrigir requerimento' : 'Editar requerimento'"
            :subtitle="'#' . $requerimento->id . ' · ' . $requerimento->tipoRequisicao" />

        @if($comPendencia && $requerimento->resposta)
            <section class="rounded-2xl !border border-amber-300 bg-amber-50 !p-4 sm:!px-5" aria-labelledby="titulo-pendencia">
                <h2 id="titulo-pendencia" class="!mb-1 flex items-center !gap-2 text-base font-bold text-amber-900">
                    <i class="fas fa-exclamation-circle" aria-hidden="true"></i>O que a equipe pediu
                </h2>
                <p class="mb-0 whitespace-pre-line break-words text-[15px] text-tinta">{{ $requerimento->resposta }}</p>
            </section>
        @endif

        @include('application._form')
    </div>
</x-app-layout>
