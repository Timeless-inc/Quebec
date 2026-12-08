<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Dados de demonstração do painel da equipe (CRADT): cobre cada status, idade do requerimento, anexos, textos curtos e longos,
 * encaminhamentos, eventos (vários, com exceção) e solicitações de perfil. Serve para revisar a interface, não para produção.
 *
 * Rodar:    php artisan db:seed --class=CradtDemoSeeder
 * Refazer:  rodar de novo (apaga os dados de demonstração anteriores antes de criar).
 * Remover:  CRADT_DEMO_REMOVER=1 php artisan db:seed --class=CradtDemoSeeder   (PowerShell: $env:CRADT_DEMO_REMOVER=1; php artisan db:seed --class=CradtDemoSeeder)
 *
 * Os dados de demonstração se identificam pelo e-mail "@demo.ifpe.test" (usuários e requerimentos), pela chave "dede0000-..." dos
 * requerimentos (inclui os do aluno de teste aluno@aluno.com, usado para revisar a tela do aluno), por eventos criados por um
 * usuário de demonstração e por arquivos em storage/app/public/demo-cradt. Os anexos só abrem no navegador com `php artisan storage:link`.
 */
class CradtDemoSeeder extends Seeder
{
    private const DOMINIO = '@demo.ifpe.test';
    private const PASTA = 'demo-cradt';
    // Prefixo da chave (uuid) dos requerimentos de demonstração: identifica também os que pertencem ao aluno real de teste.
    private const MARCA_KEY = 'dede0000-';
    private const ALUNO_REAL = 'aluno@aluno.com';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Seeder de demonstração bloqueado em produção.');
            return;
        }

        $this->limpar();

        if (env('CRADT_DEMO_REMOVER')) {
            $this->command->info('Dados de demonstração removidos.');
            return;
        }

        $diretor = User::where('role', 'Diretor Geral')->first();
        $cradt = User::where('role', 'Cradt')->where('email', 'not like', '%'.self::DOMINIO)->first();
        if (! $diretor || ! $cradt) {
            $this->command->error('Rode antes o DatabaseSeeder: faltam os usuários Cradt e Diretor Geral.');
            return;
        }

        $senha = Hash::make('12345678');
        $equipe = User::create([
            'name' => 'Marina Teixeira', 'username' => 'marina.demo', 'email' => 'marina'.self::DOMINIO, 'password' => $senha,
            'cpf' => '390.533.447-05', 'rg' => '4455667', 'matricula' => 'DEMOCRADT01', 'role' => 'Cradt',
        ]);

        $alunos = [
            ['Maria Aparecida dos Santos Figueiredo de Albuquerque e Silva', '111.444.777-35', '2026DEMO0001', 'Informática para Internet'],
            ['João Pedro Lima', '529.982.247-25', '2026DEMO0002', 'Logística'],
            ['Ana Beatriz Souza', '168.995.350-09', '2026DEMO0003', 'Administração'],
            ['Li Wu', '935.411.347-80', '2026DEMO0004', 'Gestão da Qualidade'],
        ];
        // Aluno 4: conta real de teste (se existir), para ver a tela do aluno com dados. Sem ela, os casos dele são ignorados.
        $real = User::where('email', self::ALUNO_REAL)->first();
        if ($real) {
            $alunos[4] = [$real->name, $real->cpf, $real->matricula, 'Informática para Internet', $real->email, $real->rg];
        }
        $usuarios = [];
        foreach (array_slice($alunos, 0, 3) as $i => [$nome, $cpf, $matricula]) {
            $usuarios[$i] = User::create([
                'name' => $nome, 'username' => 'aluno'.($i + 1).'.demo', 'email' => 'aluno'.($i + 1).self::DOMINIO, 'password' => $senha,
                'cpf' => $cpf, 'rg' => '70000'.($i + 1), 'matricula' => $matricula, 'role' => 'Aluno',
            ]);
        }

        $arquivos = $this->criarArquivos();
        $this->criarRequerimentos($alunos, $arquivos, $cradt, $equipe, $diretor);
        $this->criarEventos($equipe, $usuarios[0], $usuarios[1]);
        $this->criarSolicitacoesDePerfil($usuarios);

        $this->command->info('Dados de demonstração criados. Busque por "DEMO" na fila para localizá-los.');
    }

    private function limpar(): void
    {
        $usuariosDemo = User::where('email', 'like', '%'.self::DOMINIO)->pluck('id');
        $requerimentos = DB::table('requerimentos')
            ->where('email', 'like', '%'.self::DOMINIO)->orWhere('key', 'like', self::MARCA_KEY.'%')->pluck('id');

        DB::table('request_forwardings')->whereIn('requerimento_id', $requerimentos)->delete();
        DB::table('requerimentos')->whereIn('id', $requerimentos)->delete();
        DB::table('profile_change_requests')->whereIn('user_id', $usuariosDemo)->delete();
        Event::withoutGlobalScopes()->withTrashed()->whereIn('created_by', $usuariosDemo)->forceDelete();
        User::whereIn('id', $usuariosDemo)->delete();
        Storage::disk('public')->deleteDirectory(self::PASTA);
        Storage::deleteDirectory(self::PASTA);
    }

    /** Arquivos mínimos e válidos (PNG de 1 pixel e PDF de uma página em branco). Devolve os caminhos relativos ao disco "public". */
    private function criarArquivos(): array
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        $pdf = "%PDF-1.1\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";
        $nomes = [
            'rg-frente.png' => $png,
            'comprovante-de-matricula.pdf' => $pdf,
            'declaracao-de-estagio-assinada-pela-empresa-parceira-versao-final-2026.pdf' => $pdf,
            'atestado-medico.pdf' => $pdf,
            'resposta-assinada.pdf' => $pdf,
            'historico-escolar-2026.pdf' => $pdf,
        ];
        foreach ($nomes as $arquivo => $conteudo) {
            Storage::disk('public')->put(self::PASTA.'/'.$arquivo, $conteudo);
        }

        return array_map(fn ($arquivo) => self::PASTA.'/'.$arquivo, array_keys($nomes));
    }

    private function criarRequerimentos(array $alunos, array $arquivos, User $cradt, User $equipe, User $diretor): void
    {
        [$rg, $comprovante, $declaracaoLonga, $atestado, $respostaAssinada, $historico] = $arquivos;

        $obsLonga = "Estou solicitando a análise por três motivos. Primeiro, perdi o prazo do ajuste porque estava em viagem acadêmica representando o campus.\n\n"
            ."Segundo, já conversei com a coordenação do curso, que orientou abrir este requerimento. Terceiro, preciso regularizar a matrícula antes do início das aulas para não perder o direito às disciplinas do semestre. Agradeço desde já a atenção e fico à disposição para enviar qualquer documento adicional.";
        $respostaLonga = "Requerimento analisado e deferido pela coordenação.\n\nA matrícula foi regularizada no sistema acadêmico. Confira o comprovante anexado e, em caso de divergência, procure a CRADT em até cinco dias úteis, com o número deste requerimento.";
        $extrasCompletos = [
            'ano' => '2026', 'semestre' => '2', 'via' => '2ª via', 'opcao_reintegracao' => 'Entrega do Relatório de Estágio',
            'componente_curricular' => 'Programação Orientada a Objetos', 'nome_professor' => 'Prof. Carlos Eduardo Ramalho Bezerra',
            'unidade' => '3ª unidade', 'ano_semestre' => '2026.1',
        ];
        $tipoLongo = 'Reintegração ( ) Estágio ( ) Entrega do Relatório de Estágio ( ) TCC';
        $tipoMuitoLongo = 'Autorização para cursar disciplinas em outras Instituições de Ensino Superior';

        // Cada caso: aluno (0 a 3), tipo, status, idade em dias e horas, texto e dados opcionais.
        $casos = [
            // Em andamento: novo (não visualizado), com e sem extras e anexos; antigo; muito antigo.
            ['a' => 1, 'tipo' => 'Histórico Escolar', 'status' => 'em_andamento', 'dias' => 0, 'horas' => 3, 'obs' => 'Preciso do histórico para o processo seletivo.', 'visto' => false],
            ['a' => 2, 'tipo' => 'Declaração para Estágio', 'status' => 'em_andamento', 'dias' => 1, 'horas' => 5, 'obs' => 'Estágio começa na próxima segunda.', 'extras' => ['ano' => '2026', 'semestre' => '2', 'via' => '1ª via'], 'anexos' => [$comprovante], 'visto' => false],
            ['a' => 3, 'tipo' => 'Justificativa de falta(s) ou prova 2º chamada', 'status' => 'em_andamento', 'dias' => 3, 'obs' => $obsLonga, 'extras' => ['componente_curricular' => 'Banco de Dados', 'nome_professor' => 'Prof. Helena Duarte', 'unidade' => '2ª unidade', 'ano_semestre' => '2026.2'], 'anexos' => [$atestado, $rg, $comprovante]],
            ['a' => 0, 'tipo' => $tipoMuitoLongo, 'status' => 'em_andamento', 'dias' => 9, 'obs' => $obsLonga, 'extras' => $extrasCompletos, 'anexos' => [$declaracaoLonga, $historico]],
            ['a' => 1, 'tipo' => $tipoLongo, 'status' => 'em_andamento', 'dias' => 20, 'obs' => null, 'extras' => ['opcao_reintegracao' => 'TCC']],
            // Pendente: com resposta e motivo, só motivo, só resposta.
            ['a' => 2, 'tipo' => 'Ajuste de Matrícula Semestral', 'status' => 'pendente', 'dias' => 4, 'obs' => 'Quero incluir duas disciplinas.', 'resposta' => 'Falta o comprovante de matrícula do semestre anterior.', 'motivo' => 'Documento ilegível', 'por' => $cradt, 'resolvido' => 1],
            ['a' => 3, 'tipo' => 'Cancelamento de Disciplina', 'status' => 'pendente', 'dias' => 12, 'obs' => 'Cancelar Física II.', 'motivo' => 'Aguardando assinatura do coordenador do curso, que está em licença até o fim do mês.', 'por' => $equipe, 'resolvido' => 2],
            ['a' => 0, 'tipo' => 'Declaração de Matrícula ou Matrícula Vínculo', 'status' => 'pendente', 'dias' => 1, 'obs' => 'Declaração para o banco.', 'resposta' => 'Envie uma cópia do RG para conferência.', 'por' => $cradt, 'resolvido' => 0],
            // Encaminhado: com e sem mensagem interna.
            ['a' => 1, 'tipo' => 'Isenção de disciplinas cursadas', 'status' => 'encaminhado', 'dias' => 2, 'obs' => 'Cursei as disciplinas em outra instituição.', 'anexos' => [$historico, $comprovante], 'fwd' => 'Pedido de análise da equivalência das disciplinas de Cálculo I e Algoritmos, conforme histórico anexo.'],
            ['a' => 3, 'tipo' => 'Reabertura de Matrícula', 'status' => 'encaminhado', 'dias' => 7, 'obs' => 'Matrícula trancada desde 2025.', 'fwd' => null],
            // Devolvido: com e sem mensagem da devolução.
            ['a' => 2, 'tipo' => 'Dispensa da prática de Educação Física', 'status' => 'devolvido', 'dias' => 6, 'obs' => 'Tenho laudo médico.', 'anexos' => [$atestado], 'fwd' => 'Laudo sem CID e sem data. Solicitar novo documento ao aluno antes de seguir.'],
            ['a' => 0, 'tipo' => 'Matriz curricular', 'status' => 'devolvido', 'dias' => 3, 'obs' => null, 'fwd' => null],
            // Finalizado: com anexos de finalização, resposta longa, sem resposta.
            ['a' => 0, 'tipo' => 'Ajuste de Matrícula Semestral', 'status' => 'finalizado', 'dias' => 15, 'obs' => $obsLonga, 'extras' => ['ano' => '2026', 'semestre' => '2'], 'anexos' => [$comprovante], 'resposta' => $respostaLonga, 'por' => $cradt, 'resolvido' => 30, 'finais' => [$respostaAssinada, $historico]],
            ['a' => 1, 'tipo' => 'Histórico Escolar', 'status' => 'finalizado', 'dias' => 40, 'obs' => 'Histórico completo.', 'resposta' => 'Histórico emitido.', 'por' => $equipe, 'resolvido' => 48, 'finais' => [$historico]],
            ['a' => 3, 'tipo' => 'Declaração de Matrícula ou Matrícula Vínculo', 'status' => 'finalizado', 'dias' => 30, 'obs' => 'Declaração para o plano de saúde.', 'por' => $cradt, 'resolvido' => 5],
            ['a' => 2, 'tipo' => 'Certidão - Autenticidade', 'status' => 'finalizado', 'dias' => 2, 'obs' => 'Certidão autenticada.', 'extras' => ['via' => '1ª via'], 'resposta' => 'Certidão disponível para retirada na CRADT.', 'por' => $equipe, 'resolvido' => 3, 'finais' => [$respostaAssinada]],
            // Indeferido: resposta e motivo, só motivo, só resposta.
            ['a' => 1, 'tipo' => 'Trancamento de Matrícula', 'status' => 'indeferido', 'dias' => 10, 'obs' => 'Preciso trancar por motivos de saúde.', 'anexos' => [$atestado], 'resposta' => 'Pedido fora do prazo previsto no calendário acadêmico.', 'motivo' => 'Prazo de trancamento encerrado em 15/11', 'por' => $cradt, 'resolvido' => 20],
            ['a' => 3, 'tipo' => 'Cancelamento de Matrícula', 'status' => 'indeferido', 'dias' => 25, 'obs' => 'Quero cancelar.', 'motivo' => 'Aluno com pendência na biblioteca e com débito de material do laboratório. Regularizar antes de nova solicitação.', 'por' => $equipe, 'resolvido' => 72],
            ['a' => 0, 'tipo' => 'Cópia Xerox de Documento', 'status' => 'indeferido', 'dias' => 5, 'obs' => 'Cópia do histórico.', 'resposta' => 'Documento não consta no arquivo da instituição.', 'por' => $cradt, 'resolvido' => 6],

            // Mais encaminhados e devolvidos (alunos de demonstração): idades variadas, com e sem mensagem interna, extras e anexos.
            ['a' => 0, 'tipo' => 'Declaração para Estágio', 'status' => 'encaminhado', 'dias' => 1, 'horas' => 6, 'obs' => 'Preciso da declaração para assinar o termo de compromisso.', 'extras' => ['ano' => '2026', 'semestre' => '2', 'via' => '1ª via'], 'fwd' => 'Solicito parecer sobre a carga horária mínima exigida pelo curso antes de emitir a declaração.'],
            ['a' => 2, 'tipo' => 'Ajuste de Matrícula Semestral', 'status' => 'encaminhado', 'dias' => 12, 'obs' => $obsLonga, 'extras' => ['ano' => '2026', 'semestre' => '2'], 'anexos' => [$comprovante, $historico], 'fwd' => "Aluno solicita inclusão de duas disciplinas com choque de horário.\n\nPeço decisão da direção, pois depende de autorização excepcional."],
            ['a' => 1, 'tipo' => 'Cancelamento de Disciplina', 'status' => 'encaminhado', 'dias' => 0, 'horas' => 6, 'obs' => 'Cancelar Química Geral.', 'fwd' => null, 'visto' => false],
            ['a' => 3, 'tipo' => $tipoMuitoLongo, 'status' => 'encaminhado', 'dias' => 18, 'obs' => 'Quero cursar uma disciplina em outra instituição.', 'anexos' => [$declaracaoLonga], 'fwd' => 'Encaminhado há mais de duas semanas; aguardando posicionamento da direção.'],
            ['a' => 1, 'tipo' => 'Certidão - Autenticidade', 'status' => 'devolvido', 'dias' => 8, 'obs' => 'Preciso autenticar a certidão.', 'fwd' => "A direção devolveu sem assinar: a certidão apresentada está com a data de emissão ilegível.\n\nPedir ao aluno uma nova via."],
            ['a' => 3, 'tipo' => 'Trancamento de Matrícula', 'status' => 'devolvido', 'dias' => 14, 'obs' => 'Preciso trancar por motivo de saúde.', 'anexos' => [$atestado, $rg], 'fwd' => 'Devolvido para ajuste: falta informar o período do trancamento.'],
            ['a' => 2, 'tipo' => 'Histórico Escolar', 'status' => 'devolvido', 'dias' => 1, 'horas' => 4, 'obs' => 'Histórico para bolsa de estudos.', 'fwd' => null],
            ['a' => 0, 'tipo' => $tipoLongo, 'status' => 'devolvido', 'dias' => 22, 'obs' => null, 'extras' => ['opcao_reintegracao' => 'Estágio'], 'fwd' => 'Sem resposta da direção no prazo; devolvido à CRADT para nova análise.'],

            // Aluno de teste (aluno@aluno.com): todos os status, para revisar a tela do aluno. Encaminhado e devolvido aparecem para ele como "Em andamento".
            ['a' => 4, 'tipo' => 'Histórico Escolar', 'status' => 'em_andamento', 'dias' => 0, 'horas' => 2, 'obs' => 'Preciso do histórico para o processo seletivo de estágio.', 'visto' => false],
            ['a' => 4, 'tipo' => 'Declaração para Estágio', 'status' => 'em_andamento', 'dias' => 3, 'obs' => 'Estágio começa no mês que vem.', 'extras' => ['ano' => '2026', 'semestre' => '2', 'via' => '1ª via'], 'anexos' => [$comprovante]],
            ['a' => 4, 'tipo' => 'Ajuste de Matrícula Semestral', 'status' => 'pendente', 'dias' => 4, 'obs' => 'Quero incluir duas disciplinas.', 'resposta' => 'Falta o comprovante de matrícula do semestre anterior. Edite o requerimento e anexe o documento.', 'motivo' => 'Documento ilegível', 'por' => $cradt, 'resolvido' => 1],
            ['a' => 4, 'tipo' => 'Cancelamento de Disciplina', 'status' => 'pendente', 'dias' => 9, 'obs' => 'Cancelar Física II.', 'resposta' => 'Informe o motivo do cancelamento e anexe a ciência do coordenador do curso.', 'por' => $equipe, 'resolvido' => 5],
            ['a' => 4, 'tipo' => 'Isenção de disciplinas cursadas', 'status' => 'encaminhado', 'dias' => 2, 'obs' => 'Cursei as disciplinas em outra instituição.', 'anexos' => [$historico, $comprovante], 'fwd' => 'Análise de equivalência entre Cálculo I e Algoritmos, conforme histórico anexo. (Mensagem interna: o aluno não deve vê-la.)'],
            ['a' => 4, 'tipo' => 'Reabertura de Matrícula', 'status' => 'encaminhado', 'dias' => 7, 'obs' => 'Matrícula trancada desde 2025.', 'fwd' => null],
            ['a' => 4, 'tipo' => 'Dispensa da prática de Educação Física', 'status' => 'devolvido', 'dias' => 6, 'obs' => 'Tenho laudo médico.', 'anexos' => [$atestado], 'fwd' => 'Laudo sem CID e sem data. (Mensagem interna: o aluno não deve vê-la.)'],
            ['a' => 4, 'tipo' => 'Matriz curricular', 'status' => 'devolvido', 'dias' => 3, 'obs' => null, 'fwd' => null],
            ['a' => 4, 'tipo' => 'Ajuste de Matrícula Semestral', 'status' => 'finalizado', 'dias' => 15, 'obs' => $obsLonga, 'extras' => ['ano' => '2026', 'semestre' => '2'], 'anexos' => [$comprovante], 'resposta' => $respostaLonga, 'por' => $cradt, 'resolvido' => 30, 'finais' => [$respostaAssinada, $historico]],
            ['a' => 4, 'tipo' => 'Declaração de Matrícula ou Matrícula Vínculo', 'status' => 'finalizado', 'dias' => 30, 'obs' => 'Declaração para o plano de saúde.', 'por' => $equipe, 'resolvido' => 5],
            ['a' => 4, 'tipo' => 'Trancamento de Matrícula', 'status' => 'indeferido', 'dias' => 10, 'obs' => 'Preciso trancar por motivos pessoais.', 'resposta' => 'Pedido fora do prazo previsto no calendário acadêmico.', 'motivo' => 'Prazo de trancamento encerrado em 15/11', 'por' => $cradt, 'resolvido' => 20],
            ['a' => 4, 'tipo' => 'Cópia Xerox de Documento', 'status' => 'indeferido', 'dias' => 45, 'obs' => 'Cópia do histórico.', 'motivo' => 'Documento não consta no arquivo da instituição.', 'por' => $equipe, 'resolvido' => 6],
        ];

        $celular = ['(81) 98877-6655', '(81) 99123-4567', '(81) 97766-5544', '(81) 98111-2233'];
        foreach ($casos as $caso) {
            if (! isset($alunos[$caso['a']])) {
                continue; // aluno de teste inexistente neste banco
            }
            [$nome, $cpf, $matricula, $curso, $email, $rg] = $alunos[$caso['a']] + [4 => 'aluno'.($caso['a'] + 1).self::DOMINIO, 5 => '70000'.($caso['a'] + 1)];
            $criado = Carbon::now()->subDays($caso['dias'])->subHours($caso['horas'] ?? 2);
            $status = $caso['status'];
            $resolvido = isset($caso['resolvido']) && in_array($status, ['finalizado', 'indeferido', 'pendente']) ? $criado->copy()->addHours($caso['resolvido']) : null;

            $id = DB::table('requerimentos')->insertGetId([
                'key' => self::MARCA_KEY.substr((string) Str::uuid(), 9), // continua um uuid válido (rota de verificação)
                'nomeCompleto' => $nome, 'cpf' => $cpf, 'celular' => $celular[$caso['a']] ?? '(81) 98888-7777',
                'email' => $email, 'rg' => $rg, 'orgaoExpedidor' => 'SDS',
                'campus' => 'Igarassu', 'matricula' => $matricula, 'situacao' => 'Matriculado', 'curso' => $curso,
                'periodo' => 2 + $caso['a'], 'turno' => $caso['a'] % 2 ? 'Tarde' : 'Manhã',
                'tipoRequisicao' => $caso['tipo'],
                // O app grava anexarArquivos e dadosExtra com json_encode num campo com cast "array": ficam codificados duas vezes
                // (texto JSON dentro de JSON) e o PDF e as telas antigas fazem json_decode sobre essa string. Mesmo formato aqui.
                'anexarArquivos' => empty($caso['anexos']) ? null : json_encode(json_encode($caso['anexos'])),
                'observacoes' => $caso['obs'],
                'dadosExtra' => json_encode(json_encode($caso['extras'] ?? [])),
                'status' => $status,
                'motivo' => $caso['motivo'] ?? null,
                'resposta' => $caso['resposta'] ?? null,
                'anexos_finalizacao' => empty($caso['finais']) ? null : json_encode($caso['finais']), // sem cast: codificado uma vez
                'finalizado_por' => isset($caso['por']) ? $caso['por']->name : null,
                'resolved_at' => $resolvido,
                'tempoResolucao' => $resolvido ? $criado->diffInHours($resolvido) : null,
                'visualizado' => ($caso['visto'] ?? true) ? 1 : 0,
                'created_at' => $criado, 'updated_at' => $resolvido ?? $criado,
            ]);

            if (array_key_exists('fwd', $caso)) {
                DB::table('request_forwardings')->insert([
                    'requerimento_id' => $id, 'sender_id' => $cradt->id, 'receiver_id' => $diretor->id,
                    'status' => $status, 'internal_message' => $caso['fwd'], 'is_returned' => $status === 'devolvido',
                    'created_at' => $criado->copy()->addHours(4), 'updated_at' => $criado->copy()->addHours(30),
                ]);
            }
        }
    }

    private function criarEventos(User $equipe, User $aluno1, User $aluno2): void
    {
        $hoje = Carbon::today();
        $eventos = [
            // [tipo, título, início (dias a partir de hoje), fim, exceção para]
            [1, 'Matrícula de veteranos do segundo semestre letivo', -10, 0, null],
            [2, 'Entrega de documentos para o estágio supervisionado obrigatório', -4, 2, null],
            [3, 'Ajuste de Matrícula', 0, 14, null],
            [4, 'Trancamento de Matrícula', 5, 30, null],
            [5, 'Exceção de matrícula', -1, 6, $aluno1],
            [6, 'Exceção de justificativa de falta', 0, 9, $aluno2],
        ];
        foreach ($eventos as [$tipo, $titulo, $inicio, $fim, $excecao]) {
            DB::table('events')->insert([
                'requisition_type_id' => $tipo, 'title' => $titulo,
                'start_date' => $hoje->copy()->addDays($inicio), 'end_date' => $hoje->copy()->addDays($fim),
                'is_active' => 1, 'created_by' => $equipe->id,
                'is_exception' => $excecao ? 1 : 0, 'exception_user_id' => $excecao?->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function criarSolicitacoesDePerfil(array $usuarios): void
    {
        $documento = self::PASTA.'/comprovante-de-matricula.pdf';
        Storage::put($documento, Storage::disk('public')->get($documento)); // o painel gera o link pelo disco padrão

        $grupos = [
            [$usuarios[0], 'pending', ['name' => ['Maria Aparecida dos Santos Figueiredo', 'Maria Aparecida dos Santos Figueiredo de Albuquerque e Silva'], 'cpf' => ['111.444.777-34', '111.444.777-35']]],
            [$usuarios[1], 'needs_review', ['matricula' => ['2026DEMO0002', '2026DEMO0012']]],
            [$usuarios[2], 'pending', ['rg' => ['700003', '7000031']]],
        ];
        foreach ($grupos as [$usuario, $status, $campos]) {
            $grupo = (string) Str::uuid();
            foreach ($campos as $campo => [$atual, $novo]) {
                DB::table('profile_change_requests')->insert([
                    'user_id' => $usuario->id, 'field' => $campo, 'current_value' => $atual, 'new_value' => $novo,
                    'document_path' => $documento, 'status' => $status, 'request_group_id' => $grupo,
                    'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2),
                ]);
            }
        }
    }
}
