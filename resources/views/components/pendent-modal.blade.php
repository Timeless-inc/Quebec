@props(['requerimento'])

<x-decisao-modal tom="amber" :requerimento="$requerimento" modal="pendencia" titulo="Marcar pendência" icone="fa-exclamation-circle"
    :action="route('application.updateStatus', $requerimento->id)" confirmar="Confirmar pendência"
    form-class="pendent-form">
    <input type="hidden" name="status" value="pendente">

    <div>
        <label for="resposta_pendencia_{{ $requerimento->id }}" class="mb-1.5 block text-sm font-semibold text-floresta">Motivo da pendência</label>
        <textarea class="auth-input h-auto py-2.5" id="resposta_pendencia_{{ $requerimento->id }}" name="resposta" rows="4" placeholder="Descreva o que o aluno precisa corrigir ou complementar"></textarea>
    </div>
</x-decisao-modal>
