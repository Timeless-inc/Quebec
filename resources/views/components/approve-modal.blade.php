@props(['requerimento'])

<x-decisao-modal :requerimento="$requerimento" modal="finalizacao" titulo="Finalizar requerimento" icone="fa-check-circle"
    :action="route('application.updateStatus', $requerimento->id)" confirmar="Confirmar finalização"
    form-class="approve-form" multipart>
    <input type="hidden" name="status" value="finalizado">

    <div>
        <label for="resposta_finalizacao_{{ $requerimento->id }}" class="mb-1.5 block text-sm font-semibold text-floresta">Resposta <span class="font-normal text-musgo">(opcional)</span></label>
        <textarea class="auth-input h-auto py-2.5" id="resposta_finalizacao_{{ $requerimento->id }}" name="resposta" rows="4" placeholder="Escreva a resposta que o aluno vai ler"></textarea>
    </div>

    <div>
        <label for="anexos_finalizacao_{{ $requerimento->id }}" class="mb-1.5 block text-sm font-semibold text-floresta">Anexos <span class="font-normal text-musgo">(opcional)</span></label>
        <input type="file" id="anexos_finalizacao_{{ $requerimento->id }}" name="anexos_finalizacao[]" multiple
            accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
            class="block w-full text-sm text-musgo file:!mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-menta file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-floresta hover:file:bg-campus/20">
        <p class="mt-2 text-xs text-musgo">PDF até 5 MB. Imagens (jpg, png, webp) são otimizadas automaticamente quando necessário.</p>
    </div>
</x-decisao-modal>
