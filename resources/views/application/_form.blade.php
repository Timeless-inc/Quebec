{{--
    Formulário de requerimento, usado em "Novo requerimento" (index) e na correção (edit).
    $requerimento nulo = novo. A validação usa required/pattern e mostra o erro em cada campo; o servidor confere de novo.
--}}
@php
    $requerimento = $requerimento ?? null;
    $editando = $requerimento !== null;
    $usuario = Auth::user();
    // Na criação os padrões vêm do último envio; na edição, do próprio requerimento (que grava nomes, não os números).
    $padrao = $editando
        ? [
            'celular' => $requerimento->celular,
            'orgaoExpedidor' => $requerimento->orgaoExpedidor,
            'campus' => $requerimento->campus,
            'matricula' => $requerimento->matricula,
            'situacao' => array_search($requerimento->situacao, [1 => 'Matriculado', 2 => 'Graduado', 3 => 'Desvinculado']),
            'curso' => array_search($requerimento->curso, $cursos),
            'periodo' => $requerimento->periodo,
            'turno' => $requerimento->turno,
            'observacoes' => $requerimento->observacoes,
        ]
        : [
            'celular' => $celular ?? '',
            'orgaoExpedidor' => $orgaoExpedidor ?? '',
            'campus' => $campus ?? '',
            'matricula' => $matricula ?? $usuario->matricula,
            'situacao' => $situacao ?? '',
            'curso' => $curso ?? '',
            'periodo' => $periodo ?? '',
            'turno' => $turno ?? '',
            'observacoes' => '',
        ];
    $valor = fn (string $campo) => old($campo, $padrao[$campo] ?? '');
    $invalido = fn (string $campo) => $errors->has($campo) ? 'true' : 'false';

    $identificacao = [
        'nomeCompleto' => ['Nome completo', $editando ? $requerimento->nomeCompleto : $usuario->name],
        'cpf' => ['CPF', $editando ? $requerimento->cpf : $usuario->cpf],
        'rg' => ['RG', $editando ? $requerimento->rg : $usuario->rg],
        'email' => ['E-mail', $editando ? $requerimento->email : $usuario->email],
    ];
    $faltando = $editando ? [] : array_column(array_filter($identificacao, fn ($dado) => blank($dado[1])), 0);

    $matriculas = array_values(array_unique(array_filter([$padrao['matricula'], $usuario->matricula, $usuario->second_matricula])));
    $matriculaFixa = $editando && $requerimento->status !== 'pendente';

    $selects = [
        'situacao' => ['Situação', [1 => 'Matriculado', 2 => 'Graduado', 3 => 'Desvinculado']],
        'curso' => ['Curso', array_map(fn ($nome) => $nome === 'Informatica para Internet' ? 'Informática para Internet' : $nome, $cursos)],
        'periodo' => ['Período', array_combine(range(1, 8), array_map(fn ($n) => "{$n}º", range(1, 8)))],
        'turno' => ['Turno', ['manhã' => 'Manhã', 'tarde' => 'Tarde']],
    ];

    $tipoInicial = $editando ? array_search($requerimento->tipoRequisicao, $tiposRequisicao) : old('tipoRequisicao', request('tipo'));
    $arquivosAtuais = $anexosAtuais ?? [];
    $extras = old('dadosExtra', $dadosExtra ?? []);
@endphp

<form method="POST" action="{{ $editando ? route('application.update', $requerimento->id) : route('application.store') }}"
    enctype="multipart/form-data" id="form-requerimento" class="space-y-6">
    @csrf
    @if($editando) @method('PUT') @endif

    @if($errors->any())
        <div class="rounded-2xl !border border-red-300 bg-red-50 !p-4 sm:!px-5" role="alert">
            <p class="!mb-1 text-sm font-bold text-red-800">Não foi possível enviar. Revise:</p>
            <ul class="mb-0 list-disc !pl-5 text-sm text-red-800">
                @foreach($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
            <p class="mb-0 !mt-2 text-sm text-red-800">Arquivos anexados precisam ser escolhidos novamente.</p>
        </div>
    @endif

    <section class="sre-card !p-5 sm:!p-6" aria-labelledby="titulo-pedido">
        <h2 id="titulo-pedido" class="sre-card-title !mb-4"><i class="fas fa-file-alt" aria-hidden="true"></i>O que você precisa</h2>

        <div class="space-y-5">
            @if($editando)
                <div>
                    <p class="!mb-1 text-sm font-semibold text-floresta">Tipo de requerimento</p>
                    <p class="mb-0 text-base font-bold text-tinta">{{ $requerimento->tipoRequisicao }}</p>
                    <p class="mb-0 !mt-1 text-sm text-musgo">O tipo não muda depois do envio.</p>
                    <input type="hidden" id="tipoRequisicao" name="tipoRequisicao" value="{{ $tipoInicial }}">
                </div>
            @else
                <x-campo id="tipoRequisicao" rotulo="Tipo de requerimento" ajuda="Alguns tipos só abrem em períodos específicos.">
                    <select id="tipoRequisicao" name="tipoRequisicao" class="auth-input" aria-invalid="{{ $invalido('tipoRequisicao') }}" required>
                        <option value="">Selecione o tipo</option>
                        @foreach($tiposRequisicao as $id => $nome)
                            <option value="{{ $id }}" @selected($tipoInicial == $id)>{{ $nome }}</option>
                        @endforeach
                        @if(!empty($tiposIndisponiveis))
                            <optgroup label="Indisponíveis no momento">
                                @foreach($tiposIndisponiveis as $id => $nome)
                                    <option value="{{ $id }}" disabled>{{ $nome }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </x-campo>
            @endif

            {{-- Campos e anexos que o tipo exige: preenchidos pelo script abaixo, sempre à vista. --}}
            <fieldset id="bloco-do-tipo" class="rounded-xl bg-papel !p-4" hidden>
                <legend class="sr-only">Informações e documentos exigidos por este tipo</legend>
                <p id="aviso-arquivos" class="!mb-3 text-sm text-musgo" hidden>Anexe em PDF (até 2 MB) ou imagem (até 5 MB). Total por envio: 10 MB.</p>
                <div id="campos-do-tipo" class="grid grid-cols-1 !gap-4 sm:grid-cols-2"></div>
            </fieldset>

            <x-campo id="observacoes" rotulo="Observações" opcional>
                <textarea id="observacoes" name="observacoes" rows="4" maxlength="1000" class="auth-input h-auto min-h-28 py-3">{{ $valor('observacoes') }}</textarea>
            </x-campo>
        </div>
    </section>

    <section class="sre-card !p-5 sm:!p-6" aria-labelledby="titulo-academicos">
        <h2 id="titulo-academicos" class="sre-card-title !mb-4"><i class="fas fa-graduation-cap" aria-hidden="true"></i>Dados acadêmicos</h2>

        <div class="grid grid-cols-1 !gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-campo id="campus" rotulo="Campus">
                <input type="text" id="campus" name="campus" value="{{ $valor('campus') }}" placeholder="ex.: Igarassu" class="auth-input" aria-invalid="{{ $invalido('campus') }}" required>
            </x-campo>

            <x-campo id="matricula" rotulo="Matrícula">
                @if($matriculaFixa)
                    <p class="mb-0 flex h-12 items-center text-base font-bold tabular-nums text-tinta">{{ $requerimento->matricula }}</p>
                    <input type="hidden" id="matricula" name="matricula" value="{{ $requerimento->matricula }}">
                @else
                    <select id="matricula" name="matricula" class="auth-input" aria-invalid="{{ $invalido('matricula') }}" required>
                        <option value="">Selecione</option>
                        @foreach($matriculas as $numero)
                            <option value="{{ $numero }}" @selected($valor('matricula') == $numero)>{{ $numero }}</option>
                        @endforeach
                    </select>
                @endif
            </x-campo>

            @foreach($selects as $campo => [$rotulo, $opcoes])
                <x-campo :id="$campo" :rotulo="$rotulo">
                    <select id="{{ $campo }}" name="{{ $campo }}" class="auth-input" aria-invalid="{{ $invalido($campo) }}" required>
                        <option value="">Selecione</option>
                        @foreach($opcoes as $id => $nome)
                            <option value="{{ $id }}" @selected((string) $valor($campo) === (string) $id)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </x-campo>
            @endforeach
        </div>
    </section>

    <section class="sre-card !p-5 sm:!p-6" aria-labelledby="titulo-contato">
        <h2 id="titulo-contato" class="sre-card-title !mb-4"><i class="fas fa-id-card" aria-hidden="true"></i>Identificação e contato</h2>

        <dl class="mb-0 grid grid-cols-1 !gap-x-6 !gap-y-3 rounded-xl bg-papel !p-4 sm:grid-cols-2">
            @foreach($identificacao as $campo => [$rotulo, $dado])
                <div class="min-w-0">
                    <dt class="text-sm font-normal text-musgo">{{ $rotulo }}</dt>
                    <dd class="mb-0 break-words text-[15px] font-bold text-tinta">{{ $dado ?: 'Não cadastrado' }}</dd>
                    @unless($editando)
                        <input type="hidden" name="{{ $campo }}" value="{{ $dado }}">
                    @endunless
                </div>
            @endforeach
        </dl>

        @if($faltando)
            <p class="mb-0 !mt-3 rounded-lg !border border-amber-300 bg-amber-50 !px-3 !py-2 text-sm font-semibold text-amber-900">
                <i class="fas fa-exclamation-circle mr-1.5" aria-hidden="true"></i>Falta no seu cadastro: {{ implode(', ', $faltando) }}. <a href="{{ route('profile.edit') }}" class="underline">Peça a inclusão no Perfil</a> antes de enviar.
            </p>
        @else
            <p class="mb-0 !mt-3 text-sm text-musgo">Algum dado errado? <a href="{{ route('profile.edit') }}" class="font-semibold text-esmeralda underline underline-offset-2">Peça a alteração no Perfil</a>.</p>
        @endif

        <div class="!mt-5 grid grid-cols-1 !gap-4 sm:grid-cols-2">
            <x-campo id="celular" rotulo="Celular">
                <input type="tel" id="celular" name="celular" value="{{ $valor('celular') }}" placeholder="(00) 9 0000-0000" inputmode="numeric" autocomplete="tel-national"
                    pattern="\(\d{2}\) \d \d{4}-\d{4}" title="Informe o celular com DDD, 11 dígitos" class="auth-input" aria-invalid="{{ $invalido('celular') }}" required>
            </x-campo>
            <x-campo id="orgaoExpedidor" rotulo="Órgão expedidor do RG">
                <input type="text" id="orgaoExpedidor" name="orgaoExpedidor" value="{{ $valor('orgaoExpedidor') }}" placeholder="ex.: SDS" class="auth-input" aria-invalid="{{ $invalido('orgaoExpedidor') }}" required>
            </x-campo>
        </div>
    </section>

    <div class="flex flex-col-reverse !gap-3 sm:flex-row sm:justify-end">
        <a href="{{ route('dashboard') }}" class="btn-sre-outline">Cancelar</a>
        <button type="submit" class="btn-sre-primary sm:min-w-[14rem]">
            <i class="fas {{ $editando ? 'fa-check' : 'fa-paper-plane' }}" aria-hidden="true"></i><span data-texto>{{ $editando ? 'Salvar alterações' : 'Enviar requerimento' }}</span>
        </button>
    </div>
</form>

<script>
    (function () {
        const arquivo = (chave, rotulo) => ({ chave, rotulo, tipo: 'file' });
        const texto = (chave, rotulo, maximo = 255) => ({ chave, rotulo, tipo: 'text', maximo });
        const escolha = (chave, rotulo, opcoes) => ({ chave, rotulo, tipo: 'select', opcoes });

        const periodoLetivo = [texto('ano', 'Ano', 4), escolha('semestre', 'Semestre', ['1', '2'])];
        const sobreAvaliacao = [
            texto('componente_curricular', 'Componente curricular'),
            texto('nome_professor', 'Nome do professor'),
            escolha('unidade', 'Unidade', ['1ª unidade', '2ª unidade', '3ª unidade', '4ª unidade', 'Exame Final']),
            texto('ano_semestre', 'Ano/Semestre', 50),
        ];
        const ementas = arquivo('ementas', 'Ementas das disciplinas cursadas com aprovação');
        const empresa = arquivo('declaracao_empresa', 'Declaração da empresa com o respectivo horário');
        const militar = arquivo('atestado_ou_militar', 'Atestado médico ou declaração de unidade militar');

        // Número do tipo => o que ele exige.
        const porTipo = {
            1: [
                arquivo('declaracao_transferencia', 'Declaração de transferência'),
                arquivo('historico_fundamental', 'Histórico escolar do ensino fundamental (original)'),
                arquivo('historico_medio', 'Histórico escolar do ensino médio (original)'),
                arquivo('historico_superior', 'Histórico escolar do ensino superior (original)'),
                ementas,
            ],
            6: periodoLetivo,
            10: [arquivo('atestado_ou_ctps', 'Atestado médico ou cópia da CTPS (identificação e contrato)'), empresa],
            13: periodoLetivo,
            14: [escolha('via', 'Via', ['1ª via', '2ª via']), ...periodoLetivo],
            15: [militar],
            19: periodoLetivo,
            20: [arquivo('historico_ou', 'Histórico escolar (fundamental, médio ou superior)'), ementas],
            21: [arquivo('atestado', 'Atestado médico'), empresa, ementas],
            24: [escolha('opcao_reintegracao', 'Opção de reintegração', ['Reintegração', 'Estágio', 'Entrega do Relatório de Estágio', 'TCC'])],
            28: [militar],
            30: sobreAvaliacao,
            31: sobreAvaliacao,
            32: sobreAvaliacao,
        };

        const valores = @js((object) $extras);
        const atuais = @js((object) $arquivosAtuais);
        const form = document.getElementById('form-requerimento');
        const tipo = document.getElementById('tipoRequisicao');
        const bloco = document.getElementById('bloco-do-tipo');
        const caixa = document.getElementById('campos-do-tipo');
        const criar = (tag, props) => Object.assign(document.createElement(tag), props);

        // Montado com a API do DOM (sem innerHTML): os valores vêm do que o aluno digitou.
        function campo(c) {
            const id = 'campo-' + c.chave;
            const div = criar('div', { className: c.tipo === 'file' ? 'min-w-0 sm:col-span-2' : 'min-w-0' });
            div.append(criar('label', { htmlFor: id, textContent: c.rotulo, className: 'mb-1.5 block text-sm font-semibold text-floresta' }));

            if (c.tipo === 'file') {
                const atual = atuais[c.chave];
                div.append(criar('input', {
                    type: 'file', id, name: `anexarArquivos[${c.chave}]`, required: !atual,
                    accept: '.pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp',
                    className: 'block w-full cursor-pointer rounded-[10px] border border-musgo/30 bg-white text-sm text-musgo file:mr-3 file:h-11 file:cursor-pointer file:border-0 file:bg-menta file:px-4 file:text-sm file:font-semibold file:text-floresta focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-campus/25 aria-[invalid=true]:border-red-600',
                }));
                if (atual) {
                    const nota = criar('p', { className: 'mb-0 !mt-1.5 break-all text-sm text-musgo', textContent: 'Arquivo atual: ' });
                    nota.append(
                        criar('a', { href: atual.url, target: '_blank', rel: 'noopener', textContent: atual.name, className: 'font-semibold text-esmeralda underline' }),
                        '. Escolha outro só se quiser substituir.',
                    );
                    div.append(nota);
                }
                return div;
            }

            const input = c.tipo === 'select'
                ? criar('select', { id, name: `dadosExtra[${c.chave}]`, required: true, className: 'auth-input' })
                : criar('input', { type: 'text', id, name: `dadosExtra[${c.chave}]`, required: true, maxLength: c.maximo, className: 'auth-input' });
            if (c.tipo === 'select') input.append(new Option('Selecione', ''), ...c.opcoes.map((o) => new Option(o, o)));
            input.value = valores[c.chave] ?? '';
            div.append(input);
            return div;
        }

        function desenhar() {
            const lista = porTipo[Number(tipo.value)] || [];
            caixa.replaceChildren(...lista.map(campo));
            bloco.hidden = !lista.length;
            document.getElementById('aviso-arquivos').hidden = !lista.some((c) => c.tipo === 'file');
        }
        tipo.addEventListener('change', desenhar);
        desenhar();

        const celular = document.getElementById('celular');
        const mascara = () => {
            celular.value = celular.value.replace(/\D/g, '').slice(0, 11)
                .replace(/^(\d{2})(\d)/, '($1) $2')
                .replace(/^(\(\d{2}\) \d)(\d)/, '$1 $2')
                .replace(/(\d{4})(\d)/, '$1-$2');
        };
        celular.addEventListener('input', mascara);
        mascara();

        // Mostra o que falta em cada campo, com a mensagem logo abaixo, em vez do balão do navegador.
        form.noValidate = true;
        const mensagemDe = (controle) => {
            if (!controle.validity.valueMissing) return controle.title || controle.validationMessage;
            if (controle.type === 'file') return 'Anexe o arquivo.';
            return controle.matches('select, [role="combobox"]') ? 'Selecione uma opção.' : 'Preencha este campo.';
        };
        function marcar(controle) {
            const id = controle.id + '-erro';
            document.getElementById(id)?.remove();
            controle.setAttribute('aria-invalid', !controle.validity.valid);
            controle.removeAttribute('aria-describedby');
            if (controle.validity.valid) return;
            controle.setAttribute('aria-describedby', id);
            controle.after(criar('p', { id, textContent: mensagemDe(controle), className: 'mb-0 !mt-1.5 text-sm font-medium text-red-700' }));
        }
        const revisar = (e) => {
            // Na caixa de busca (select-busca.js) a escolha dispara no <select> escondido: o aviso é do campo visível.
            const controle = e.target.closest('.sre-busca')?.querySelector('[role="combobox"]') ?? e.target;
            if (document.getElementById(controle.id + '-erro')) marcar(controle);
        };
        form.addEventListener('input', revisar);
        form.addEventListener('change', revisar);
        form.addEventListener('submit', (e) => {
            const controles = [...form.elements].filter((c) => c.willValidate);
            controles.forEach(marcar);
            const primeiro = controles.find((c) => !c.validity.valid);
            if (!primeiro) return;
            e.preventDefault();
            primeiro.focus();
        });

        // Evita envio duplicado. Espera os outros validadores (limite de arquivos) antes de travar o botão.
        form.addEventListener('submit', (e) => setTimeout(() => {
            if (e.defaultPrevented) return;
            const botao = form.querySelector('button[type="submit"]');
            botao.disabled = true;
            botao.querySelector('[data-texto]').textContent = 'Enviando...';
        }));
    })();
</script>
