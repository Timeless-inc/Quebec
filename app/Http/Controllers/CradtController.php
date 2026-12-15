<?php

namespace App\Http\Controllers;

use App\Models\ApplicationRequest;
use App\Models\Event;
use App\Models\ProfileChangeRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Rules\ValidCpf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CradtController extends Controller
{
    /** Dias a partir dos quais um requerimento é "Muito antigo" (mesmo limite do cartão da fila). */
    private const DIAS_MUITO_ANTIGO = 5;

    public function dashboard()
    {
        $porStatus = ApplicationRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $porStatus['todos'] = $porStatus->sum();
        $porStatus['em_aberto'] = ($porStatus['em_andamento'] ?? 0) + ($porStatus['pendente'] ?? 0);

        $muitoAntigos = ApplicationRequest::whereIn('status', ['em_andamento', 'pendente'])
            ->where('created_at', '<', now()->subDays(self::DIAS_MUITO_ANTIGO))
            ->count();

        $solicitacoesPerfil = ProfileChangeRequest::whereIn('status', ['pending', 'needs_review'])
            ->distinct()->count('request_group_id');

        $events = Event::orderBy('end_date')->get();
        $eventosEncerrando = $events->filter(fn ($e) => $e->isEndingToday() || ($e->daysUntilExpiration() >= 1 && $e->daysUntilExpiration() <= 3))->count();

        return view('cradt.dashboard', [
            'statusCounts' => $porStatus,
            'recentes' => ApplicationRequest::latest()->limit(5)->get(),
            'events' => $events,
            'muitoAntigos' => $muitoAntigos,
            'diasMuitoAntigo' => self::DIAS_MUITO_ANTIGO,
            'solicitacoesPerfil' => $solicitacoesPerfil,
            'eventosEncerrando' => $eventosEncerrando,
        ]);
    }

    public function index()
    {
        $user = Auth::user();

        $status = request()->input('status', 'todos');

        $query = ApplicationRequest::query()->with('forwarding.receiver');

        // Busca e data valem para a lista e para as contagens dos filtros de status.
        if (request()->filled('search')) {
            $search = request()->input('search');
            $query->where(function($q) use ($search) {
                $q->where('nomeCompleto', 'like', "%{$search}%")
                  ->orWhere('matricula', 'like', "%{$search}%")
                  ->orWhere('cpf', 'like', "%{$search}%");
            });
        }

        if (request()->filled('date_filter')) {
            try {
                $query->whereDate('created_at', Carbon::parse(request()->input('date_filter')));
            } catch (\Exception $e) {
                // data inválida: ignora o filtro
            }
        }

        $statusCounts = (clone $query)->setEagerLoads([])->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $statusCounts['todos'] = $statusCounts->sum();
        $statusCounts['em_aberto'] = ($statusCounts['em_andamento'] ?? 0) + ($statusCounts['pendente'] ?? 0);

        if ($status && $status !== 'todos') {
            // "Em aberto" (dashboard e relatórios) junta os dois status que ainda pedem atendimento.
            $query->whereIn('status', $status === 'em_aberto' ? ['em_andamento', 'pendente'] : [$status]);
        }

        $sort = request()->input('sort') === 'antigos' ? 'antigos' : 'recentes';
        $requerimentos = $query->orderBy('created_at', $sort === 'antigos' ? 'asc' : 'desc')
            ->orderBy('id', $sort === 'antigos' ? 'asc' : 'desc')
            ->paginate(10);
        $requerimentos->appends(request()->only(['status', 'search', 'date_filter', 'sort']));

        $events = Event::orderBy('end_date')->get();

        return view('cradt.index', [
            'requerimentos' => $requerimentos,
            'events' => $events,
            'currentStatus' => $status,
            'currentSort' => $sort,
            'statusCounts' => $statusCounts,
        ]);
    }


    public function events()
    {
        return view('cradt.events', [
            'events' => Event::orderBy('end_date')->get(),
            'tipos' => app(ApplicationController::class)->getTiposRequisicao(),
        ]);
    }

    // Pré-cadastro de CRADT: a pessoa conclui em "Cadastre-se" com o mesmo CPF e matrícula (RegisteredUserController).
    public function register(Request $request)
    {
        // Só o Diretor Geral e a própria CRADT: cargo com "administrar" não cria contas da CRADT.
        abort_unless(Auth::user()->hasAdminAccess(), 403);

        $request->merge(['cpf' => preg_replace('/\D/', '', (string) $request->input('cpf'))]);
        $validated = $request->validateWithBag('cradt', [
            'cpf' => ['required', new ValidCpf(), 'unique:users,cpf'],
            'matricula' => ['required', 'string', 'max:255', 'unique:users,matricula', 'unique:users,second_matricula'],
        ], [
            'cpf.unique' => 'Este CPF já está cadastrado.',
            'matricula.unique' => 'Esta matrícula já está cadastrada.',
        ]);

        User::create($validated + ['role' => 'Cradt', 'username' => null, 'name' => null, 'email' => null]);

        return redirect()->back()->with('success', 'CRADT pré-cadastrada. A pessoa conclui o acesso em "Cadastre-se", com o mesmo CPF e matrícula.');
    }
}
