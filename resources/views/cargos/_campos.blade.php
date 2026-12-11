{{-- Campos do cargo, usados na criação (janela da lista) e na edição. --}}
<div class="!mb-5">
    <label for="label" class="mb-1.5 block text-sm font-semibold text-floresta">Nome do cargo</label>
    <input type="text" name="label" id="label" value="{{ old('label', $cargo?->label) }}" required maxlength="100" class="auth-input"
        placeholder="Ex.: Coordenador de área" @error('label') aria-invalid="true" aria-describedby="label-erro" @enderror>
    @error('label')
        <p id="label-erro" class="mb-0 mt-1.5 text-sm font-medium text-red-800">{{ $message }}</p>
    @enderror
</div>

<label class="flex cursor-pointer items-start !gap-3 rounded-xl !border border-musgo/15 bg-papel !p-4">
    <input type="hidden" name="can_receive_forwardings" value="0">
    <input type="checkbox" name="can_receive_forwardings" value="1" class="mt-1 h-4 w-4 accent-esmeralda" @checked(old('can_receive_forwardings', $cargo?->can_receive_forwardings ?? true))>
    <span>
        <span class="block text-sm font-semibold text-tinta">Pode receber encaminhamentos</span>
        <span class="block text-sm text-musgo">Usuários com este cargo aparecem na lista de destinatários ao encaminhar requerimentos.</span>
    </span>
</label>
