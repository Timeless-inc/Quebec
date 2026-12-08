@php
    $usuario = Auth::user();
    // Dados que o aluno só muda por pedido analisado pela CRADT.
    $dados = [
        'name' => ['Nome', 'Novo nome', $usuario->name],
        'matricula' => ['Matrícula principal', 'Nova matrícula principal', $usuario->matricula],
        'second_matricula' => ['Segunda matrícula', $usuario->second_matricula ? 'Nova segunda matrícula' : 'Segunda matrícula a adicionar', $usuario->second_matricula],
        'cpf' => ['CPF', 'Novo CPF', $usuario->cpf],
        'rg' => ['RG', 'Novo RG', $usuario->rg],
    ];
    $situacoes = [
        'pending' => ['Pendente', 'tone-amber', 'fa-clock'],
        'approved' => ['Aprovado', 'tone-emerald', 'fa-check-circle'],
        'rejected' => ['Rejeitado', 'tone-red', 'fa-times-circle'],
        'needs_review' => ['Em revisão', 'tone-violet', 'fa-search'],
    ];
    $aviso = ['password-updated' => 'Senha atualizada.', 'verification-link-sent' => 'Enviamos um novo link de verificação para o seu e-mail.'][session('status')] ?? session('status');
    $inputArquivo = 'block w-full cursor-pointer rounded-[10px] border border-musgo/30 bg-white text-sm text-musgo file:mr-3 file:h-11 file:cursor-pointer file:border-0 file:bg-menta file:px-4 file:text-sm file:font-semibold file:text-floresta focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-campus/25';
@endphp

<x-app-layout>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-user" title="Perfil" :subtitle="$usuario->name . ' · ' . $usuario->email" />

        @if($aviso)
            <p class="mb-0 rounded-2xl !border border-campus/40 bg-menta !px-4 !py-3 text-sm font-semibold text-floresta" role="status">
                <i class="fas fa-check-circle mr-1.5" aria-hidden="true"></i>{{ $aviso }}
            </p>
        @endif

        @if($errors->any())
            <div class="rounded-2xl !border border-red-300 bg-red-50 !p-4 sm:!px-5" role="alert">
                <ul class="mb-0 list-disc !pl-5 text-sm text-red-800">
                    {{-- Escapa tudo (a mensagem repete o que foi digitado) e devolve só o negrito. --}}
                    @foreach($errors->all() as $erro)
                        <li>{!! str_replace(['&lt;b&gt;', '&lt;/b&gt;'], ['<b>', '</b>'], e($erro)) !!}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($usuario->isDiretorGeral())
            <div class="sre-card !p-5 sm:!p-6">@include('profile.partials.update-profile-information-form')</div>
            <div class="sre-card !p-5 sm:!p-6">@include('profile.partials.update-password-form')</div>
        @else
            <section class="sre-card !p-5 sm:!p-6" aria-labelledby="titulo-dados">
                <h2 id="titulo-dados" class="sre-card-title !mb-1"><i class="fas fa-id-card" aria-hidden="true"></i>Meus dados</h2>
                <p class="!mb-2 text-sm text-musgo">Para mudar um dado, marque "Alterar", informe o novo valor e anexe um comprovante. A mudança só vale depois que a CRADT aprovar.</p>

                <form method="POST" action="{{ route('profile.request-update') }}" enctype="multipart/form-data" id="form-alteracao"
                    x-data="{ marcados: 0, enviando: false }"
                    x-init="marcados = $el.querySelectorAll('[data-alterar]:checked').length"
                    @change="marcados = $el.querySelectorAll('[data-alterar]:checked').length"
                    @submit="setTimeout(() => enviando = !$event.defaultPrevented)">
                    @csrf

                    <ul class="m-0 list-none divide-y divide-musgo/10 !p-0">
                        @foreach($dados as $campo => [$rotulo, $rotuloNovo, $atual])
                            <li class="!py-4" x-data="{ marcado: {{ old("fields.$campo.selected") ? 'true' : 'false' }}, remover: {{ old("fields.$campo.remove") ? 'true' : 'false' }} }">
                                <div class="flex items-center justify-between !gap-4">
                                    <div class="min-w-0">
                                        <p class="mb-0 text-sm text-musgo">{{ $rotulo }}</p>
                                        <p class="mb-0 break-words text-base font-bold text-tinta">{{ $atual ?: 'Não cadastrado' }}</p>
                                    </div>
                                    <label class="btn-sre-outline shrink-0 cursor-pointer" :class="marcado && '!border-esmeralda !bg-menta'">
                                        <input type="checkbox" name="fields[{{ $campo }}][selected]" x-model="marcado" data-alterar
                                            class="rounded border-musgo/40 text-esmeralda focus:ring-esmeralda" aria-controls="alterar-{{ $campo }}">
                                        Alterar<span class="sr-only"> {{ $rotulo }}</span>
                                    </label>
                                </div>

                                <div id="alterar-{{ $campo }}" x-show="marcado" x-cloak class="!mt-4 grid grid-cols-1 items-start !gap-4 rounded-xl bg-papel !p-4 sm:grid-cols-2">
                                    <x-campo :id="'novo-' . $campo" :rotulo="$rotuloNovo">
                                        <input type="text" id="novo-{{ $campo }}" name="fields[{{ $campo }}][value]" value="{{ old("fields.$campo.value") }}"
                                            class="auth-input disabled:bg-slate-100" data-campo="{{ $campo }}" :disabled="!marcado || remover" :required="marcado && !remover">
                                        <input type="hidden" name="fields[{{ $campo }}][current]" value="{{ $atual }}">
                                        <p class="mb-0 !mt-1.5 text-sm font-medium text-red-700" data-duplicado="{{ $campo }}" role="status"></p>
                                        @if($campo === 'second_matricula' && $atual)
                                            <label class="mb-0 !mt-2 flex items-center !gap-2 text-sm font-semibold text-red-800">
                                                <input type="checkbox" name="fields[second_matricula][remove]" x-model="remover" class="rounded border-musgo/40 text-red-700 focus:ring-red-600">
                                                Remover segunda matrícula
                                            </label>
                                        @endif
                                    </x-campo>
                                    <x-campo :id="'comprovante-' . $campo" rotulo="Comprovante" ajuda="PDF até 2 MB ou imagem até 5 MB.">
                                        <div>
                                            <input type="file" id="comprovante-{{ $campo }}" name="fields[{{ $campo }}][document]" class="{{ $inputArquivo }}"
                                                accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" :disabled="!marcado" :required="marcado">
                                        </div>
                                    </x-campo>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="flex flex-col !gap-3 border-t border-musgo/10 !pt-4 sm:flex-row sm:items-center sm:justify-end">
                        <p class="mb-0 text-sm text-musgo" x-show="!marcados">Marque ao menos um dado para enviar.</p>
                        <button type="submit" class="btn-sre-primary disabled:!cursor-not-allowed" :disabled="!marcados || enviando">
                            <i class="fas fa-paper-plane" aria-hidden="true"></i><span x-text="enviando ? 'Enviando...' : 'Enviar pedido de alteração'">Enviar pedido de alteração</span>
                        </button>
                    </div>
                </form>
            </section>

            <section class="sre-card !p-5 sm:!p-6" aria-labelledby="titulo-historico">
                <h2 id="titulo-historico" class="sre-card-title !mb-1"><i class="fas fa-history" aria-hidden="true"></i>Pedidos de alteração</h2>
                <ul class="m-0 list-none divide-y divide-musgo/10 !p-0">
                    @forelse($profileRequests as $pedido)
                        @php [$texto, $tom, $icone] = $situacoes[$pedido->status] ?? [$pedido->status, 'tone-forest', 'fa-question-circle']; @endphp
                        <li class="flex flex-col !gap-2 !py-3.5 sm:flex-row sm:items-start sm:justify-between sm:!gap-6">
                            <div class="min-w-0 break-words">
                                <p class="mb-0 text-sm font-bold text-floresta">{{ $dados[$pedido->field][0] ?? $pedido->field }}</p>
                                <p class="mb-0 text-[15px] text-tinta">
                                    <span class="text-musgo">{{ $pedido->current_value ?: 'Não cadastrado' }}</span>
                                    <i class="fas fa-arrow-right mx-1.5 text-xs text-musgo" aria-hidden="true"></i><span class="sr-only">para</span>
                                    <span class="font-bold">{{ $pedido->new_value ?: 'Remover' }}</span>
                                </p>
                                @if($pedido->admin_comment)
                                    <p class="mb-0 !mt-1 text-sm text-musgo">Observação da CRADT: {{ $pedido->admin_comment }}</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center !gap-3 sm:flex-col sm:items-end sm:!gap-1">
                                <span class="{{ $tom }} inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[13px] font-bold ring-1 ring-inset"><i class="fas {{ $icone }}" aria-hidden="true"></i>{{ $texto }}</span>
                                <time class="text-sm tabular-nums text-musgo" datetime="{{ $pedido->created_at->toIso8601String() }}">{{ $pedido->created_at->format('d/m/Y H:i') }}</time>
                            </div>
                        </li>
                    @empty
                        <li class="!py-6 text-center text-sm text-musgo">Você ainda não pediu nenhuma alteração.</li>
                    @endforelse
                </ul>
            </section>

            <div class="sre-card !p-5 sm:!p-6">@include('profile.partials.update-password-form')</div>
        @endif
    </div>

    <script>
        // Máscaras e aviso de dado já usado por outra pessoa, nos campos de novo valor.
        (function () {
            const rotulos = { cpf: 'CPF', rg: 'RG', matricula: 'número de matrícula' };
            const mascaras = {
                cpf: (v) => v.replace(/\D/g, '').slice(0, 11).replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2'),
                rg: (v) => v.replace(/\D/g, '').slice(0, 9).replace(/^(\d{2})(\d)/, '$1.$2').replace(/^(\d{2}\.\d{3})(\d)/, '$1.$2').replace(/(\.\d{3})(\d{1,2})$/, '$1-$2'),
            };
            document.querySelectorAll('#form-alteracao [data-campo]').forEach((input) => {
                const campo = input.dataset.campo;
                const aviso = document.querySelector(`[data-duplicado="${campo}"]`);
                input.addEventListener('input', () => {
                    if (mascaras[campo]) input.value = mascaras[campo](input.value);
                    aviso.textContent = '';
                });
                if (!rotulos[campo]) return;
                input.addEventListener('blur', () => {
                    if (!input.value.trim()) return;
                    fetch(`/profile/check-duplicate?field=${campo}&value=${encodeURIComponent(input.value)}`)
                        .then((r) => r.json())
                        .then((d) => { aviso.textContent = d.exists ? `Este ${rotulos[campo]} já está registrado para outro usuário.` : ''; })
                        .catch((e) => console.error('Erro na verificação:', e));
                });
            });
        })();
    </script>
</x-app-layout>
