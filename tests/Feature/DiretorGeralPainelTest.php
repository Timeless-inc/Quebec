<?php

use App\Models\RequestForwarding;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CradtDemoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    User::factory()->create(['role' => 'Cradt']);
    $this->diretor = User::factory()->create(['role' => 'Diretor Geral']);
    $this->seed(CradtDemoSeeder::class);
});

test('dashboard conta por grupo e filtra a fila', function () {
    $contagens = $this->actingAs($this->diretor)->get(route('diretor-geral.dashboard'))->assertOk()->viewData('statusCounts');
    expect($contagens['todos'])->toBeGreaterThan(0);

    $resposta = $this->get(route('diretor-geral.dashboard', ['status' => 'devolvidos']))->assertOk();
    expect($resposta->viewData('forwardings'))->toHaveCount($contagens['devolvidos']);
});

test('dashboard busca, ordena e nao tem sino de notificacoes', function () {
    $todos = $this->actingAs($this->diretor)->get(route('diretor-geral.dashboard'))
        ->assertDontSee('id="notification-button"', false)->viewData('forwardings');
    $matricula = $todos->first()->requerimento->matricula;

    $achados = $this->get(route('diretor-geral.dashboard', ['search' => $matricula]))->viewData('forwardings');
    expect($achados)->not->toBeEmpty();
    expect($achados->pluck('requerimento.matricula')->unique()->all())->toBe([$matricula]);
    expect($this->get(route('diretor-geral.dashboard', ['search' => 'ninguem-com-este-nome']))->viewData('statusCounts')['todos'])->toBe(0);

    $antigos = $this->get(route('diretor-geral.dashboard', ['sort' => 'antigos']))->viewData('forwardings');
    expect($antigos->pluck('id')->all())->toBe($todos->pluck('id')->reverse()->values()->all());
});

test('relatorios abrem preenchidos e respeitam o periodo', function () {
    $recebidos = RequestForwarding::where('receiver_id', $this->diretor->id)->count();

    $resposta = $this->actingAs($this->diretor)->get(route('diretor-geral.reports'))->assertOk()->assertSee('data-chart', false);
    expect($resposta->viewData('data')['totalRecebidos'])->toBe($recebidos);

    $futuro = ['period' => 'personalizado', 'startDate' => now()->addYear()->toDateString(), 'endDate' => now()->addYear()->toDateString()];
    expect($this->get(route('diretor-geral.reports', $futuro))->assertOk()->viewData('data')['totalRecebidos'])->toBe(0);

    $this->get(route('diretor-geral.reports', ['period' => 'personalizado']))->assertSessionHasErrors(['startDate', 'endDate']);
});

test('cargos e usuarios abrem para o diretor', function () {
    $cargo = Role::create(['name' => 'coordenador', 'label' => 'Coordenador', 'can_receive_forwardings' => true]);

    $this->actingAs($this->diretor);
    $this->get(route('cargos.index'))->assertOk()->assertSee('Coordenador');
    $this->get(route('cargos.edit', $cargo))->assertOk();
    $this->get(route('diretor-geral.users.index'))->assertOk();
});

test('cargo dinamico ve o proprio painel e relatorios', function () {
    Role::create(['name' => 'coordenador', 'label' => 'Coordenador', 'can_receive_forwardings' => true]);
    $coordenador = User::factory()->create(['role' => 'Coordenador']);

    $this->actingAs($coordenador);
    $this->get(route('painel.dashboard', 'coordenador'))->assertOk();
    $this->get(route('painel.reports', 'coordenador'))->assertOk();
    $this->get(route('painel.dashboard', 'outro-cargo'))->assertForbidden();
});
