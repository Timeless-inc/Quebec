@props(['requerimento'])

<x-decisao-modal tom="red" :requerimento="$requerimento" modal="indeferimento" titulo="Indeferir requerimento" icone="fa-times-circle"
    :action="route('application.updateStatus', $requerimento->id)" confirmar="Confirmar indeferimento" icone-confirmar="fa-times"
    variante="danger" form-class="deny-form">
    <input type="hidden" name="status" value="indeferido">

    <div>
        <label for="resposta_indeferimento_{{ $requerimento->id }}" class="mb-1.5 block text-sm font-semibold text-floresta">Motivo do indeferimento</label>
        <textarea class="auth-input h-auto py-2.5" id="resposta_indeferimento_{{ $requerimento->id }}" name="resposta" rows="4" placeholder="Explique ao aluno por que o requerimento foi indeferido"></textarea>
        <p class="mt-2 text-xs text-musgo">O aluno recebe este texto junto com o resultado.</p>
    </div>
</x-decisao-modal>
