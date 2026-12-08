@php
    $controlador = app(\App\Http\Controllers\ApplicationController::class);
    $restritos = array_intersect_key($controlador->getTiposRequisicao(), array_flip($controlador->getTiposComEventos()));
@endphp

<x-painel-modal id="eventModal" titulo="Novo evento" descricao="Abre um período em que um tipo de requerimento pode ser feito."
    icone="fa-calendar-plus" :action="route('events.store')" form-class="event-form" confirmar="Criar evento">
    <x-campo id="novo-tipo" rotulo="Tipo de requerimento" erro="requisition_type_id" ajuda="Só aparecem os tipos marcados em Tipos restritos.">
        <select class="auth-input" id="novo-tipo" name="requisition_type_id" required>
            <option value="">Selecione</option>
            @foreach($restritos as $id => $nome)<option value="{{ $id }}">{{ $nome }}</option>@endforeach
        </select>
    </x-campo>
    <x-campo id="novo-titulo" rotulo="Título" erro="title" opcional ajuda="Em branco, o evento leva o nome do tipo.">
        <input type="text" class="auth-input" id="novo-titulo" name="title" maxlength="255" placeholder="Ex.: Período de matrícula 2027.1">
    </x-campo>
    <div class="grid grid-cols-1 !gap-4 sm:grid-cols-2">
        <x-campo id="novo-inicio" rotulo="Início" erro="start_date">
            <input type="date" class="auth-input" id="novo-inicio" name="start_date" value="{{ today()->format('Y-m-d') }}" required>
        </x-campo>
        <x-campo id="novo-fim" rotulo="Término" erro="end_date">
            <input type="date" class="auth-input" id="novo-fim" name="end_date" value="{{ today()->addWeek()->format('Y-m-d') }}" required>
        </x-campo>
    </div>
    <input type="hidden" name="is_active" value="1">
</x-painel-modal>
