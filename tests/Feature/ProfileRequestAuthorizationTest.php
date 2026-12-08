<?php

use App\Models\ProfileChangeRequest;
use App\Models\User;
use Illuminate\Support\Str;

function solicitacaoDeCpf(User $aluno): ProfileChangeRequest
{
    return ProfileChangeRequest::create([
        'user_id' => $aluno->id,
        'request_group_id' => (string) Str::uuid(),
        'field' => 'cpf',
        'current_value' => $aluno->cpf,
        'new_value' => '999.999.999-99',
        'document_path' => 'profile-change-docs/teste.pdf',
        'status' => 'pending',
    ]);
}

test('aluno nao decide a propria alteracao de perfil', function () {
    $aluno = User::factory()->create(['role' => 'Aluno']);
    $solicitacao = solicitacaoDeCpf($aluno);

    foreach (['profile-requests.approve-group', 'profile-requests.reject-group'] as $rota) {
        $this->actingAs($aluno)
            ->post(route($rota, $solicitacao->request_group_id), ['comment' => 'x'])
            ->assertForbidden();
    }

    expect($solicitacao->refresh()->status)->toBe('pending');
});

test('cradt ve a solicitacao em usuarios e consegue deferir', function () {
    $aluno = User::factory()->create(['role' => 'Aluno']);
    $cradt = User::factory()->create(['role' => 'Cradt']);
    $solicitacao = solicitacaoDeCpf($aluno);

    $this->actingAs($cradt)->get(route('users.index'))->assertOk()->assertSee('titulo-perfil');
    $this->actingAs($cradt)->get(route('cradt.index'))->assertOk()->assertDontSee('titulo-perfil');

    $this->actingAs($cradt)->post(route('profile-requests.approve-group', $solicitacao->request_group_id));

    expect($aluno->refresh()->cpf)->toBe('99999999999');
});
