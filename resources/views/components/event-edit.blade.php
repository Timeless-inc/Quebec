@props(['event'])

@php
    $tipo = app(\App\Http\Controllers\ApplicationController::class)->getTiposRequisicao()[$event->requisition_type_id] ?? 'Tipo não encontrado';
    $n = $event->id;
@endphp

{{-- Só para eventos comuns: os de exceção não são editados. --}}
<x-painel-modal :id="'editEventModal' . $n" titulo="Editar evento" :descricao="$tipo" icone="fa-edit"
    :action="route('events.update', $event->id)" metodo="PUT" form-class="event-edit-form" confirmar="Salvar alterações">
    <input type="hidden" name="requisition_type_id" value="{{ $event->requisition_type_id }}">
    <x-campo :id="'titulo-' . $n" rotulo="Título" erro="title">
        <input type="text" class="auth-input" id="titulo-{{ $n }}" name="title" maxlength="255" value="{{ $event->title }}" required>
    </x-campo>
    <div class="grid grid-cols-1 !gap-4 sm:grid-cols-2">
        <x-campo :id="'inicio-' . $n" rotulo="Início" erro="start_date">
            <input type="date" class="auth-input" id="inicio-{{ $n }}" name="start_date" value="{{ $event->start_date->format('Y-m-d') }}" required>
        </x-campo>
        <x-campo :id="'fim-' . $n" rotulo="Término" erro="end_date">
            <input type="date" class="auth-input" id="fim-{{ $n }}" name="end_date" value="{{ $event->end_date->format('Y-m-d') }}" required>
        </x-campo>
    </div>
    <label class="mb-0 flex cursor-pointer items-start !gap-3 rounded-xl !border border-musgo/20 !p-3.5">
        <input type="checkbox" name="is_active" value="1" class="mt-0.5 size-5 rounded border-musgo/40 text-esmeralda focus:ring-esmeralda" @checked($event->is_active)>
        <span><span class="block font-semibold text-tinta">Evento ativo</span><span class="block text-sm text-musgo">Desmarcado, o evento sai desta lista e os alunos deixam de vê-lo.</span></span>
    </label>
</x-painel-modal>
