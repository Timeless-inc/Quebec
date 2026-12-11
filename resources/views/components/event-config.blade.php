@php
    $controlador = app(\App\Http\Controllers\ApplicationController::class);
    $marcados = $controlador->getTiposComEventos();
@endphp

<x-painel-modal id="configureTypesModal" titulo="Tipos restritos" descricao="Os marcados só podem ser pedidos durante um evento."
    icone="fa-cog" :action="route('events.configure-required-types')" form-class="event-config-form" tamanho="modal-lg" confirmar="Salvar configuração">
    <x-slot name="nota"><span id="selectedCount" aria-live="polite"></span></x-slot>

    <div class="flex flex-col !gap-2 sm:flex-row sm:items-center">
        <input type="search" class="auth-input sm:flex-1" id="searchRequirementTypes" placeholder="Buscar tipo de requerimento" aria-label="Buscar tipo de requerimento" autocomplete="off">
        <div class="flex !gap-2">
            <button type="button" class="btn-sre-outline flex-1" data-marcar="1">Marcar todos</button>
            <button type="button" class="btn-sre-outline flex-1" data-marcar="">Limpar</button>
        </div>
    </div>

    <div class="max-h-[45vh] overflow-y-auto !p-0.5">
        <div class="grid grid-cols-1 !gap-2 sm:grid-cols-2">
            @foreach($controlador->getTiposRequisicao() as $id => $nome)
                <label class="requirement-type-item mb-0 flex cursor-pointer items-center !gap-3 rounded-xl !border border-musgo/20 !px-3.5 !py-2.5 text-sm font-medium text-tinta transition-colors hover:border-esmeralda/50 has-[:checked]:!border-esmeralda has-[:checked]:bg-menta/60">
                    <input type="checkbox" name="required_types[]" value="{{ $id }}" class="size-5 shrink-0 rounded border-musgo/40 text-esmeralda focus:ring-esmeralda" @checked(in_array($id, $marcados))>
                    <span class="min-w-0">{{ $nome }}</span>
                </label>
            @endforeach
        </div>
        <p id="no-results-message" class="mb-0 !py-6 text-center text-sm text-musgo" hidden>Nenhum tipo encontrado com esse termo.</p>
    </div>
</x-painel-modal>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('configureTypesModal');
        const busca = document.getElementById('searchRequirementTypes');
        const itens = [...modal.querySelectorAll('.requirement-type-item')];
        const simples = (t) => t.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();

        const contar = () => {
            const n = modal.querySelectorAll('[name="required_types[]"]:checked').length;
            document.getElementById('selectedCount').textContent = n === 1 ? '1 tipo marcado' : `${n} tipos marcados`;
        };
        const filtrar = () => {
            const termo = simples(busca.value.trim());
            itens.forEach((item) => { item.style.display = simples(item.textContent).includes(termo) ? '' : 'none'; });
            document.getElementById('no-results-message').hidden = itens.some((item) => item.style.display !== 'none');
        };

        busca.addEventListener('input', filtrar);
        busca.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
        modal.addEventListener('change', contar);
        // "Marcar todos" e "Limpar" valem para o que está visível no filtro.
        modal.querySelectorAll('[data-marcar]').forEach((botao) => botao.addEventListener('click', () => {
            itens.filter((item) => item.style.display !== 'none').forEach((item) => { item.querySelector('input').checked = !!botao.dataset.marcar; });
            contar();
        }));
        // Cancelar descarta o que foi mexido.
        modal.addEventListener('hidden.bs.modal', () => { modal.querySelector('form').reset(); filtrar(); contar(); });
        contar();
    });
</script>
