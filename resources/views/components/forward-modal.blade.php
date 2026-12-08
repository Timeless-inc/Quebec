@props(['requerimento'])

@php
    $destinatariosPorCargo = \App\Models\User::whereIn('role', \App\Models\Role::getAllForwardableRoleLabels())
        ->orderBy('role')
        ->orderBy('name')
        ->get()
        ->groupBy('role');
@endphp

<x-decisao-modal tom="violet" :requerimento="$requerimento" modal="encaminhar" titulo="Encaminhar requerimento" icone="fa-share"
    :action="route('forwardings.store', $requerimento->id)" metodo="POST" confirmar="Encaminhar" icone-confirmar="fa-paper-plane"
    :desabilitar="$destinatariosPorCargo->isEmpty()">
    @if($destinatariosPorCargo->isEmpty())
        <p class="rounded-lg !border border-amber-300 bg-amber-50 !px-4 !py-3 text-sm text-amber-900">
            <i class="fas fa-exclamation-triangle mr-2" aria-hidden="true"></i>Não há destinatários disponíveis. Verifique se existem usuários com cargos que podem receber encaminhamentos.
        </p>
    @else
        <div>
            <label for="receiver_id_fw_{{ $requerimento->id }}" class="mb-1.5 block text-sm font-semibold text-floresta">Destinatário</label>
            <select class="auth-input" id="receiver_id_fw_{{ $requerimento->id }}" name="receiver_id" required>
                <option value="">Selecione o destinatário</option>
                @foreach($destinatariosPorCargo as $cargo => $usuarios)
                    <optgroup label="{{ $cargo }}">
                        @foreach($usuarios as $usuario)
                            <option value="{{ $usuario->id }}">{{ $usuario->name }} - {{ $usuario->email }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
    @endif
</x-decisao-modal>
