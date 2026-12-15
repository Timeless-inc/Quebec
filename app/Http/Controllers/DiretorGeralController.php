<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RequestForwarding;
use App\Models\ApplicationRequest;
use App\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Rules\ValidateUploadFile;
use App\Services\ImageProcessor;

class DiretorGeralController extends Controller
{

    private function getStatusGroupFilter($status): array
    {
        switch ($status) {
            case 'em_aberto':
                return ['em_andamento', 'encaminhado', 'pendente'];
            case 'processados':
                return ['finalizado', 'indeferido'];
            case 'devolvidos':
                return ['devolvido'];
            default:
                return []; // 'todos'
        }
    }

    public function dashboard()
    {
        return $this->painel('diretor-geral', []);
    }

    public function dynamicDashboard(string $cargoSlug)
    {
        abort_if($cargoSlug !== Auth::user()->getRouteSlug(), 403, 'Você não tem acesso a este painel.');

        return $this->painel('painel', ['cargoSlug' => $cargoSlug]);
    }

    private function painel(string $routePrefix, array $parametros)
    {
        $userId = Auth::id();
        $busca = is_string(request('search')) ? trim(request('search')) : '';
        $ordem = request('sort') === 'antigos' ? 'antigos' : 'recentes';
        $direcao = $ordem === 'antigos' ? 'asc' : 'desc';

        // Só o encaminhamento mais recente de cada requerimento.
        $todos = RequestForwarding::where('receiver_id', $userId)
            ->whereIn('id', function ($q) use ($userId) {
                $q->selectRaw('MAX(id)')
                    ->from('request_forwardings')
                    ->where('receiver_id', $userId)
                    ->groupBy('requerimento_id');
            })
            // Mesma busca da fila da CRADT; vale para a lista e para as contagens.
            ->when($busca !== '', fn ($q) => $q->whereHas('requerimento', fn ($r) => $r->where(fn ($w) => $w
                ->where('nomeCompleto', 'like', "%{$busca}%")
                ->orWhere('matricula', 'like', "%{$busca}%")
                ->orWhere('cpf', 'like', "%{$busca}%"))))
            ->with(['requerimento.forwarding.receiver', 'sender'])
            // Ordem pela data do encaminhamento.
            ->orderBy('created_at', $direcao)
            ->orderBy('id', $direcao)
            ->get();

        $grupos = collect(['todos', 'em_aberto', 'processados', 'devolvidos'])->mapWithKeys(fn ($grupo) => [
            $grupo => $grupo === 'todos' ? $todos : $todos->filter(fn ($f) => in_array($f->requerimento->status, $this->getStatusGroupFilter($grupo))),
        ]);
        $currentStatus = $grupos->has(request('status')) ? request('status') : 'todos';

        return view('diretor-geral.dashboard', [
            'forwardings' => $grupos[$currentStatus],
            'statusCounts' => $grupos->map->count(),
            'currentStatus' => $currentStatus,
            'busca' => $busca,
            'ordem' => $ordem,
            'routePrefix' => $routePrefix,
            'parametros' => $parametros,
        ]);
    }

    public function reports()
    {
        return $this->relatorios('diretor-geral', []);
    }

    public function dynamicReports(string $cargoSlug)
    {
        abort_if($cargoSlug !== Auth::user()->getRouteSlug(), 403, 'Você não tem acesso a estes relatórios.');

        return $this->relatorios('painel', ['cargoSlug' => $cargoSlug]);
    }

    private function relatorios(string $routePrefix, array $parametros)
    {
        $user = Auth::user();

        request()->validate([
            'startDate' => ['required_if:period,personalizado', 'nullable', 'date'],
            'endDate' => ['required_if:period,personalizado', 'nullable', 'date', 'after_or_equal:startDate'],
        ], [
            'startDate.required_if' => 'Informe a data inicial.',
            'endDate.required_if' => 'Informe a data final.',
            'endDate.after_or_equal' => 'A data final deve ser igual ou posterior à inicial.',
        ]);

        $periodo = (string) request('period', 'todos');
        [$inicio, $fim] = $this->resolvePeriod($periodo, request());

        // Evolução: 6 meses terminando no fim do período (ou hoje).
        $ate = $fim->copy()->min(Carbon::now());
        $meses = collect(range(5, 0))->map(fn ($i) => $ate->copy()->startOfMonth()->subMonths($i));
        $encaminhamentos = RequestForwarding::where('receiver_id', $user->id)->get(['status', 'created_at', 'updated_at']);
        $porMes = fn ($linhas, string $coluna) => $meses->map(fn ($mes) => $linhas->filter(fn ($l) => $l->$coluna->isSameMonth($mes, true))->count())->all();

        return view('diretor-geral.reports', [
            'data' => $this->getDiretorData($user, $inicio, $fim),
            'evolucao' => [
                'rotulos' => $meses->map(fn ($mes) => ucfirst($mes->locale('pt_BR')->translatedFormat('M/y')))->all(),
                'series' => [
                    ['nome' => 'Recebidos', 'cor' => '#047857', 'dados' => $porMes($encaminhamentos, 'created_at')],
                    ['nome' => 'Processados', 'cor' => '#0284c7', 'dados' => $porMes($encaminhamentos->whereIn('status', ['finalizado', 'indeferido']), 'updated_at')],
                    ['nome' => 'Devolvidos', 'cor' => '#db2777', 'dados' => $porMes($encaminhamentos->where('status', 'devolvido'), 'updated_at')],
                ],
            ],
            'periodo' => $periodo,
            // Os PDFs saem com o mesmo recorte que está na tela.
            'filtrosPdf' => $parametros + ['period' => $periodo, 'startDate' => $inicio->toDateString(), 'endDate' => $fim->toDateString()],
            'routePrefix' => $routePrefix,
            'parametros' => $parametros,
        ]);
    }

    public function generateProcessedReport(Request $request)
    {
        $user   = Auth::user();
        $period = $request->input('period', 'mes-atual');

        [$startDate, $endDate, $periodoTexto] = $this->resolvePeriod($period, $request);

        $data = $this->getDiretorData($user, $startDate, $endDate);

        $pdf = PDF::loadView('diretor-geral.reports.processed-pdf', [
            'user'         => $user,
            'data'         => $data,
            'periodoTexto' => $periodoTexto,
            'dataGeracao'  => now()->format('d/m/Y H:i'),
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->download('relatorio-diretor-geral-processados-' . now()->format('dmY-His') . '.pdf');
    }

    public function generatePeriodReport(Request $request)
    {
        $user       = Auth::user();
        $startDate  = Carbon::parse($request->input('startDate'))->startOfDay();
        $endDate    = Carbon::parse($request->input('endDate'))->endOfDay();
        $periodoTexto = 'Período: ' . $startDate->format('d/m/Y') . ' a ' . $endDate->format('d/m/Y');

        $data = $this->getDiretorData($user, $startDate, $endDate);

        $pdf = PDF::loadView('diretor-geral.reports.period-pdf', [
            'user'         => $user,
            'data'         => $data,
            'periodoTexto' => $periodoTexto,
            'dataGeracao'  => now()->format('d/m/Y H:i'),
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->download('relatorio-diretor-geral-periodo-' . now()->format('dmY-His') . '.pdf');
    }


    public function processRequest(\App\Http\Requests\ValidateUploadsRequest $request)
    {
        $forwardingId = $request->route('forwarding');
        $forwarding   = RequestForwarding::findOrFail($forwardingId);
        $requerimento = $forwarding->requerimento;

        if ($forwarding->receiver_id != Auth::id()) {
            return redirect()->back()->with('error', 'Você não tem permissão para processar este requerimento.');
        }

        if ($forwarding->status !== 'encaminhado') {
            return redirect()->back()->with('error', 'Este encaminhamento já foi respondido.');
        }

        $forwarding->status = $request->action;

        if ($request->has('resposta') && !empty($request->resposta)) {
            $requerimento->resposta = $request->resposta;
        }

        // Validar anexos - permitir PDF até 5MB durante deferimento
        $request->validate([
            'anexos.*' => ['nullable','file', new ValidateUploadFile(['pdf' => config('validation.file_limits.pdf_process', 5120)])],
        ]);

        if ($request->hasFile('anexos')) {
            $processor = app(ImageProcessor::class);
            $anexos = [];
            foreach ($request->file('anexos') as $file) {
                $path     = $processor->processAndStore($file, 'anexos_finalizacao');
                $anexos[] = $path;
            }

            $anexosAntigos = $requerimento->anexos_finalizacao
                ? json_decode($requerimento->anexos_finalizacao, true)
                : [];
            $todosAnexos = array_merge($anexosAntigos, $anexos);
            $requerimento->anexos_finalizacao = json_encode($todosAnexos);
        }

        $forwarding->save();

        $oldStatus = $requerimento->status;

    if (in_array($request->action, ['finalizado', 'indeferido', 'deferido'])) {
            $requerimento->status       = $request->action;
            $requerimento->finalizado_por = Auth::user()->name;
            $requerimento->save();

             $aluno = \App\Models\User::whereIn('cpf', \App\Models\User::formasDoCpf($requerimento->cpf))
            ->orWhere('email', $requerimento->email)
            ->first();

        if ($aluno && $aluno->role === 'Aluno') {
            try {
                $statusText = $request->action === 'finalizado' ? 'Aprovado' : 'Indeferido';
                \App\Models\Notification::create([
                    'user_id' => $aluno->id,
                    'title' => $statusText === 'Aprovado' ? 'Requerimento Deferido ✓' : 'Requerimento Indeferido ✗',
                    'message' => "Seu requerimento #" . $requerimento->id . " foi " . ($statusText === 'Aprovado' ? 'DEFERIDO' : 'INDEFERIDO') . ".",
                    'event_type' => 'status_' . $request->action,
                    'related_id' => $requerimento->id,
                    'is_read' => false
                ]);
                \Illuminate\Support\Facades\Log::info('Notificação pop-up criada com sucesso para aluno (Diretor Geral)', [
                    'user_id' => $aluno->id,
                    'request_id' => $requerimento->id,
                    'status' => $request->action
                ]);
            } catch (\Exception $notificationError) {
                \Illuminate\Support\Facades\Log::error('Erro ao criar notificação pop-up', [
                    'message' => $notificationError->getMessage()
                ]);
            }
        }
    }

        event(new \App\Events\ApplicationStatusChanged($requerimento, $oldStatus, $request->action));

        return redirect()->back()->with('success', 'Requerimento processado com sucesso.');
    }

    public function returnRequest(Request $request)
    {
        $forwardingId = $request->route('forwarding');
        $forwarding = RequestForwarding::findOrFail($forwardingId);
        abort_unless($forwarding->receiver_id == Auth::id(), 403);

        if ($forwarding->status !== 'encaminhado') {
            return redirect()->back()->with('error', 'Este encaminhamento já foi respondido.');
        }

        $forwarding->status           = 'devolvido';
        $forwarding->internal_message = $request->input('internal_message');
        $forwarding->is_returned      = true;
        $forwarding->save();

        $oldStatus = $forwarding->requerimento->status;
        $requerimento         = $forwarding->requerimento;
        $requerimento->status = 'devolvido';
        $requerimento->save();

        $aluno = \App\Models\User::whereIn('cpf', \App\Models\User::formasDoCpf($requerimento->cpf))
        ->orWhere('email', $requerimento->email)
        ->first();

    if ($aluno && $aluno->role === 'Aluno') {
        try {
            \App\Models\Notification::create([
                'user_id' => $aluno->id,
                'title' => 'Requerimento Devolvido',
                'message' => 'Seu requerimento #' . $requerimento->id . ' foi devolvido  à CRADT. Você será notificado quando houver uma atualização.',
                'is_read' => false,
                'event_type' => 'request_returned',
                'related_id' => $requerimento->id,
            ]);
            \Illuminate\Support\Facades\Log::info('Notificação de devolução criada para aluno', [
                'user_id' => $aluno->id,
                'request_id' => $requerimento->id
            ]);
        } catch (\Exception $notificationError) {
            \Illuminate\Support\Facades\Log::error('Erro ao criar notificação de devolução', [
                'message' => $notificationError->getMessage()
            ]);
        }
    }

        event(new \App\Events\ApplicationStatusChanged($requerimento, $oldStatus, 'devolvido'));

        return redirect()->back()->with('success', 'Requerimento devolvido para o CRADT com sucesso');
    }

    private function resolvePeriod(string $period, Request $request): array
    {
        switch ($period) {
            case 'todos':
                $primeiro = RequestForwarding::where('receiver_id', Auth::id())->min('created_at');
                $start = ($primeiro ? Carbon::parse($primeiro) : Carbon::now())->startOfDay();
                $end   = Carbon::now()->endOfDay();
                $texto = 'Todo o período';
                break;
            case 'mes-atual':
                $start = Carbon::now()->startOfMonth();
                $end   = Carbon::now()->endOfMonth();
                $texto = 'Mês Atual: ' . $start->format('m/Y');
                break;
            case 'mes-anterior':
                $start = Carbon::now()->subMonth()->startOfMonth();
                $end   = Carbon::now()->subMonth()->endOfMonth();
                $texto = 'Mês Anterior: ' . $start->format('m/Y');
                break;
            case 'ano-atual':
                $start = Carbon::now()->startOfYear();
                $end   = Carbon::now()->endOfYear();
                $texto = 'Ano Atual: ' . $start->format('Y');
                break;
            case 'personalizado':
                $start = Carbon::parse($request->input('startDate'))->startOfDay();
                $end   = Carbon::parse($request->input('endDate'))->endOfDay();
                $texto = 'Período: ' . $start->format('d/m/Y') . ' a ' . $end->format('d/m/Y');
                break;
            default:
                $start = Carbon::now()->startOfMonth();
                $end   = Carbon::now()->endOfMonth();
                $texto = 'Mês Atual: ' . $start->format('m/Y');
        }

        return [$start, $end, $texto];
    }

    private function getDiretorData($user, $startDate, $endDate): array
    {
        $data = [];

        $data['requerimentosRecebidos'] = RequestForwarding::where('receiver_id', $user->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['requerimento', 'sender'])
            ->orderBy('created_at', 'desc')
            ->get();

        $data['totalRecebidos'] = $data['requerimentosRecebidos']->count();

        $data['requerimentosProcessados'] = RequestForwarding::where('receiver_id', $user->id)
            ->whereIn('status', ['finalizado', 'indeferido'])
            ->whereBetween('updated_at', [$startDate, $endDate])
            ->with(['requerimento', 'sender'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $data['totalProcessados'] = $data['requerimentosProcessados']->count();

        $data['requerimentosDevolvidos'] = RequestForwarding::where('receiver_id', $user->id)
            ->where('status', 'devolvido')
            ->whereBetween('updated_at', [$startDate, $endDate])
            ->with(['requerimento', 'sender'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $data['totalDevolvidos'] = $data['requerimentosDevolvidos']->count();

        $tempoMedioQuery = RequestForwarding::where('receiver_id', $user->id)
            ->whereIn('request_forwardings.status', ['finalizado', 'indeferido'])
            ->whereBetween('request_forwardings.updated_at', [$startDate, $endDate])
            ->join('requerimentos', 'request_forwardings.requerimento_id', '=', 'requerimentos.id')
            ->select(DB::raw('AVG(TIMESTAMPDIFF(HOUR, request_forwardings.created_at, request_forwardings.updated_at)) as tempo_medio'))
            ->first();

        $data['tempoMedioHoras'] = round($tempoMedioQuery->tempo_medio ?? 0, 1);
        $data['tempoMedioDias']  = round(($tempoMedioQuery->tempo_medio ?? 0) / 24, 1);

        $data['estatisticasPorStatus'] = RequestForwarding::where('receiver_id', $user->id)
            ->whereBetween('request_forwardings.created_at', [$startDate, $endDate])
            ->select('request_forwardings.status', DB::raw('count(*) as total'))
            ->groupBy('request_forwardings.status')
            ->orderByDesc('total')
            ->get();

        $data['tiposFrequentes'] = RequestForwarding::where('receiver_id', $user->id)
            ->whereBetween('request_forwardings.created_at', [$startDate, $endDate])
            ->join('requerimentos', 'request_forwardings.requerimento_id', '=', 'requerimentos.id')
            ->select('requerimentos.tipoRequisicao', DB::raw('count(*) as total'))
            ->groupBy('requerimentos.tipoRequisicao')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $data['resolucaoEficiente'] = RequestForwarding::where('receiver_id', $user->id)
            ->whereIn('request_forwardings.status', ['finalizado', 'indeferido'])
            ->whereBetween('request_forwardings.updated_at', [$startDate, $endDate])
            ->select(
                DB::raw('CASE 
                    WHEN TIMESTAMPDIFF(HOUR, request_forwardings.created_at, request_forwardings.updated_at) < 24 THEN "Menos de 1 dia"
                    WHEN TIMESTAMPDIFF(HOUR, request_forwardings.created_at, request_forwardings.updated_at) < 48 THEN "1 dia" 
                    WHEN TIMESTAMPDIFF(HOUR, request_forwardings.created_at, request_forwardings.updated_at) < 72 THEN "2 dias"
                    WHEN TIMESTAMPDIFF(HOUR, request_forwardings.created_at, request_forwardings.updated_at) < 168 THEN "3-7 dias"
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

        return $data;
    }
}
