<?php

namespace App\Http\Controllers;

use App\Models\ApplicationRequest;
use App\Models\RequestForwarding;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf; 

class CradtReportController extends Controller
{
    // Agrupamentos da pizza "Distribuição".
    public const GRUPOS = [
        'tipo' => 'Tipo', 'curso' => 'Curso', 'turno' => 'Turno', 'situacao' => 'Situação do aluno',
        'responsavel' => 'Responsável', 'tempo' => 'Tempo de resolução',
    ];

    private const FAIXAS_TEMPO = ['Menos de 1 dia', '1 dia', '2 dias', '3-7 dias', 'Mais de 7 dias'];

    // Valor de cada agrupamento, em SQL fixo (nada daqui vem do usuário). NULL = a linha não entra nele.
    private const SQL_GRUPOS = [
        'status' => 'status',
        'tipo' => "COALESCE(NULLIF(tipoRequisicao, ''), 'Não informado')",
        'curso' => "COALESCE(NULLIF(curso, ''), 'Não informado')",
        'turno' => "COALESCE(NULLIF(turno, ''), 'Não informado')",
        'situacao' => "COALESCE(NULLIF(situacao, ''), 'Não informado')",
        'responsavel' => "CASE WHEN finalizado_por IN ('', 'null', 'N/A', 'Não Atribuído') THEN NULL ELSE finalizado_por END",
        'tempo' => "CASE WHEN resolved_at IS NULL THEN NULL
            WHEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) < 24 THEN 'Menos de 1 dia'
            WHEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) < 48 THEN '1 dia'
            WHEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) < 72 THEN '2 dias'
            WHEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) < 168 THEN '3-7 dias'
            ELSE 'Mais de 7 dias' END",
    ];

    public const PERIODOS = [
        '7' => 'Últimos 7 dias', '30' => 'Últimos 30 dias', 'mes' => 'Este mês', 'mes-anterior' => 'Mês anterior',
        '6meses' => 'Últimos 6 meses', 'ano' => 'Este ano', 'personalizado' => 'Personalizado',
    ];

    // Parâmetro da URL => coluna. Só estas colunas podem ser filtradas.
    private const CAMPOS_FILTRO = [
        'status' => 'status', 'tipo' => 'tipoRequisicao', 'curso' => 'curso', 'turno' => 'turno',
        'campus' => 'campus', 'situacao' => 'situacao', 'responsavel' => 'finalizado_por',
    ];

    public function index()
    {
        $request = request();
        $base = $this->filtrados($request);

        // Uma consulta por agrupamento, já contada por valor e dia: não carrega os requerimentos um a um.
        $grupos = collect(self::SQL_GRUPOS)->map(fn ($sql) => (clone $base)->toBase()
            ->selectRaw("$sql as valor, DATE(created_at) as dia, count(*) as total")
            ->groupBy('valor', 'dia')->get()
            ->whereNotNull('valor'));

        $opcoes = collect(self::CAMPOS_FILTRO)->except('status')->map(fn ($coluna) => ApplicationRequest::query()
            ->whereNotNull($coluna)->whereNotIn($coluna, ['', 'null', 'N/A', 'Não Atribuído'])
            ->distinct()->orderBy($coluna)->pluck($coluna));

        return view('cradt-report.index', [
            'porStatus' => $this->contar($grupos['status']),
            'distribuicoes' => collect(self::GRUPOS)->map(fn ($nome, $grupo) => $this->contar($grupos[$grupo], $grupo)),
            'evolucao' => $this->evolucao($request, $grupos),
            'opcoes' => $opcoes,
        ]);
    }

    private function contar($linhas, string $grupo = '')
    {
        $contagem = $linhas->groupBy('valor')->map(fn ($g) => (int) $g->sum('total'));

        // Faixas de tempo ficam na ordem natural; o resto, do maior para o menor.
        if ($grupo === 'tempo') {
            return collect(self::FAIXAS_TEMPO)->mapWithKeys(fn ($faixa) => [$faixa => $contagem[$faixa] ?? 0])->filter();
        }

        return ($grupo === 'turno' ? $contagem->mapWithKeys(fn ($total, $turno) => [ucfirst($turno) => $total]) : $contagem)->sortDesc();
    }

    private function filtrados(Request $request)
    {
        $request->validate([
            'de' => ['nullable', 'date'],
            'ate' => array_merge(['nullable', 'date'], $request->filled('de') ? ['after_or_equal:de'] : []),
        ], ['ate.after_or_equal' => 'A data "Até" deve ser igual ou posterior à data "De".']);

        [$de, $ate] = $this->intervalo($request);
        $query = ApplicationRequest::query()
            ->when($de, fn ($q) => $q->where('created_at', '>=', $de))
            ->when($ate, fn ($q) => $q->where('created_at', '<=', $ate));

        foreach (self::CAMPOS_FILTRO as $campo => $coluna) {
            $valor = $request->input($campo);
            if (! is_string($valor) || $valor === '') {
                continue;
            }
            $query->whereIn($coluna, $campo === 'status' && $valor === 'em_aberto' ? ['em_andamento', 'pendente'] : [$valor]);
        }

        return $query;
    }

    private function intervalo(Request $request): array
    {
        $hoje = Carbon::now();

        return match ($request->input('periodo')) {
            '7' => [$hoje->copy()->subDays(6)->startOfDay(), $hoje->copy()->endOfDay()],
            '30' => [$hoje->copy()->subDays(29)->startOfDay(), $hoje->copy()->endOfDay()],
            'mes' => [$hoje->copy()->startOfMonth(), $hoje->copy()->endOfMonth()],
            'mes-anterior' => [$hoje->copy()->subMonthNoOverflow()->startOfMonth(), $hoje->copy()->subMonthNoOverflow()->endOfMonth()],
            '6meses' => [$hoje->copy()->startOfMonth()->subMonths(5), $hoje->copy()->endOfDay()],
            'ano' => [$hoje->copy()->startOfYear(), $hoje->copy()->endOfYear()],
            'personalizado' => [
                $request->filled('de') ? Carbon::parse($request->input('de'))->startOfDay() : null,
                $request->filled('ate') ? Carbon::parse($request->input('ate'))->endOfDay() : null,
            ],
            default => [null, null],
        };
    }

    // Recebidos por dia (recortes de até 2 meses) ou por mês, no total e separados por grupo.
    private function evolucao(Request $request, $grupos): array
    {
        [$de, $ate] = $this->intervalo($request);
        $ate = $ate && $ate->isPast() ? $ate : Carbon::now()->endOfDay();
        $de ??= $ate->copy()->startOfMonth()->subMonths(5);

        $porDia = $de->diffInDays($ate) <= 62;
        [$chave, $rotulo] = $porDia ? ['Y-m-d', 'd/m'] : ['Y-m', 'M/y'];

        $pontos = collect();
        for ($dia = $porDia ? $de->copy()->startOfDay() : $de->copy()->startOfMonth(); $dia <= $ate; $porDia ? $dia->addDay() : $dia->addMonth()) {
            $pontos[$dia->format($chave)] = ucfirst($dia->locale('pt_BR')->translatedFormat($rotulo));
        }

        [$primeiro, $ultimo] = [$de->toDateString(), $ate->toDateString()];
        $naJanela = fn ($linhas) => $linhas->filter(fn ($l) => $l->dia >= $primeiro && $l->dia <= $ultimo);
        $dados = function ($linhas) use ($pontos, $porDia) {
            $porPonto = $linhas->groupBy(fn ($l) => substr($l->dia, 0, $porDia ? 10 : 7))->map(fn ($g) => (int) $g->sum('total'));

            return $pontos->keys()->map(fn ($ponto) => $porPonto[$ponto] ?? 0)->all();
        };

        $recebidos = $naJanela($grupos['status']);
        $series = ['total' => $recebidos->isEmpty() ? [] : [['nome' => 'Recebidos', 'dados' => $dados($recebidos)]]];
        $unidades = ['status' => 'status', 'tipo' => 'tipos', 'curso' => 'cursos', 'turno' => 'turnos', 'responsavel' => 'responsáveis', 'tempo' => 'faixas'];

        foreach ($unidades as $grupo => $unidade) {
            $porValor = $naJanela($grupos[$grupo])->groupBy('valor')->sortByDesc(fn ($g) => $g->sum('total'));

            // Até 6 valores, uma linha para cada; acima disso, os 5 maiores e a soma do resto.
            $maiores = $porValor->count() > 6 ? $porValor->take(5) : $porValor;
            $series[$grupo] = $maiores->map(fn ($g, $nome) => ['nome' => $grupo === 'turno' ? ucfirst($nome) : (string) $nome, 'dados' => $dados($g)])->values()->all();

            $resto = $porValor->slice($maiores->count());
            if ($resto->isNotEmpty()) {
                $series[$grupo][] = ['nome' => 'Soma de outros ' . $resto->count() . ' ' . $unidade, 'dados' => $dados($resto->collapse()), 'resto' => true];
            }
        }

        return ['rotulos' => $pontos->values()->all(), 'series' => $series];
    }

    public function exportCsv(Request $request)
    {
        $query = $this->filtrados($request);

        return response()->streamDownload(function () use ($query) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF"); // BOM: o Excel reconhece os acentos
            fputcsv($saida, ['Número', 'Criado em', 'Status', 'Tipo de requerimento', 'Aluno', 'Matrícula', 'Curso', 'Turno', 'Campus', 'Situação', 'Responsável', 'Resolvido em'], ';');

            // Em blocos, do mais novo para o mais antigo (pela ordem de criação).
            foreach ($query->lazyByIdDesc(2000) as $r) {
                // Texto digitado por aluno não pode virar fórmula ao abrir a planilha.
                fputcsv($saida, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'$v" : $v, [
                    $r->id, $r->created_at?->format('d/m/Y H:i'), ucfirst(str_replace('_', ' ', $r->status)), $r->tipoRequisicao,
                    $r->nomeCompleto, $r->matricula, $r->curso, $r->turno, $r->campus, $r->situacao, $r->finalizado_por,
                    $r->resolved_at ? Carbon::parse($r->resolved_at)->format('d/m/Y H:i') : '',
                ]), ';');
            }
            fclose($saida);
        }, 'requerimentos-' . now()->format('dmY-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function generateUserPdf(Request $request)
    {
        $user = Auth::user();
        
        $period = $request->input('period', 'mes-atual');
        
        switch ($period) {
            case 'mes-atual':
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $periodoTexto = 'Mês Atual: ' . $startDate->format('m/Y');
                break;
                
            case 'mes-anterior':
                $startDate = Carbon::now()->subMonth()->startOfMonth();
                $endDate = Carbon::now()->subMonth()->endOfMonth();
                $periodoTexto = 'Mês Anterior: ' . $startDate->format('m/Y');
                break;
                
            case 'ano-atual':
                $startDate = Carbon::now()->startOfYear();
                $endDate = Carbon::now()->endOfYear();
                $periodoTexto = 'Ano Atual: ' . $startDate->format('Y');
                break;
                
            case 'personalizado':
                $startDate = Carbon::parse($request->input('startDate'))->startOfDay();
                $endDate = Carbon::parse($request->input('endDate'))->endOfDay();
                $periodoTexto = 'Período: ' . $startDate->format('d/m/Y') . ' a ' . $endDate->format('d/m/Y');
                break;
                
            default:
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $periodoTexto = 'Mês Atual: ' . $startDate->format('m/Y');
        }
        
        $userData = [];
        
        $userData['totalAtendimentos'] = ApplicationRequest::where('finalizado_por', $user->name)
            ->whereBetween('resolved_at', [$startDate, $endDate])
            ->count();
        
        $tempoMedioQuery = ApplicationRequest::where('finalizado_por', $user->name)
            ->whereNotNull('resolved_at')
            ->whereBetween('resolved_at', [$startDate, $endDate])
            ->select(DB::raw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as tempo_medio'))
            ->first();
        
        $userData['tempoMedioHoras'] = round($tempoMedioQuery->tempo_medio ?? 0, 1);
        $userData['tempoMedioDias'] = round(($tempoMedioQuery->tempo_medio ?? 0) / 24, 1);
        
        $userData['ultimosAtendimentos'] = ApplicationRequest::where('finalizado_por', $user->name)
            ->whereBetween('resolved_at', [$startDate, $endDate])
            ->orderBy('resolved_at', 'desc')
            ->limit(5)
            ->get(['id', 'tipoRequisicao', 'created_at', 'resolved_at', 'status']);
        
        $userData['tiposFrequentes'] = ApplicationRequest::where('finalizado_por', $user->name)
            ->whereBetween('resolved_at', [$startDate, $endDate])
            ->select('tipoRequisicao', DB::raw('count(*) as total'))
            ->groupBy('tipoRequisicao')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
        
        $userData['situacoesFrequentes'] = ApplicationRequest::where('finalizado_por', $user->name)
            ->whereBetween('resolved_at', [$startDate, $endDate])
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();
        
        $userData['estatisticasPeriodicas'] = [];
        
        if ($period === 'ano-atual') {
            for ($i = 1; $i <= 12; $i++) {
                $mesInicio = Carbon::createFromDate($startDate->year, $i, 1)->startOfMonth();
                $mesFim = Carbon::createFromDate($startDate->year, $i, 1)->endOfMonth();
                
                $total = ApplicationRequest::where('finalizado_por', $user->name)
                    ->whereBetween('resolved_at', [$mesInicio, $mesFim])
                    ->count();
                
                $userData['estatisticasPeriodicas'][] = [
                    'label' => $mesInicio->format('M/Y'),
                    'total' => $total
                ];
            }
        } else if ($period === 'personalizado' && $startDate->diffInDays($endDate) > 31) {
            $currentDate = Carbon::parse($startDate);
            
            while ($currentDate->lte($endDate)) {
                $mesInicio = Carbon::parse($currentDate)->startOfMonth();
                $mesFim = Carbon::parse($currentDate)->endOfMonth();
                
                if ($mesFim->gt($endDate)) {
                    $mesFim = Carbon::parse($endDate);
                }
                
                $total = ApplicationRequest::where('finalizado_por', $user->name)
                    ->whereBetween('resolved_at', [$mesInicio, $mesFim])
                    ->count();
                
                $userData['estatisticasPeriodicas'][] = [
                    'label' => $mesInicio->format('M/Y'),
                    'total' => $total
                ];
                
                $currentDate->addMonth();
            }
        } else {
            $currentDate = Carbon::parse($startDate);
            
            while ($currentDate->lte($endDate)) {
                $total = ApplicationRequest::where('finalizado_por', $user->name)
                    ->whereDate('resolved_at', $currentDate)
                    ->count();
                
                $userData['estatisticasPeriodicas'][] = [
                    'label' => $currentDate->format('d/m'),
                    'total' => $total
                ];
                
                $currentDate->addDay();
            }
        }
        
        $userData['resolucaoEficiente'] = ApplicationRequest::where('finalizado_por', $user->name)
            ->whereNotNull('resolved_at')
            ->whereBetween('resolved_at', [$startDate, $endDate])
            ->select(
                DB::raw('CASE 
                    WHEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) < 24 THEN "Menos de 1 dia"
                    WHEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) < 48 THEN "1 dia" 
                    WHEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) < 72 THEN "2 dias"
                    WHEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) < 168 THEN "3-7 dias"
                    ELSE "Mais de 7 dias"
                END as faixa_tempo'),
                DB::raw('count(*) as total')
            )
            ->groupBy('faixa_tempo')
            ->orderBy(DB::raw('CASE 
                WHEN faixa_tempo = "Menos de 1 dia" THEN 1
                WHEN faixa_tempo = "1 dia" THEN 2
                WHEN faixa_tempo = "2 dias" THEN 3
                WHEN faixa_tempo = "3-7 dias" THEN 4
                ELSE 5
            END'))
            ->get();

        $userData['requerimentosEncaminhados'] = DB::table('request_forwardings')
            ->join('requerimentos', 'request_forwardings.requerimento_id', '=', 'requerimentos.id')
            ->join('users as receiver', 'request_forwardings.receiver_id', '=', 'receiver.id')
            ->where('request_forwardings.sender_id', $user->id)
            ->whereBetween('request_forwardings.created_at', [$startDate, $endDate])
            ->select(
                'requerimentos.id',
                'requerimentos.tipoRequisicao',
                'receiver.name as encaminhado_para',
                'request_forwardings.status',
                'request_forwardings.created_at as data_encaminhamento',
                'request_forwardings.internal_message'
            )
            ->orderBy('request_forwardings.created_at', 'desc')
            ->limit(10)
            ->get();

        $userData['totalEncaminhados'] = DB::table('request_forwardings')
            ->where('sender_id', $user->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $userData['requerimentosDevolvidos'] = DB::table('request_forwardings')
            ->join('requerimentos', 'request_forwardings.requerimento_id', '=', 'requerimentos.id')
            ->join('users as receiver', 'request_forwardings.receiver_id', '=', 'receiver.id')
            ->where('request_forwardings.receiver_id', $user->id)
            ->where('request_forwardings.status', 'devolvido')
            ->whereBetween('request_forwardings.updated_at', [$startDate, $endDate])
            ->select(
                'requerimentos.id',
                'requerimentos.tipoRequisicao',
                'requerimentos.nomeCompleto as nome_aluno',
                'request_forwardings.internal_message as motivo_devolucao',
                'request_forwardings.updated_at as data_devolucao'
            )
            ->orderBy('request_forwardings.updated_at', 'desc')
            ->limit(10)
            ->get();

        $userData['totalDevolvidos'] = DB::table('request_forwardings')
            ->where('receiver_id', $user->id)
            ->where('status', 'devolvido')
            ->whereBetween('updated_at', [$startDate, $endDate])
            ->count();

        $userData['encaminhamentosPorStatus'] = DB::table('request_forwardings')
            ->where('sender_id', $user->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();
        
        $userData['estatisticasMensais'] = $userData['estatisticasPeriodicas'] ?? [];
        
        $pdf = PDF::loadView('cradt-report.user-pdf', [
            'user' => $user,
            'data' => $userData,
            'periodoTexto' => $periodoTexto,
            'dataGeracao' => now()->format('d/m/Y H:i')
        ]);
        
        $pdf->setPaper('a4', 'portrait');
        
        return $pdf->download('meu-relatorio-' . now()->format('dmY-His') . '.pdf');
    }
}
