<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\RequestForwarding;
use App\Models\User;

class RequirementForwarded
{
    use Dispatchable, SerializesModels;

    public $forwarding;
    public $recipient;
    public $forwarding_id;

    /**
     * Create a new event instance.
     *
     * @param  RequestForwarding  $forwarding
     * @param  User  $recipient
     * @return void
     */
    public function __construct(RequestForwarding $forwarding, User $recipient)
    {
        $this->forwarding = $forwarding;
        $this->recipient = $recipient;
        $this->forwarding_id = $forwarding->id;
    }
}
