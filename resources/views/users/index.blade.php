@php
    $isDiretorGeral = auth()->user()->isDiretorGeral();
    $layoutComponent = $isDiretorGeral ? 'app-diretor-geral-layout' : 'app-cradt';
    $indexRoute = $isDiretorGeral ? route('diretor-geral.users.index') : route('users.index');
    $hasFilters = request()->filled('search') || request()->filled('role');
    $podeGerenciar = auth()->user()->role === 'Manager' || $isDiretorGeral;
    $tituloUsuarios = 'Gerenciamento de usuários';
    $subtituloUsuarios = $users->total() . ($users->total() === 1 ? ' usuário' : ' usuários') . '. Pesquise, filtre e mantenha os perfis de acesso do sistema.';
    $rotuloCampo = 'mb-1.5 block text-sm font-semibold text-floresta';
    $rotulosCampoPerfil = ['name' => 'Nome', 'matricula' => 'Matrícula', 'cpf' => 'CPF', 'rg' => 'RG'];
@endphp

<x-dynamic-component :component="$layoutComponent">
    {{-- O layout do Diretor Geral ainda usa o slot de cabeçalho; o da CRADT mostra o título no corpo da página. --}}
    @if($isDiretorGeral)
        <x-slot name="header">
            <h2 class="mb-0 text-xl font-bold text-floresta">{{ $tituloUsuarios }}</h2>
            <p class="mb-0 mt-1 text-sm text-musgo">{{ $subtituloUsuarios }}</p>
        </x-slot>
    @endif

    <div class="sre-container space-y-6 py-6 pb-10">
        @unless($isDiretorGeral)
            <x-page-title icon="fa-users" title="Usuários" :subtitle="$subtituloUsuarios" />
        @endunless

        @foreach(['success' => ['tone-emerald', 'fa-check-circle'], 'status' => ['tone-emerald', 'fa-check-circle'], 'error' => ['tone-red', 'fa-exclamation-circle']] as $tipo => [$tom, $icone])
            @if(session($tipo))
                <div class="{{ $tom }} flex items-center !gap-3 rounded-xl !px-4 py-2.5 text-sm font-semibold ring-1 ring-inset" role="alert">
                    <i class="fas {{ $icone }}" aria-hidden="true"></i>{{ session($tipo) }}
                </div>
            @endif
        @endforeach

        {{-- Solicitações de alteração de perfil: precisam de decisão, por isso vêm antes da lista. --}}
        @if($profileChangeGroups->isNotEmpty())
        <section aria-labelledby="titulo-perfil" class="scroll-mt-20">
            <h2 id="titulo-perfil" class="!mb-3 text-lg font-bold text-floresta">Solicitações de alteração de perfil</h2>
            <ul class="divide-y divide-musgo/10 rounded-xl !border border-musgo/15 bg-white shadow-sm">
                @foreach($profileChangeGroups as $groupId => $solicitacoes)
                    @php $primeira = $solicitacoes->first(); @endphp
                    <li class="!p-4 sm:!p-5" x-data="{ deferir: false, indeferir: false }">
                        <div class="flex flex-col !gap-6 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 lg:flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $primeira->status === 'needs_review' ? 'bg-violet-50 text-violet-800 ring-violet-200' : 'bg-amber-50 text-amber-900 ring-amber-300' }}">
                                        <i class="fas {{ $primeira->status === 'needs_review' ? 'fa-search' : 'fa-exclamation-circle' }}" aria-hidden="true"></i>{{ $primeira->status === 'needs_review' ? 'Em revisão' : 'Pendente' }}
                                    </span>
                                    <span class="text-sm text-musgo tabular-nums">#{{ substr($groupId, 0, 8) }} · {{ $primeira->created_at->format('d/m/Y H:i') }}</span>
                                </div>
                                <p class="mt-2 text-base font-bold text-tinta">{{ $primeira->user->name }}</p>

                                <dl class="!mt-3 space-y-2">
                                    @foreach($solicitacoes as $solicitacao)
                                        <div class="text-sm">
                                            <dt class="font-semibold text-floresta">{{ $rotulosCampoPerfil[$solicitacao->field] ?? $solicitacao->field }}</dt>
                                            <dd class="text-musgo">
                                                <span class="tabular-nums">{{ $solicitacao->current_value }}</span>
                                                <i class="fas fa-arrow-right mx-1.5 text-xs" aria-hidden="true"></i>
                                                <span class="font-semibold tabular-nums text-tinta">{{ $solicitacao->new_value ?: 'Remover' }}</span>
                                                <a href="{{ Storage::temporaryUrl($solicitacao->document_path, now()->addMinutes(30)) }}" target="_blank" rel="noopener" class="auth-link ml-2 text-xs">Ver documento</a>
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="btn-sre-primary" @click="deferir = true"><i class="fas fa-check" aria-hidden="true"></i>Deferir</button>
                                <button type="button" class="btn-sre-danger" @click="indeferir = true"><i class="fas fa-times" aria-hidden="true"></i>Indeferir</button>
                            </div>
                        </div>

                        @foreach([
                            ['deferir', 'Deferir solicitação', route('profile-requests.approve-group', $groupId), 'Comentário (opcional)', false, 'Confirmar', 'btn-sre-primary'],
                            ['indeferir', 'Indeferir solicitação', route('profile-requests.reject-group', $groupId), 'Motivo do indeferimento', true, 'Confirmar indeferimento', 'btn-sre border-red-700 bg-red-700 text-white hover:border-red-800 hover:bg-red-800'],
                        ] as [$estado, $tituloModal, $rotaModal, $rotuloComentario, $obrigatorio, $textoConfirmar, $classeConfirmar])
                            <div x-show="{{ $estado }}" x-cloak x-transition.opacity
                                class="fixed inset-0 z-50 flex items-center justify-center bg-floresta/50 !p-4"
                                @click.self="{{ $estado }} = false" @keydown.escape.window="{{ $estado }} = false"
                                role="dialog" aria-modal="true" aria-labelledby="{{ $estado }}-{{ $groupId }}">
                                <form method="POST" action="{{ $rotaModal }}" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                                    @csrf
                                    <h3 id="{{ $estado }}-{{ $groupId }}" class="text-lg font-bold text-tinta">{{ $tituloModal }}</h3>
                                    <label for="comentario-{{ $estado }}-{{ $groupId }}" class="mb-1.5 !mt-4 block text-sm font-semibold text-floresta">{{ $rotuloComentario }}</label>
                                    <textarea id="comentario-{{ $estado }}-{{ $groupId }}" name="comment" rows="3" class="auth-input h-auto py-2.5" @required($obrigatorio)></textarea>
                                    <div class="!mt-5 flex justify-end gap-2">
                                        <button type="button" class="btn-sre-outline" @click="{{ $estado }} = false">Cancelar</button>
                                        <button type="submit" class="{{ $classeConfirmar }}">{{ $textoConfirmar }}</button>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </li>
                @endforeach
            </ul>
        </section>
        @endif

        <section class="sre-card overflow-hidden" aria-label="Lista de usuários">
            <div class="!p-5">
                <form action="{{ $indexRoute }}" method="GET" role="search" aria-label="Buscar usuários" class="grid grid-cols-1 !gap-4 lg:grid-cols-[minmax(0,1fr)_16rem_auto] lg:items-end">
                    <div>
                        <label for="search" class="{{ $rotuloCampo }}">Pesquisar</label>
                        <div class="relative">
                            <i class="fas fa-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-musgo" aria-hidden="true"></i>
                            <input type="search" name="search" id="search" value="{{ request('search') }}" class="auth-input h-11 pl-10 sm:h-10" placeholder="Nome, e-mail, CPF ou matrícula" autocomplete="off">
                        </div>
                    </div>

                    <div>
                        <label for="role" class="{{ $rotuloCampo }}">Cargo</label>
                        <select name="role" id="role" class="auth-input h-11 sm:h-10">
                            <option value="">Todos</option>
                            <option value="Aluno" @selected(request('role') == 'Aluno')>Aluno</option>
                            <option value="Cradt" @selected(request('role') == 'Cradt')>CRADT</option>
                            <option value="Diretor Geral" @selected(request('role') == 'Diretor Geral')>Diretor Geral</option>
                            @foreach($roles as $customRole)
                                <option value="{{ $customRole->label }}" @selected(request('role') == $customRole->label)>{{ $customRole->label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="btn-sre-primary flex-1 lg:flex-none"><i class="fas fa-filter" aria-hidden="true"></i>Filtrar</button>
                        @if($hasFilters)
                            <a href="{{ $indexRoute }}" class="btn-sre-outline flex-1 lg:flex-none">Limpar</a>
                        @endif
                    </div>
                </form>

                @if($hasFilters)
                    <p class="mb-0 !mt-4 flex flex-wrap items-center gap-2 text-sm text-musgo" role="status">
                        <span class="font-semibold text-floresta">Filtros ativos:</span>
                        @if(request('search'))
                            <span class="tone-forest rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset">Busca: {{ request('search') }}</span>
                        @endif
                        @if(request('role'))
                            <span class="tone-forest rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset">Cargo: {{ request('role') }}</span>
                        @endif
                    </p>
                @endif
            </div>

            @if($users->isEmpty())
                <div class="border-t border-musgo/10 px-6 py-14 text-center">
                    <span class="mx-auto !mb-3 grid h-14 w-14 place-items-center rounded-full bg-menta text-xl text-esmeralda" aria-hidden="true"><i class="fas fa-user-slash"></i></span>
                    <p class="mb-1 text-base font-bold text-tinta">Nenhum usuário encontrado</p>
                    <p class="mb-0 text-sm text-musgo">Ajuste os filtros para ampliar a busca.</p>
                </div>
            @else
                <div class="overflow-x-auto border-t border-musgo/10" tabindex="0" role="region" aria-label="Tabela de usuários">
                    <table class="min-w-[48rem] w-full text-sm">
                        <thead>
                            <tr class="bg-menta/60 text-left text-floresta">
                                @foreach(['Nome', 'Username', 'E-mail', 'Matrículas', 'CPF', 'Cargo'] as $coluna)
                                    <th scope="col" class="!px-4 !py-3 font-bold">{{ $coluna }}</th>
                                @endforeach
                                @if($podeGerenciar)
                                    <th scope="col" class="!px-4 !py-3 font-bold">Ações</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-musgo/10 bg-white">
                            @foreach($users as $user)
                                @php
                                    $tomCargo = match($user->role) {
                                        'Cradt' => 'tone-emerald',
                                        'Manager' => 'tone-amber',
                                        'Diretor Geral' => 'tone-violet',
                                        default => 'tone-sky',
                                    };
                                    $editRoute = $isDiretorGeral ? route('diretor-geral.users.edit', $user->id) : route('users.edit', $user->id);
                                    $deleteRoute = $isDiretorGeral ? route('diretor-geral.users.destroy', $user->id) : route('users.destroy', $user->id);
                                @endphp
                                <tr class="transition-colors hover:bg-papel">
                                    <td class="!px-4 py-3.5">
                                        <div class="flex items-center !gap-3">
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-menta text-sm font-bold text-floresta" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name ?? '?', 0, 1)) }}</span>
                                            <div class="min-w-0">
                                                <p class="mb-0 truncate font-bold text-tinta">{{ $user->name }}</p>
                                                <p class="mb-0 text-xs tabular-nums text-musgo">ID #{{ $user->id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap !px-4 py-3.5 text-tinta">{{ $user->username }}</td>
                                    <td class="!px-4 py-3.5 text-tinta break-words">{{ $user->email }}</td>
                                    <td class="!px-4 py-3.5">
                                        <span class="font-semibold tabular-nums tracking-wide text-tinta">{{ $user->matricula }}</span>
                                        @if($user->second_matricula)
                                            <span class="mt-1 block text-xs text-musgo">Segunda: <span class="tabular-nums">{{ $user->second_matricula }}</span></span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap !px-4 py-3.5 tabular-nums text-tinta">{{ $user->cpf }}</td>
                                    <td class="whitespace-nowrap !px-4 py-3.5">
                                        <span class="{{ $tomCargo }} inline-flex rounded-full px-2.5 py-1 text-[13px] font-semibold ring-1 ring-inset">{{ $user->role }}</span>
                                    </td>
                                    @if($podeGerenciar)
                                        <td class="whitespace-nowrap !px-4 py-3.5">
                                            <div class="flex items-center gap-2">
                                                <a href="{{ $editRoute }}" class="btn-sre-outline"><i class="fas fa-pen text-esmeralda" aria-hidden="true"></i>Editar<span class="sr-only"> {{ $user->name }}</span></a>
                                                @if(auth()->id() !== $user->id)
                                                    <form action="{{ $deleteRoute }}" method="POST" class="m-0" onsubmit="return confirm('Excluir este usuário? Esta ação não pode ser desfeita.')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn-sre-danger"><i class="fas fa-trash" aria-hidden="true"></i>Excluir<span class="sr-only"> {{ $user->name }}</span></button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($users->hasPages())
                    <div class="border-t border-musgo/10 !p-5">
                        {{ $users->withQueryString()->links('pagination::sre') }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-dynamic-component>
