<?php

namespace App\Events;

use App\Models\ApplicationRequest;
use App\Models\RequestForwarding;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

// Só atualiza as telas abertas. O e-mail de status é o ApplicationStatusChanged.
class ApplicationStatusBroadcast implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public ApplicationRequest $request,
        public string $oldStatus,
        public string $newStatus,
    ) {
    }

    /**
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('admin.requerimentos')];

        $aluno = User::whereIn('cpf', User::formasDoCpf($this->request->cpf))
            ->orWhere('email', $this->request->email)
            ->first();

        if ($aluno) {
            $channels[] = new PrivateChannel('App.Models.User.' . $aluno->id);
        }

        // Quem recebeu o requerimento por encaminhamento.
        foreach (RequestForwarding::where('requerimento_id', $this->request->id)->pluck('receiver_id')->unique() as $receiverId) {
            $channels[] = new PrivateChannel('App.Models.User.' . $receiverId);
        }

        return $channels;
    }

    // O nome que public/js/requerimentos-realtime.js escuta.
    public function broadcastAs(): string
    {
        return 'ApplicationStatusChanged';
    }
}
