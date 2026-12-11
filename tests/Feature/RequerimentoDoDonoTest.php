<?php

use App\Models\ApplicationRequest;
use App\Models\User;

test('aluno so acessa os proprios requerimentos; cradt ve todos', function () {
    $cradt = User::factory()->create(['role' => 'Cradt', 'cpf' => '11111111111']);
    $dono = User::factory()->create(['role' => 'Aluno', 'cpf' => '22222222222']);
    $outro = User::factory()->create(['role' => 'Aluno', 'cpf' => '33333333333']);

    $requerimento = ApplicationRequest::create([
        'key' => (string) Illuminate\Support\Str::uuid(), 'nomeCompleto' => $dono->name, 'cpf' => $dono->cpf,
        'celular' => '81999999999', 'email' => $dono->email, 'rg' => '1', 'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu',
        'matricula' => '1', 'situacao' => 'Matriculado', 'curso' => 'Logística', 'periodo' => '1', 'turno' => 'manhã',
        'tipoRequisicao' => 'Histórico Escolar', 'status' => 'pendente',
    ]);
    $id = ApplicationRequest::value("id");

    $this->actingAs($outro);
    $this->get(route('requerimento.pdf', $id))->assertNotFound();
    $this->get(route('application.show', $id))->assertNotFound();
    $this->get(route('application.edit', $id))->assertNotFound();
    $this->put(route('application.update', $id), [])->assertNotFound();
    $this->delete(route('application.destroy', $id))->assertNotFound();
    expect(ApplicationRequest::count())->toBe(1);

    $this->actingAs($dono)->get(route('requerimento.pdf', $id))->assertOk();
    $this->actingAs($dono)->get(route('application.edit', $id))->assertOk();
    $this->actingAs($cradt)->get(route('requerimento.pdf', $id))->assertOk();

    foreach (['finalizado', 'indeferido'] as $status) {
        ApplicationRequest::query()->update(['status' => $status]);
        $this->actingAs($dono)->get(route('application.edit', $id))->assertForbidden();
        $this->actingAs($dono)->put(route('application.update', $id), [])->assertForbidden();
        $this->actingAs($dono)->delete(route('application.destroy', $id))->assertForbidden();
        $this->assertDatabaseHas('requerimentos', ['id' => $id, 'status' => $status]);
    }

    // Corrigir avisa na tela seguinte e pede para fechar a guia.
    ApplicationRequest::query()->update(['status' => 'pendente']);
    $this->actingAs($dono)->put(route('application.update', $id), [
        'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu', 'matricula' => '1', 'celular' => '81999999999',
        'situacao' => '1', 'curso' => '1', 'periodo' => '1', 'turno' => 'manhã', 'tipoRequisicao' => 'Histórico Escolar',
    ])->assertSessionHasNoErrors()->assertSessionHas('fechar_aba', "/application/$id/edit");
    $this->get(route('dashboard'))->assertSee('showTypedPopupNotification("Requerimento atualizado com sucesso!"', false);

    // Excluir pede para fechar a guia de correção desse requerimento.
    $this->actingAs($dono)->delete(route('application.destroy', $id))->assertSessionHas('fechar_aba', "/application/$id/edit");

    $this->app['auth']->forgetGuards();
    $this->get("/justificativa-aluno/$id")->assertNotFound();
});

test('requerimento antigo com CPF pontuado continua sendo do aluno', function () {
    $aluno = User::factory()->create(['role' => 'Aluno', 'cpf' => '22222222222']);
    ApplicationRequest::create([
        'nomeCompleto' => $aluno->name, 'cpf' => '222.222.222-22', 'celular' => '81999999999', 'email' => 'outro@example.com',
        'rg' => '1', 'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu', 'matricula' => '1', 'situacao' => 'Matriculado',
        'curso' => 'Logística', 'periodo' => '1', 'turno' => 'manhã', 'tipoRequisicao' => 'Histórico Escolar',
    ]);

    expect(ApplicationRequest::doAluno($aluno)->count())->toBe(1)
        ->and(User::whereIn('cpf', User::formasDoCpf('222.222.222-22'))->value('id'))->toBe($aluno->id);
});
