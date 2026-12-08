<?php

use App\Models\Event;
use App\Models\User;

test('aluno ve os eventos gerais e as proprias excecoes, nunca as de outro aluno', function () {
    $cradt = User::factory()->create(['role' => 'Cradt']);
    $aluno = User::factory()->create(['role' => 'Aluno']);
    $outro = User::factory()->create(['role' => 'Aluno']);

    foreach (['Periodo geral' => null, 'Excecao minha' => $aluno->id, 'Excecao alheia' => $outro->id] as $titulo => $dono) {
        Event::create([
            'requisition_type_id' => 19, 'title' => $titulo, 'start_date' => today(), 'end_date' => today()->addDays(5),
            'is_active' => true, 'created_by' => $cradt->id, 'is_exception' => (bool) $dono, 'exception_user_id' => $dono,
        ]);
    }

    $this->actingAs($aluno)->get(route('dashboard'))->assertOk()->assertSee(route('aluno.events'))->assertDontSee('Excecao alheia');
    $this->actingAs($aluno)->get(route('aluno.events'))->assertOk()
        ->assertSee('Periodo geral')->assertSee('Excecao minha')->assertDontSee('Excecao alheia')
        ->assertSee(route('application', ['tipo' => 19]));
});
