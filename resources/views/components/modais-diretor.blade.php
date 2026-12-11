@props(['requerimento', 'forwarding'])

{{-- Decisões do Diretor Geral e dos cargos sobre um encaminhamento. Mesma janela das decisões da CRADT (x-decisao-modal). --}}
@php
    $usuario = auth()->user();
    $rota = fn (string $acao) => $usuario->isDiretorGeral()
        ? route("diretor-geral.$acao", $forwarding->id)
        : route("painel.$acao", [$usuario->getRouteSlug(), $forwarding->id]);
    $destinatariosPorCargo = \App\Models\User::whereIn('role', \App\Models\Role::getAllForwardableRoleLabels())
        ->where('id', '!=', $usuario->id)
        ->orderBy('role')
        ->orderBy('name')
        ->get()
        ->groupBy('role');
    $rotuloCampo = 'mb-1.5 block text-sm font-semibold text-floresta';
    $id = $requerimento->id;
@endphp

<x-decisao-modal :requerimento="$requerimento" modal="finalizacao" titulo="Deferir requerimento" icone="fa-check-circle"
    :action="$rota('process')" metodo="POST" confirmar="Confirmar deferimento" form-class="approve-form" multipart>
    <input type="hidden" name="action" value="finalizado">

    <div>
        <label for="resposta_finalizacao_{{ $id }}" class="{{ $rotuloCampo }}">Resposta <span class="font-normal text-musgo">(opcional)</span></label>
        <textarea class="auth-input h-auto py-2.5" id="resposta_finalizacao_{{ $id }}" name="resposta" rows="4"></textarea>
    </div>

    <div>
        <label for="anexos_{{ $id }}" class="{{ $rotuloCampo }}">Anexos <span class="font-normal text-musgo">(opcional)</span></label>
        <input type="file" id="anexos_{{ $id }}" name="anexos[]" multiple
            accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
            class="block w-full text-sm text-musgo file:!mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-menta file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-floresta hover:file:bg-campus/20">
        <p class="mt-2 text-xs text-musgo">PDF até 5 MB. Imagens (jpg, png, webp) são otimizadas automaticamente quando necessário.</p>
    </div>
</x-decisao-modal>

<x-decisao-modal tom="red" :requerimento="$requerimento" modal="indeferimento" titulo="Indeferir requerimento" icone="fa-times-circle"
    :action="$rota('process')" metodo="POST" confirmar="Confirmar indeferimento" icone-confirmar="fa-times" variante="danger" form-class="deny-form">
    <input type="hidden" name="action" value="indeferido">

    <div>
        <label for="resposta_indeferimento_{{ $id }}" class="{{ $rotuloCampo }}">Motivo do indeferimento</label>
        <textarea class="auth-input h-auto py-2.5" id="resposta_indeferimento_{{ $id }}" name="resposta" rows="4" required></textarea>
    </div>
</x-decisao-modal>

<x-decisao-modal tom="pink" :requerimento="$requerimento" modal="devolucao" titulo="Devolver requerimento" icone="fa-reply"
    :action="$rota('return')" metodo="POST" confirmar="Devolver" icone-confirmar="fa-reply">
    <p class="mb-0 text-sm text-musgo">O requerimento volta para a CRADT (Coordenação de Registros Acadêmicos, Diplomação e Turnos).</p>

    <div>
        <label for="motivo_devolucao_{{ $id }}" class="{{ $rotuloCampo }}">Motivo da devolução</label>
        <textarea class="auth-input h-auto py-2.5" id="motivo_devolucao_{{ $id }}" name="internal_message" rows="3" required></textarea>
        <p class="mt-2 text-xs text-musgo">Esta mensagem fica visível para quem receber o requerimento devolvido.</p>
    </div>
</x-decisao-modal>

<x-decisao-modal tom="violet" :requerimento="$requerimento" modal="encaminhar" titulo="Reencaminhar requerimento" icone="fa-share"
    :action="route('forwardings.reforward.store', $forwarding->id)" metodo="POST" confirmar="Reencaminhar" icone-confirmar="fa-paper-plane"
    :desabilitar="$destinatariosPorCargo->isEmpty()">
    @if($destinatariosPorCargo->isEmpty())
        <p class="rounded-lg !border border-amber-300 bg-amber-50 !px-4 !py-3 text-sm text-amber-900">
            <i class="fas fa-exclamation-triangle mr-2" aria-hidden="true"></i>Não há destinatários disponíveis. Verifique se existem usuários com cargos que podem receber encaminhamentos.
        </p>
    @else
        <div>
            <label for="receiver_id_{{ $id }}" class="{{ $rotuloCampo }}">Destinatário</label>
            <select class="auth-input" id="receiver_id_{{ $id }}" name="receiver_id" required>
                <option value="">Selecione o destinatário</option>
                @foreach($destinatariosPorCargo as $cargo => $usuarios)
                    <optgroup label="{{ $cargo }}">
                        @foreach($usuarios as $destinatario)
                            <option value="{{ $destinatario->id }}">{{ $destinatario->name }} - {{ $destinatario->email }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div>
            <label for="mensagem_interna_{{ $id }}" class="{{ $rotuloCampo }}">Mensagem interna <span class="font-normal text-musgo">(opcional)</span></label>
            <textarea class="auth-input h-auto py-2.5" id="mensagem_interna_{{ $id }}" name="internal_message" rows="3"></textarea>
        </div>
    @endif
</x-decisao-modal>
