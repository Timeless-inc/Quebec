<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\ApplicationRequest;

// Só o e-mail de status (SendStatusUpdateNotification). A tela em tempo real é o ApplicationStatusBroadcast.
class ApplicationStatusChanged
{
    use Dispatchable, SerializesModels;

    public $request;
    public $oldStatus;
    public $newStatus;
    public $changedAt;

    /**
     * Create a new event instance.
     */
    public function __construct(ApplicationRequest $request, string $oldStatus, string $newStatus)
    {
        $this->request = $request;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
        // Identifica esta mudança: o mesmo status pode voltar depois e pede outro e-mail.
        $this->changedAt = $request->updated_at?->getTimestamp();
    }
}
