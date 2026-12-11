<?php

namespace App\Http\Controllers;

use App\Models\ApplicationRequest;
use App\Models\ProfileChangeRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\Event;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $request = request();
        
        $status = $request->input('status', 'todos');
        
        $query = ApplicationRequest::doAluno($user);
        
        // Contagens dos filtros (do próprio aluno). "Em aberto" inclui encaminhado e devolvido, que o aluno vê como "Em andamento".
        $statusCounts = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $statusCounts['todos'] = $statusCounts->sum();
        $statusCounts['em_aberto'] = collect(['em_andamento', 'pendente', 'encaminhado', 'devolvido'])->sum(fn ($s) => $statusCounts[$s] ?? 0);

        if ($status && $status !== 'todos') {
            if ($status === 'em_aberto') {
                $query->whereIn('status', ['em_andamento', 'pendente', 'encaminhado', 'devolvido']);
            } else {
                $query->where('status', $status);
            }
        }
        
        $requerimentos = $query->latest()->paginate(10);
        $requerimentos->appends(['status' => $status]);
        
        $events = $this->eventosDoAluno();
        
        if ($user->role === 'Cradt') {
            $profileRequests = ProfileChangeRequest::with('user')
                ->orderBy('created_at', 'desc')
                ->get();
                
            return view('dashboard.index', [
                'requerimentos' => $requerimentos,
                'events' => $events,
                'currentStatus' => $status,
                'statusCounts' => $statusCounts,
                'profileRequests' => $profileRequests
            ]);
        } else {
            $profileRequests = ProfileChangeRequest::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get();
                
            return view('dashboard.index', [
                'requerimentos' => $requerimentos,
                'events' => $events,
                'currentStatus' => $status,
                'statusCounts' => $statusCounts,
                'profileRequests' => $profileRequests
            ]);
        }
    }

    public function events()
    {
        return view('dashboard.events', [
            'events' => $this->eventosDoAluno(),
            'tipos' => app(ApplicationController::class)->getTiposRequisicao(),
        ]);
    }

    /** Eventos vigentes: os gerais e os de exceção do próprio usuário (a CRADT vê todos). */
    private function eventosDoAluno()
    {
        return Event::activeForUser(Auth::id(), Auth::user()->role === 'Cradt')->orderBy('end_date')->get();
    }
}
