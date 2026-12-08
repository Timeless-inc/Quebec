@php
    $controlador = app(\App\Http\Controllers\ApplicationController::class);
    $restritos = array_intersect_key($controlador->getTiposRequisicao(), array_flip($controlador->getTiposComEventos()));
@endphp

<x-painel-modal id="eventExceptionModal" titulo="Evento de exceção" descricao="Libera um tipo de requerimento para um único aluno."
    icone="fa-user-lock" tom="amber" :action="route('events.store-exception')" form-class="event-exception-form"
    confirmar="Criar exceção" confirmar-id="saveExceptionBtn" desabilitar>
    <x-campo id="cpf_search" rotulo="CPF do aluno" erro="cpf" ajuda="Busque o aluno para liberar o botão de criar.">
        <div class="flex !gap-2">
            <input type="text" class="auth-input" id="cpf_search" name="cpf" inputmode="numeric" placeholder="000.000.000-00" required>
            <button type="button" class="btn-sre-outline !h-12 shrink-0" id="searchUserBtn"><i class="fas fa-search" aria-hidden="true"></i>Buscar</button>
        </div>
    </x-campo>
    <div role="status">
        <p id="userFoundSuccess" class="tone-emerald mb-0 hidden break-words rounded-xl !px-4 !py-3 text-sm font-semibold ring-1 ring-inset"><i class="fas fa-check-circle mr-1.5" aria-hidden="true"></i><span id="userFoundInfo"></span></p>
        <p id="userFoundError" class="tone-red mb-0 hidden rounded-xl !px-4 !py-3 text-sm font-semibold ring-1 ring-inset"></p>
    </div>
    <input type="hidden" name="user_id" id="selectedUserId">

    <x-campo id="excecao-tipo" rotulo="Tipo de requerimento" erro="requisition_type_id">
        <select class="auth-input" id="excecao-tipo" name="requisition_type_id" required>
            <option value="">Selecione</option>
            @foreach($restritos as $id => $nome)<option value="{{ $id }}">{{ $nome }}</option>@endforeach
        </select>
    </x-campo>
    <x-campo id="excecao-titulo" rotulo="Título" erro="title" opcional>
        <input type="text" class="auth-input" id="excecao-titulo" name="title" maxlength="255" placeholder="Ex.: Exceção de matrícula">
    </x-campo>
    <div class="grid grid-cols-1 !gap-4 sm:grid-cols-2">
        <x-campo id="excecao-inicio" rotulo="Início" erro="start_date">
            <input type="date" class="auth-input" id="excecao-inicio" name="start_date" value="{{ today()->format('Y-m-d') }}" required>
        </x-campo>
        <x-campo id="excecao-fim" rotulo="Término" erro="end_date">
            <input type="date" class="auth-input" id="excecao-fim" name="end_date" value="{{ today()->addDays(5)->format('Y-m-d') }}" required>
        </x-campo>
    </div>
    <label class="mb-0 flex cursor-pointer items-start !gap-3 rounded-xl !border border-musgo/20 !p-3.5">
        <input type="checkbox" name="is_active" value="1" class="mt-0.5 size-5 rounded border-musgo/40 text-esmeralda focus:ring-esmeralda" checked>
        <span><span class="block font-semibold text-tinta">Liberar assim que criar</span><span class="block text-sm text-musgo">Só o aluno selecionado consegue fazer esse requerimento.</span></span>
    </label>
    <input type="hidden" name="is_exception" value="1">
</x-painel-modal>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const botao = document.getElementById('searchUserBtn');
        const cpf = document.getElementById('cpf_search');
        const achou = document.getElementById('userFoundSuccess');
        const erro = document.getElementById('userFoundError');
        const id = document.getElementById('selectedUserId');
        const salvar = document.getElementById('saveExceptionBtn');
        const titulo = document.getElementById('excecao-titulo');

        // Aluno encontrado libera o botão; qualquer outro caso (ou CPF alterado) trava de novo.
        function resultado(usuario, mensagem) {
            id.value = usuario ? usuario.id : '';
            salvar.disabled = !usuario;
            achou.classList.toggle('hidden', !usuario);
            erro.classList.toggle('hidden', !mensagem);
            erro.textContent = mensagem || '';
            if (usuario) document.getElementById('userFoundInfo').textContent = `${usuario.name} (${usuario.email})`;
        }

        cpf.addEventListener('input', () => {
            cpf.value = cpf.value.replace(/\D/g, '').slice(0, 11)
                .replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            resultado(null);
        });
        cpf.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); botao.click(); } });

        botao.addEventListener('click', () => {
            const numeros = cpf.value.replace(/\D/g, '');
            if (numeros.length !== 11) return resultado(null, 'Digite os 11 números do CPF.');
            botao.disabled = true;
            fetch(`/api/users/search-by-cpf/${numeros}`)
                .then((r) => r.json())
                .then((dados) => {
                    if (!dados.success) return resultado(null, 'Usuário não encontrado. Confira o CPF.');
                    resultado(dados.user);
                    if (!titulo.value) titulo.value = `Exceção para ${dados.user.name}`;
                })
                .catch(() => resultado(null, 'Não foi possível buscar agora. Tente de novo.'))
                .finally(() => { botao.disabled = false; });
        });
    });
</script>
