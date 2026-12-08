<?php

use App\Models\User;
use Database\Seeders\CradtDemoSeeder;
use Illuminate\Support\Facades\Storage;

test('em aberto junta em andamento e pendente; em andamento traz so o proprio status', function () {
    Storage::fake('local');
    Storage::fake('public');
    $cradt = User::factory()->create(['role' => 'Cradt']);
    User::factory()->create(['role' => 'Diretor Geral']);
    $this->seed(CradtDemoSeeder::class);

    foreach (['em_aberto' => ['em_andamento', 'pendente'], 'em_andamento' => ['em_andamento']] as $filtro => $esperados) {
        $resposta = $this->actingAs($cradt)->get(route('cradt.index', ['status' => $filtro]))->assertOk();
        $contagens = $resposta->viewData('statusCounts');

        expect($resposta->viewData('requerimentos')->total())->toBe(collect($esperados)->sum(fn ($s) => $contagens[$s]));
        expect($resposta->viewData('requerimentos')->pluck('status')->unique()->diff($esperados)->all())->toBe([]);
    }
});
