{{-- Campos do cargo, usados na criação (janela da lista) e na edição. --}}
<div class="!mb-5">
    <label for="label" class="mb-1.5 block text-sm font-semibold text-floresta">Nome do cargo</label>
    <input type="text" name="label" id="label" value="{{ old('label', $cargo?->label) }}" required maxlength="100" class="auth-input"
        placeholder="Ex.: Coordenador de área" @error('label') aria-invalid="true" aria-describedby="label-erro" @enderror>
    @error('label')
        <p id="label-erro" class="mb-0 mt-1.5 text-sm font-medium text-red-800">{{ $message }}</p>
    @enderror
</div>

<fieldset class="space-y-2">
    <legend class="!mb-2 text-sm font-semibold text-floresta">Permissões</legend>
    @foreach([
        'can_consult' => ['Consultar', 'Abre os requerimentos e anexos encaminhados a quem tem este cargo.', true],
        'can_decide' => ['Decidir', 'Defere ou indefere o que recebeu. Inclui consultar.', true],
        'can_administer' => ['Administrar', 'Gerencia usuários, exceto contas da CRADT e do Diretor Geral.', false],
        'can_receive_forwardings' => ['Receber encaminhamentos', 'Aparece na lista de destinatários. Inclui consultar.', true],
    ] as $campo => [$titulo, $descricao, $padrao])
        <label class="flex cursor-pointer items-start !gap-3 rounded-xl !border border-musgo/15 bg-papel !p-3">
            <input type="hidden" name="{{ $campo }}" value="0">
            <input type="checkbox" name="{{ $campo }}" value="1" class="mt-1 size-4 rounded border-musgo/60 text-esmeralda focus:ring-campus" @checked(old($campo, $cargo?->$campo ?? $padrao))>
            <span>
                <span class="block text-sm font-semibold text-tinta">{{ $titulo }}</span>
                <span class="block text-sm text-musgo">{{ $descricao }}</span>
            </span>
        </label>
    @endforeach
</fieldset>
