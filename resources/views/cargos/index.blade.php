@php
    $rotuloCampo = 'mb-1.5 block text-sm font-semibold text-floresta';
    $abrirNovo = $errors->any() || session('openCreateRoleModal');
@endphp

<x-app-diretor-geral-layout>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-user-tag" title="Gerenciar cargos" subtitle="Configure cargos personalizados e quem pode receber encaminhamentos.">
            <x-slot name="actions">
                <button type="button" class="btn-sre-primary" onclick="document.getElementById('novoCargo').showModal()"><i class="fas fa-plus" aria-hidden="true"></i>Novo cargo</button>
            </x-slot>
        </x-page-title>

        <x-alertas-sessao />

        <section class="sre-card !p-5" aria-labelledby="titulo-fixos">
            <h2 id="titulo-fixos" class="sre-card-title !mb-0"><i class="fas fa-lock" aria-hidden="true"></i>Cargos do sistema</h2>
            <p class="mb-0 mt-1 text-sm text-musgo">São nativos e não podem ser editados.</p>
            <ul class="m-0 !mt-4 grid list-none grid-cols-1 !gap-3 !p-0 sm:grid-cols-3">
                @foreach(['Aluno' => ['tone-sky', 'fa-user-graduate'], 'CRADT' => ['tone-emerald', 'fa-user-cog'], 'Diretor Geral' => ['tone-violet', 'fa-user-shield']] as $nome => [$tom, $icone])
                    <li class="{{ $tom }} flex items-center !gap-3 rounded-xl !p-3 font-semibold ring-1 ring-inset">
                        <i class="fas {{ $icone }} w-5 text-center" aria-hidden="true"></i>{{ $nome }}
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="sre-card overflow-hidden" aria-labelledby="titulo-criados">
            <div class="!p-5">
                <h2 id="titulo-criados" class="sre-card-title !mb-0"><i class="fas fa-id-badge" aria-hidden="true"></i>Cargos criados</h2>
                <p class="mb-0 mt-1 text-sm text-musgo">{{ $roles->count() === 1 ? '1 cargo personalizado.' : $roles->count() . ' cargos personalizados.' }} Recebem encaminhamentos quando habilitados.</p>
            </div>

            @if($roles->isEmpty())
                <div class="border-t border-musgo/10 px-6 py-14 text-center">
                    <span class="mx-auto !mb-3 grid h-14 w-14 place-items-center rounded-full bg-menta text-xl text-esmeralda" aria-hidden="true"><i class="fas fa-users-cog"></i></span>
                    <p class="mb-1 text-base font-bold text-tinta">Nenhum cargo criado ainda</p>
                    <p class="mb-0 text-sm text-musgo">Use "Novo cargo" para liberar novos painéis e opções de encaminhamento.</p>
                </div>
            @else
                <div class="relative overflow-x-auto border-t border-musgo/10" tabindex="0" role="region" aria-label="Tabela de cargos">
                    <table class="w-full min-w-[40rem] text-sm">
                        <thead>
                            <tr class="bg-menta/60 text-left text-floresta">
                                @foreach(['Cargo', 'Permissões', 'Encaminhamentos', 'Usuários', 'Ações'] as $coluna)
                                    <th scope="col" class="!px-4 !py-3 font-bold">{{ $coluna }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-musgo/10 bg-white">
                            @foreach($roles as $role)
                                <tr class="transition-colors hover:bg-papel">
                                    <td class="!px-4 py-3.5">
                                        <p class="mb-0 font-bold text-tinta">{{ $role->label }}</p>
                                        <p class="mb-0 text-xs text-musgo">{{ $role->name }}</p>
                                    </td>
                                    <td class="!px-4 py-3.5 text-tinta">{{ implode(', ', array_keys(array_filter(['Consultar' => $role->can_consult, 'Decidir' => $role->can_decide, 'Administrar' => $role->can_administer]))) ?: 'Nenhuma' }}</td>
                                    <td class="whitespace-nowrap !px-4 py-3.5">
                                        <span class="{{ $role->can_receive_forwardings ? 'tone-emerald' : 'tone-forest' }} inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[13px] font-semibold ring-1 ring-inset">
                                            <i class="fas {{ $role->can_receive_forwardings ? 'fa-check' : 'fa-times' }}" aria-hidden="true"></i>{{ $role->can_receive_forwardings ? 'Habilitado' : 'Desabilitado' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap !px-4 py-3.5 tabular-nums text-tinta">{{ \App\Models\User::where('role', $role->label)->count() }}</td>
                                    <td class="whitespace-nowrap !px-4 py-3.5">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('cargos.edit', $role) }}" class="btn-sre-outline"><i class="fas fa-pen text-esmeralda" aria-hidden="true"></i>Editar<span class="sr-only"> {{ $role->label }}</span></a>
                                            <form action="{{ route('cargos.destroy', $role) }}" method="POST" class="m-0" onsubmit="return confirm(@js("Excluir o cargo {$role->label}?"))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-sre-danger"><i class="fas fa-trash" aria-hidden="true"></i>Excluir<span class="sr-only"> {{ $role->label }}</span></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    {{-- <dialog> nativo: foco preso e Escape sem script. --}}
    <dialog id="novoCargo" aria-labelledby="novoCargo-titulo" x-data @if($abrirNovo) x-init="$el.showModal()" @endif
        class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border-0 bg-white !p-0 text-tinta shadow-xl backdrop:bg-floresta/50">
        <form action="{{ route('cargos.store') }}" method="POST" class="m-0">
            @csrf
            <div class="border-b border-musgo/15 px-6 !py-4">
                <h2 id="novoCargo-titulo" class="mb-0 text-lg font-bold text-tinta">Novo cargo</h2>
                <p class="mb-0 text-sm text-musgo">Crie um cargo para organizar acessos e encaminhamentos.</p>
            </div>
            <div class="px-6 !py-5">
                @include('cargos._campos', ['cargo' => null])
            </div>
            <div class="flex justify-end gap-2 border-t border-musgo/15 bg-papel px-6 !py-3">
                <button type="button" class="btn-sre-outline" onclick="this.closest('dialog').close()">Cancelar</button>
                <button type="submit" class="btn-sre-primary"><i class="fas fa-save" aria-hidden="true"></i>Criar cargo</button>
            </div>
        </form>
    </dialog>
</x-app-diretor-geral-layout>
