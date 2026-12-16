<?php

use App\Models\ApplicationRequest;
use App\Models\User;

test('o seeder espalha os requerimentos no tempo e completa as contas de teste', function () {
    // Menor que o padrão (20 mil) para o teste continuar rápido.
    $_ENV['SEED_TOTAL'] = $_SERVER['SEED_TOTAL'] = '1000';
    $this->seed();
    unset($_ENV['SEED_TOTAL'], $_SERVER['SEED_TOTAL']);

    expect(ApplicationRequest::count())->toBe(1000)
        ->and(ApplicationRequest::distinct()->selectRaw('year(created_at)')->get()->count())->toBeGreaterThanOrEqual(3)
        ->and(ApplicationRequest::where('created_at', '>=', now()->subDays(7))->count())->toBeGreaterThan(0)
        ->and(ApplicationRequest::whereColumn('resolved_at', '<', 'created_at')->orWhere('resolved_at', '>', now())->count())->toBe(0)
        ->and(ApplicationRequest::whereIn('status', ['finalizado', 'indeferido'])->whereNull('finalizado_por')->count())->toBe(0)
        ->and(ApplicationRequest::whereNotIn('status', ['finalizado', 'indeferido'])->whereNotNull('resolved_at')->count())->toBe(0);

    expect(User::where('email', 'aluno@aluno.com')->first()->only('name', 'matricula', 'rg_uf'))
        ->toBe(['name' => 'Lucas Ferreira da Silva', 'matricula' => '20231INFOI0001', 'rg_uf' => 'PE']);

    // Eventos abertos e futuros, todos de tipos restritos, e uma exceção para o aluno de teste.
    expect(App\Models\Event::count())->toBe(7)
        ->and(App\Models\Event::where('start_date', '>', today())->count())->toBe(3)
        ->and(App\Models\Event::where('is_exception', true)->count())->toBe(1)
        ->and(App\Models\RequisitionTypeEvent::where('requires_event', true)->count())->toBe(6);
});

test('o seeder limpo cria somente a conta da CRADT, que consegue entrar', function () {
    $this->seed(Database\Seeders\LimpoSeeder::class);
    $this->seed(Database\Seeders\LimpoSeeder::class);

    expect(User::pluck('role')->all())->toBe(['Cradt'])
        ->and(User::value('name'))->toBe('CRADT')
        ->and(ApplicationRequest::count())->toBe(0)
        ->and(App\Models\Event::count())->toBe(0)
        ->and(App\Models\RequisitionTypeEvent::count())->toBe(0);

    $this->post('/login', ['email' => 'adm@adm.com', 'password' => '12345678'])->assertSessionHasNoErrors();
    $this->get(route('cradt'))->assertOk();
});
