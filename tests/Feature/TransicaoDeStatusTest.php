<?php

use App\Events\ApplicationStatusBroadcast;
use App\Mail\ApplicationStatusChangedMail;
use App\Mail\NewForwardedRequirementMail;
use App\Models\ApplicationRequest;
use App\Models\Notification;
use App\Models\RequestForwarding;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

function requerimentoDe(User $aluno, string $status = 'em_andamento'): ApplicationRequest
{
    $key = (string) Illuminate\Support\Str::uuid();
    ApplicationRequest::create([
        'key' => $key, 'nomeCompleto' => $aluno->name, 'cpf' => $aluno->cpf, 'email' => $aluno->email, 'celular' => '81999999999',
        'rg' => '1', 'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu', 'matricula' => '1', 'situacao' => 'Matriculado',
        'curso' => 'Logística', 'periodo' => '1', 'turno' => 'manhã', 'tipoRequisicao' => 'Histórico Escolar', 'status' => $status,
    ]);

    return ApplicationRequest::firstWhere('key', $key);
}

function correcaoDoAluno(): array
{
    return [
        'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu', 'matricula' => '1', 'celular' => '81999999999',
        'situacao' => '1', 'curso' => '1', 'periodo' => '1', 'turno' => 'manhã',
    ];
}

/** Roda a ação e devolve o que ela disparou: [aviso em tempo real, e-mail de status, e-mail de encaminhamento]. */
function efeitosDe(Closure $acao): array
{
    $contar = fn () => [
        Event::dispatched(ApplicationStatusBroadcast::class)->count(),
        Mail::queued(ApplicationStatusChangedMail::class)->count(),
        Mail::queued(NewForwardedRequirementMail::class)->count(),
    ];
    $antes = $contar();
    test()->travel(1)->minutes();
    $acao();

    return array_map(fn ($depois, $valorAntes) => $depois - $valorAntes, $contar(), $antes);
}

beforeEach(function () {
    Role::create(['name' => 'coordenador', 'label' => 'Coordenador', 'can_receive_forwardings' => true]);
    $this->cradt = User::factory()->create(['role' => 'Cradt', 'cpf' => '11111111111']);
    $this->aluno = User::factory()->create(['role' => 'Aluno', 'cpf' => '22222222222']);
    $this->diretor = User::factory()->create(['role' => 'Diretor Geral', 'cpf' => '33333333333']);
    $this->coordenador = User::factory()->create(['role' => 'Coordenador', 'cpf' => '44444444444']);
    Mail::fake();
});

test('cada transicao avisa em tempo real e envia o e-mail previsto uma unica vez', function () {
    Event::fake([ApplicationStatusBroadcast::class]);
    $requerimento = requerimentoDe($this->aluno);
    $id = $requerimento->id;
    $status = fn (string $novo) => fn () => $this->actingAs($this->cradt)
        ->patch(route('application.updateStatus', $id), ['status' => $novo, 'resposta' => 'x']);
    $corrigir = fn () => $this->actingAs($this->aluno)->put(route('application.update', $id), correcaoDoAluno())
        ->assertSessionHasNoErrors();
    $encaminhar = fn () => $this->actingAs($this->cradt)->post(route('forwardings.store', $id), ['receiver_id' => $this->diretor->id]);
    $ultimo = fn () => RequestForwarding::latest('id')->value('id');

    expect(efeitosDe($status('pendente')))->toBe([1, 1, 0]);
    // A correção do aluno atualiza a tela da CRADT sem mandar e-mail a quem a fez.
    expect(efeitosDe($corrigir))->toBe([1, 0, 0]);
    $aviso = Event::dispatched(ApplicationStatusBroadcast::class)->last()[0];
    expect([$aviso->oldStatus, $aviso->newStatus])->toBe(['pendente', 'em_andamento']);

    // Segunda pendência no mesmo dia: o e-mail continua sendo devido.
    expect(efeitosDe($status('pendente')))->toBe([1, 1, 0]);
    expect(efeitosDe($corrigir))->toBe([1, 0, 0]);
    // Sem mudança de status não há aviso nem e-mail.
    expect(efeitosDe($corrigir))->toBe([0, 0, 0]);
    expect(efeitosDe($status('em_andamento')))->toBe([0, 0, 0]);

    expect(efeitosDe($encaminhar))->toBe([1, 1, 1]);
    expect(efeitosDe($encaminhar))->toBe([0, 0, 0]);
    // Reencaminhar mantém o status, mas troca o responsável: a tela precisa atualizar, o aluno não recebe e-mail.
    expect(efeitosDe(fn () => $this->actingAs($this->diretor)
        ->post(route('forwardings.reforward.store', $ultimo()), ['receiver_id' => $this->coordenador->id])))->toBe([1, 0, 1]);
    expect(efeitosDe(fn () => $this->actingAs($this->coordenador)
        ->post(route('painel.return', ['coordenador', $ultimo()]), ['internal_message' => 'x'])))->toBe([1, 1, 0]);
    expect(efeitosDe($encaminhar))->toBe([1, 1, 1]);
    expect(efeitosDe(fn () => $this->actingAs($this->diretor)
        ->post(route('diretor-geral.process', $ultimo()), ['action' => 'finalizado'])))->toBe([1, 1, 0]);

    expect($requerimento->fresh()->status)->toBe('finalizado');
});

test('o aviso em tempo real vai para a equipe, o aluno e quem recebeu o requerimento', function () {
    $requerimento = requerimentoDe($this->aluno);
    RequestForwarding::create(['requerimento_id' => $requerimento->id, 'sender_id' => $this->cradt->id, 'receiver_id' => $this->diretor->id, 'status' => 'encaminhado']);

    $aviso = new ApplicationStatusBroadcast($requerimento, 'pendente', 'em_andamento');

    expect($aviso)->toBeInstanceOf(Illuminate\Contracts\Broadcasting\ShouldBroadcastNow::class)
        ->and($aviso->broadcastAs())->toBe('ApplicationStatusChanged')
        ->and(collect($aviso->broadcastOn())->pluck('name')->all())->toBe([
            'private-admin.requerimentos',
            "private-App.Models.User.{$this->aluno->id}",
            "private-App.Models.User.{$this->diretor->id}",
        ]);
});

test('reverb fora do ar nao impede a decisao, o sino nem o e-mail', function () {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'k',
        'broadcasting.connections.reverb.secret' => 's',
        'broadcasting.connections.reverb.app_id' => '1',
        'broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => 1, 'scheme' => 'http', 'useTLS' => false],
    ]);
    $requerimento = requerimentoDe($this->aluno);

    $this->actingAs($this->cradt)->patch(route('application.updateStatus', $requerimento->id), ['status' => 'pendente'])
        ->assertRedirect();

    expect($requerimento->fresh()->status)->toBe('pendente')
        ->and(Notification::where('user_id', $this->aluno->id)->where('event_type', 'status_changed')->count())->toBe(1);
    Mail::assertQueued(ApplicationStatusChangedMail::class, 1);
});
