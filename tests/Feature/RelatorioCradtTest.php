<?php

use App\Models\ApplicationRequest;
use App\Models\User;

test('filtros do relatorio valem para a pagina, os graficos e o CSV', function () {
    $cradt = User::factory()->create(['role' => 'Cradt', 'cpf' => '11111111111']);
    $novo = fn (array $dados) => ApplicationRequest::forceCreate($dados + [
        'key' => (string) Illuminate\Support\Str::uuid(), 'nomeCompleto' => 'Aluna Um', 'cpf' => '22222222222', 'celular' => '81999999999',
        'email' => 'a@example.com', 'rg' => '1', 'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu', 'matricula' => '1',
        'situacao' => 'Matriculado', 'curso' => 'Logística', 'periodo' => '1', 'turno' => 'manhã',
        'tipoRequisicao' => 'Histórico Escolar', 'status' => 'pendente',
    ]);
    $novo(['nomeCompleto' => '=2+3']);
    $novo(['curso' => 'Informática', 'status' => 'finalizado', 'created_at' => now()->subMonths(8)]);

    $this->actingAs($cradt);
    expect($this->get(route('cradt-report'))->assertOk()->viewData('porStatus')->sum())->toBe(2);

    $filtrado = $this->get(route('cradt-report', ['periodo' => '30', 'status' => 'em_aberto']))->assertOk();
    expect($filtrado->viewData('porStatus')->all())->toBe(['pendente' => 1])
        ->and($filtrado->viewData('evolucao')['rotulos'])->toHaveCount(30)
        ->and(array_sum($filtrado->viewData('evolucao')['series']['total'][0]['dados']))->toBe(1);

    // Passando de 6 valores, a linha mostra os 5 maiores e soma o resto.
    foreach (range(1, 6) as $i) {
        $novo(['curso' => "Curso $i", 'status' => 'finalizado', 'resolved_at' => now()->addHours(30)]);
    }
    $pagina = $this->get(route('cradt-report'))->assertOk();
    $cursos = $pagina->viewData('evolucao')['series']['curso'];
    expect($cursos)->toHaveCount(6)
        ->and($cursos[5]['nome'])->toBe('Soma de outros 2 cursos')
        ->and(array_sum($cursos[5]['dados']))->toBe(2)
        ->and($pagina->viewData('distribuicoes')['tempo']->all())->toBe(['1 dia' => 6]);

    $this->get(route('cradt-report', ['periodo' => 'personalizado', 'de' => '2026-05-02', 'ate' => '2026-05-01']))->assertSessionHasErrors('ate');

    $csv = $this->get(route('cradt-report.export', ['curso' => 'Logística']))->assertOk()->streamedContent();
    expect($csv)->toContain("'=2+3")->not->toContain('Informática');
});
