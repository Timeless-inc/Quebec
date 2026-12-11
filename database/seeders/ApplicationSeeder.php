<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Faker\Factory as Faker;
use Illuminate\Support\Str;

class ApplicationSeeder extends Seeder
{
    public function run()
    {
        $faker = Faker::create('pt_BR');

        $users = User::whereIn('role', ['Cradt', 'Diretor Geral'])->get();

        if ($users->isEmpty()) {
            $this->command->error('Nenhum usuário com cargo CRADT ou Diretor Geral encontrado!');
            return;
        }
        
        $tipoRequisicaoOptions = [
            'Admissão por Transferência e Análise Curricular',
            'Ajuste de Matrícula Semestral',
            'Autorização para cursar disciplinas em outras Instituições de Ensino Superior',
            'Cancelamento de Matrícula',
            'Cancelamento de Disciplina',
            'Certificado de Conclusão',
            'Certidão - Autenticidade',
            'Complementação de Matrícula',
            'Cópia Xerox de Documento',
            'Declaração de Colação de Grau e Tramitação de Diploma',
            'Declaração de Matrícula ou Matrícula Vínculo',
            'Declaração de Monitoria',
            'Declaração para Estágio',
            'Diploma 1ªvia/2ªvia',
            'Dispensa da prática de Educação Física',
            'Declaração Tramitação de Diploma',
            'Ementa de disciplina',
            'Guia de Transferência',
            'Histórico Escolar',
            'Isenção de disciplinas cursadas',
            'Justificativa de falta(s) ou prova 2º chamada',
            'Matriz curricular',
            'Reabertura de Matrícula',
            'Reintegração ( ) Estágio ( ) Entrega do Relatório de Estágio ( ) TCC',
            'Reintegração para Cursar',
            'Solicitação de Conselho de Classe',
            'Trancamento de Matrícula',
            'Transferência de Turno',
            'Outros'
        ];

        // Opções de situação
        $situacaoOptions = [
            'Matriculado',
            'Graduado',
            'Desvinculado',
        ];

        $campusOptions = [
            'Recife',
            'Abreu e Lima',
            'Afogados da Ingazeira',
            'Barreiros',
            'Belo Jardim',
            'Cabo de Santo Agostinho',
            'Caruaru',
            'Garanhuns',
            'Igarassu',
            'Ipojuca',
            'Jaboatão dos Guararapes',
            'Olinda',
            'Palmares',
            'Paulista',
            'Pesqueira',
            'Vitória de Santo Antão'
        ];

        // Simulação com 20 mil; SEED_TOTAL muda a quantidade.
        $total = (int) env('SEED_TOTAL', 20000);
        $lote = [];

        // 12% nos últimos 30 dias (para os filtros curtos) e o resto espalhado por dois anos e meio.
        for ($i = 0; $i < $total; $i++) {
            $recente = $i < $total * 0.12;
            $criado = now()->subDays($recente ? $faker->numberBetween(0, 29) : $faker->numberBetween(30, 900))
                ->subMinutes($faker->numberBetween(0, 600));

            // Os recentes ainda estão na fila; os antigos, quase todos resolvidos.
            $status = $faker->randomElement($recente
                ? ['em_andamento', 'em_andamento', 'em_andamento', 'pendente', 'pendente', 'finalizado', 'indeferido']
                : ['finalizado', 'finalizado', 'finalizado', 'finalizado', 'finalizado', 'indeferido', 'indeferido', 'pendente', 'em_andamento']);

            // De 5 horas a 12 dias, para preencher todas as faixas de tempo de resolução; nunca no futuro.
            $resolvido = in_array($status, ['finalizado', 'indeferido'])
                ? $criado->copy()->addHours($faker->randomElement([5, 30, 60, 100, 288]))->min(now())
                : null;

            // Cria um objeto dadosExtra com valores aleatórios
            $dadosExtra = [
                'ano' => $criado->year,
                'semestre' => $criado->month <= 6 ? 1 : 2,
                'via' => $faker->randomElement(['1ª via', '2ª via']),
                'opcao_reintegracao' => $faker->randomElement(['Reintegração', 'Estágio', 'Entrega do Relatório de Estágio', 'TCC']),
                'componente_curricular' => $faker->sentence(3),
                'nome_professor' => $faker->name,
                'unidade' => $faker->randomElement(['1ª unidade', '2ª unidade', '3ª unidade', '4ª unidade', 'Exame Final']),
                'ano_semestre' => $criado->year . '.' . ($criado->month <= 6 ? 1 : 2)
            ];
        
            $lote[] = [
                'key' => (string) Str::uuid(),
                'nomeCompleto' => $faker->name,
                'cpf' => $faker->cpf(false),
                'celular' => $faker->phoneNumber,
                'email' => $faker->firstName($faker->name) . '@discente.ifpe.edu.br',
                'rg' => $faker->rg,
                'orgaoExpedidor' => $faker->randomElement(['SSP', 'SDS', 'PM']),
                'campus' => $faker->randomElement($campusOptions),
                'matricula' => $faker->randomNumber(8, true),
                'situacao' => $faker->randomElement($situacaoOptions),
                'curso' => $faker->randomElement(['Informática para Internet', 'Logística', 'Gestão da Qualidade', 'Administração', 'Tecnologia em Sistemas para Internet']),
                'periodo' => $faker->numberBetween(1, 6),
                'turno' => $faker->randomElement(['Manhã', 'Tarde']),
                'tipoRequisicao' => $faker->randomElement($tipoRequisicaoOptions),
                'observacoes' => $faker->sentence,
                'resposta' => $resolvido ? $faker->sentence : null,
                'status' => $status,
                'motivo' => $faker->optional(0.3)->sentence(),
                // codificado duas vezes, como o app grava (cast "array" sobre json_encode)
                'dadosExtra' => json_encode(json_encode($dadosExtra)),
                'finalizado_por' => $resolvido ? $users->random()->name : null,
                'resolved_at' => $resolvido,
                'tempoResolucao' => $resolvido ? (int) $criado->diffInHours($resolvido) : null,
                'created_at' => $criado,
                'updated_at' => $resolvido ?? $criado
            ];

            // Inserção em lotes: uma a uma levaria vários minutos.
            if (count($lote) === 1000 || $i === $total - 1) {
                DB::table('requerimentos')->insert($lote);
                $lote = [];
            }
        }
    }
}

// Não esquece de rodar: php artisan db:seed --class=ApplicationSeeder

?>
