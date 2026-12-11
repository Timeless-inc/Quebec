<?php

use App\Models\ApplicationRequest;
use App\Models\Event;
use App\Models\RequisitionTypeEvent;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

test('excecao de outro aluno nao libera o tipo restrito no envio', function () {
    $cradt = User::factory()->create(['role' => 'Cradt']);
    $aluno = User::factory()->create(['role' => 'Aluno']);
    $outro = User::factory()->create(['role' => 'Aluno']);
    RequisitionTypeEvent::create(['requisition_type_id' => 5, 'requires_event' => true]);
    Cache::forget('requisition_types_with_events');

    $excecaoPara = fn (User $dono) => Event::create([
        'requisition_type_id' => 5, 'title' => 'Excecao', 'start_date' => today(), 'end_date' => today()->addDay(),
        'is_active' => true, 'created_by' => $cradt->id, 'is_exception' => true, 'exception_user_id' => $dono->id,
    ]);
    $envio = [
        'nomeCompleto' => $aluno->name, 'cpf' => '111.444.777-35', 'celular' => '81999999999', 'email' => $aluno->email,
        'rg' => '1234567', 'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu', 'matricula' => '20261TEST0001',
        'situacao' => 1, 'curso' => 1, 'periodo' => 1, 'turno' => 'manhã', 'tipoRequisicao' => 5,
    ];

    $excecaoPara($outro);
    $this->actingAs($aluno)->post(route('application.store'), $envio)->assertSessionHasErrors('error');
    expect(ApplicationRequest::count())->toBe(0);

    $excecaoPara($aluno);
    $this->actingAs($aluno)->post(route('application.store'), $envio)->assertSessionDoesntHaveErrors();
    expect(ApplicationRequest::count())->toBe(1);
});
