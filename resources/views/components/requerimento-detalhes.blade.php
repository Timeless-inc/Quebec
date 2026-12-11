@props(['requerimento', 'aluno' => false, 'completo' => false])

@php
    // Visão do aluno: encaminhado e devolvido são etapas internas, ele vê "Em andamento" e não vê mensagens internas nem a chave.
    $status = $aluno && in_array($requerimento->status, ['encaminhado', 'devolvido']) ? 'em_andamento' : $requerimento->status;
    $dadosExtraBrutos = $requerimento->dadosExtra;
    $dadosExtra = is_string($dadosExtraBrutos) ? (json_decode($dadosExtraBrutos, true) ?: []) : ($dadosExtraBrutos ?: []);
    $encaminhamento = $requerimento->forwarding;

    $camposSolicitante = [
        'Nome' => $requerimento->nomeCompleto,
        'Matrícula' => $requerimento->matricula,
        'E-mail' => $requerimento->email,
        'CPF' => $requerimento->cpf,
    ];
    if ($completo) {
        $camposSolicitante += [
            'Telefone' => $requerimento->celular,
            'Curso' => $requerimento->curso,
            'Período' => $requerimento->periodo,
            'Campus' => $requerimento->campus,
        ];
    }
    if (! $aluno) {
        $camposSolicitante['Chave'] = $requerimento->key;
    }

    $rotulosDadosExtra = [
        'ano' => 'Ano',
        'semestre' => 'Semestre',
        'via' => 'Via',
        'opcao_reintegracao' => 'Opção de reintegração',
        'componente_curricular' => 'Componente curricular',
        'nome_professor' => 'Nome do professor',
        'unidade' => 'Unidade',
        'ano_semestre' => 'Ano/Semestre',
    ];
    $camposExtras = collect($rotulosDadosExtra)
        ->mapWithKeys(fn ($rotulo, $campo) => [$rotulo => $dadosExtra[$campo] ?? null])
        ->filter();

    // Aceita array já decodificado ou JSON em string; achata listas aninhadas.
    $listarArquivos = fn ($valor) => collect(\Illuminate\Support\Arr::flatten(is_string($valor) ? (json_decode($valor, true) ?: []) : ($valor ?: [])))->filter()->values();
    $anexosSolicitacao = $listarArquivos($requerimento->anexarArquivos);
    $anexosFinalizacao = $status === 'finalizado' ? $listarArquivos($requerimento->anexos_finalizacao ?? null) : collect();

    // Resposta da equipe: cada item é [título, texto, autoria].
    $respostas = [];
    $autor = $requerimento->finalizado_por;
    if ($status === 'finalizado' && $requerimento->resposta) {
        $respostas[] = ['Resposta', $requerimento->resposta, $autor ? "Finalizado por $autor" : null];
    }
    if ($status === 'indeferido') {
        if ($requerimento->resposta) {
            $respostas[] = ['Resposta', $requerimento->resposta, $autor ? "Indeferido por $autor" : null];
        }
        if ($requerimento->motivo) {
            $respostas[] = ['Motivo do indeferimento', $requerimento->motivo, null];
        }
    }
    if ($status === 'pendente') {
        if ($requerimento->resposta) {
            $respostas[] = ['Resposta', $requerimento->resposta, $autor ? "Marcado como pendente por $autor" : null];
        }
        if ($requerimento->motivo) {
            $respostas[] = ['Motivo da pendência', $requerimento->motivo, null];
        }
    }
    if ($status === 'devolvido') {
        $quemDevolveu = $encaminhamento?->receiver?->name ?? 'Não informado';
        $quandoDevolveu = $encaminhamento?->updated_at?->format('d/m/Y H:i') ?? 'data não registrada';
        $respostas[] = ['Motivo da devolução', $encaminhamento?->internal_message ?: 'Nenhuma mensagem informada', "Devolvido por $quemDevolveu em $quandoDevolveu"];
    }
@endphp

<div class="modal fade" id="detalhesModal-{{ $requerimento->id }}" tabindex="-1" aria-labelledby="detalhesModalLabel-{{ $requerimento->id }}" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content overflow-hidden rounded-2xl border-0 bg-papel text-left shadow-xl">
            <div class="flex items-start justify-between !gap-3 border-b border-musgo/15 bg-white !px-4 !py-4 sm:!px-6">
                <div class="flex min-w-0 items-center !gap-3">
                    <span class="tone-emerald hidden size-12 shrink-0 items-center justify-center rounded-xl text-xl ring-1 ring-inset sm:flex"><i class="fas fa-file-alt" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center !gap-x-3 !gap-y-1">
                            <h2 class="mb-0 text-xl font-bold text-floresta" id="detalhesModalLabel-{{ $requerimento->id }}">Requerimento <span class="tabular-nums">#{{ $requerimento->id }}</span></h2>
                            <x-status-tag :status="$status" />
                        </div>
                        <p class="mb-0 !mt-1 break-words text-sm text-musgo">{{ $requerimento->tipoRequisicao }} · criado em <span class="tabular-nums">{{ $requerimento->created_at->format('d/m/Y H:i') }}</span></p>
                    </div>
                </div>
                <button type="button" class="flex size-9 shrink-0 items-center justify-center rounded-lg text-musgo transition-colors hover:bg-menta/60 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-campus/30" data-bs-dismiss="modal" aria-label="Fechar">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>

            <div class="modal-body !p-4 sm:!p-6">
                {{-- Quem pediu fica ao lado (no celular, antes); o conteúdo do pedido ocupa a coluna larga. --}}
                <div class="flex flex-col !gap-4 lg:flex-row lg:items-start">
                    <x-detalhe-secao titulo="Solicitante" icone="fa-id-card" class="lg:order-2 lg:w-80 lg:shrink-0">
                        <dl class="mb-0 grid grid-cols-1 !gap-3 sm:grid-cols-2 lg:grid-cols-1">
                            @foreach($camposSolicitante as $rotulo => $valor)
                                <div class="min-w-0">
                                    <dt class="text-xs font-semibold text-musgo">{{ $rotulo }}</dt>
                                    <dd class="mb-0 break-words font-semibold tabular-nums text-tinta {{ $rotulo === 'Chave' ? 'font-mono text-xs' : 'text-sm' }}">{{ $valor ?: '-' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </x-detalhe-secao>

                    <div class="flex min-w-0 flex-1 flex-col !gap-4 lg:order-1">
                        {{-- O que a equipe disse vem primeiro: é o que se procura ao abrir um pedido decidido. --}}
                        @foreach($respostas as [$titulo, $texto, $autoria])
                            <x-detalhe-secao :titulo="$titulo" icone="fa-comment-dots">
                                <p class="mb-0 whitespace-pre-line break-words text-[15px] leading-relaxed text-tinta">{{ $texto }}</p>
                                @if($autoria)
                                    <p class="mb-0 !mt-3 border-t border-musgo/10 !pt-3 text-xs font-semibold text-musgo">{{ $autoria }}</p>
                                @endif
                            </x-detalhe-secao>
                        @endforeach

                        @if($status === 'encaminhado')
                            <x-detalhe-secao titulo="Encaminhamento" icone="fa-share">
                                <dl class="mb-0 grid grid-cols-1 !gap-3 sm:grid-cols-2">
                                    <div>
                                        <dt class="text-xs font-semibold text-musgo">Encaminhado para</dt>
                                        <dd class="mb-0 text-sm font-semibold text-tinta">{{ $encaminhamento?->receiver?->name ?? 'Não especificado' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs font-semibold text-musgo">Data</dt>
                                        <dd class="mb-0 text-sm font-semibold tabular-nums text-tinta">{{ $encaminhamento?->created_at?->format('d/m/Y H:i') ?? 'Não especificada' }}</dd>
                                    </div>
                                    @if($encaminhamento?->internal_message)
                                        <div class="sm:col-span-2">
                                            <dt class="text-xs font-semibold text-musgo">Mensagem interna</dt>
                                            <dd class="mb-0 whitespace-pre-line break-words text-sm text-tinta">{{ $encaminhamento->internal_message }}</dd>
                                        </div>
                                    @endif
                                </dl>
                            </x-detalhe-secao>
                        @endif

                        @if($camposExtras->isNotEmpty())
                            <x-detalhe-secao titulo="Informações do pedido" icone="fa-info-circle">
                                <dl class="mb-0 grid grid-cols-1 !gap-3 sm:grid-cols-2">
                                    @foreach($camposExtras as $rotulo => $valor)
                                        <div class="min-w-0">
                                            <dt class="text-xs font-semibold text-musgo">{{ $rotulo }}</dt>
                                            <dd class="mb-0 break-words text-sm font-semibold text-tinta">{{ $valor }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </x-detalhe-secao>
                        @endif

                        <x-detalhe-secao titulo="Observações" icone="fa-align-left">
                            <p class="mb-0 whitespace-pre-line break-words text-[15px] leading-relaxed {{ $requerimento->observacoes ? 'text-tinta' : 'text-musgo' }}">{{ $requerimento->observacoes ?: 'Nenhuma observação fornecida.' }}</p>
                        </x-detalhe-secao>

                        <x-detalhe-secao titulo="Anexos" icone="fa-paperclip">
                            <x-requerimento-anexos :arquivos="$anexosSolicitacao" vazio="O aluno não enviou anexos." />
                        </x-detalhe-secao>

                        @if($status === 'finalizado')
                            <x-detalhe-secao titulo="Anexos da finalização" icone="fa-file-signature">
                                <x-requerimento-anexos :arquivos="$anexosFinalizacao" vazio="Nenhum anexo na finalização." />
                            </x-detalhe-secao>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex justify-end border-t border-musgo/15 bg-white !px-4 !py-3 sm:!px-6">
                <button type="button" class="btn-sre-outline" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>
