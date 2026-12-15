<?php

use App\Models\ApplicationRequest;
use App\Models\Notification;
use App\Models\RequestForwarding;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function pessoa(string $cargo, string $cpf): User
{
    return User::factory()->create(['role' => $cargo, 'cpf' => $cpf, 'matricula' => 'M' . $cpf]);
}

function pedido(User $dono, array $campos = []): ApplicationRequest
{
    $chave = (string) Illuminate\Support\Str::uuid();
    ApplicationRequest::create($campos + [
        'key' => $chave, 'nomeCompleto' => $dono->name, 'cpf' => $dono->cpf, 'celular' => '81999999999', 'email' => $dono->email,
        'rg' => '1', 'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu', 'matricula' => $dono->matricula, 'situacao' => 'Matriculado',
        'curso' => 'Logística', 'periodo' => '1', 'turno' => 'manhã', 'tipoRequisicao' => 'Histórico Escolar',
    ]);

    return ApplicationRequest::where('key', $chave)->first();
}

function cargo(string $label, array $permissoes = []): Role
{
    return Role::create($permissoes + ['name' => Illuminate\Support\Str::slug($label, '_'), 'label' => $label, 'can_receive_forwardings' => true]);
}

test('anexo fica em disco privado e cada download confere a autorizacao', function () {
    Storage::fake('local');
    Storage::fake('public');
    $dono = pessoa('Aluno', '22222222222');
    $outro = pessoa('Aluno', '33333333333');
    $cradt = pessoa('Cradt', '11111111111');
    cargo('Professor');
    $professor = pessoa('Professor', '44444444444');

    $this->actingAs($dono)->post(route('application.store'), [
        'nomeCompleto' => $dono->name, 'cpf' => $dono->cpf, 'celular' => '81999999999', 'email' => $dono->email, 'rg' => '1234567',
        'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu', 'matricula' => $dono->matricula, 'situacao' => 1, 'curso' => 1,
        'periodo' => 1, 'turno' => 'manhã', 'tipoRequisicao' => 9,
        'anexarArquivos' => ['rg' => UploadedFile::fake()->create('rg.pdf', 100, 'application/pdf')],
    ])->assertSessionHasNoErrors();

    $requerimento = ApplicationRequest::first();
    $caminho = $requerimento->caminhosAnexos('anexarArquivos')[0];
    expect(Storage::disk('local')->exists($caminho))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    $url = route('application.anexo', [$requerimento->id, basename($caminho)]);
    $this->actingAs($dono)->get($url)->assertOk();
    $this->actingAs($cradt)->get($url)->assertOk();
    $this->actingAs($outro)->get($url)->assertNotFound();
    $this->actingAs($professor)->get($url)->assertNotFound(); // não foi encaminhado para ele
    $this->actingAs($dono)->get(route('application.anexo', [$requerimento->id, 'outro.pdf']))->assertNotFound();

    RequestForwarding::create(['requerimento_id' => $requerimento->id, 'sender_id' => $cradt->id, 'receiver_id' => $professor->id, 'status' => 'encaminhado']);
    $this->actingAs($professor)->get($url)->assertOk();
    Role::query()->update(['can_consult' => false]);
    $this->actingAs($professor)->get($url)->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->get($url)->assertRedirect(route('login'));
});

test('arquivos antigos saem do disco publico', function () {
    Storage::fake('local');
    Storage::fake('public');
    Storage::disk('public')->put('requerimentos_arquivos/a.pdf', 'x');

    $migracao = require database_path('migrations/2026_12_14_000002_move_attachments_to_private_disk.php');
    $migracao->mover('public', 'local');

    expect(Storage::disk('local')->get('requerimentos_arquivos/a.pdf'))->toBe('x')
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('pendencia nao resolve o pedido e o complemento o mantem em aberto', function () {
    $cradt = pessoa('Cradt', '11111111111');
    $dono = pessoa('Aluno', '22222222222');
    $requerimento = pedido($dono);

    $this->actingAs($cradt)->patch(route('application.updateStatus', $requerimento->id), ['status' => 'pendente', 'resposta' => 'Falta o RG']);
    expect($requerimento->fresh())->status->toBe('pendente')->resolved_at->toBeNull()->tempoResolucao->toBeNull();

    $this->actingAs($cradt)->patch(route('application.updateStatus', $requerimento->id), ['status' => 'finalizado']);
    expect($requerimento->fresh()->resolved_at)->not->toBeNull();

    // Voltar a ficar em aberto (complemento) limpa a resolução.
    $requerimento->fresh()->update(['status' => 'pendente']);
    $this->actingAs($dono)->put(route('application.update', $requerimento->id), [
        'orgaoExpedidor' => 'SDS', 'campus' => 'Igarassu', 'matricula' => $dono->matricula, 'celular' => '81999999999',
        'situacao' => '1', 'curso' => '1', 'periodo' => '1', 'turno' => 'manhã',
    ])->assertSessionHasNoErrors();
    expect($requerimento->fresh())->status->toBe('em_andamento')->resolved_at->toBeNull()->finalizado_por->toBeNull();
});

test('decisao de quem recebeu o encaminhamento grava a resolucao', function () {
    $diretor = pessoa('Diretor Geral', '55555555555');
    $requerimento = pedido(pessoa('Aluno', '22222222222'), ['status' => 'encaminhado']);
    $envio = RequestForwarding::create(['requerimento_id' => $requerimento->id, 'sender_id' => $diretor->id, 'receiver_id' => $diretor->id, 'status' => 'encaminhado']);

    $this->actingAs($diretor)->post(route('diretor-geral.process', $envio->id), ['action' => 'finalizado']);
    expect($requerimento->fresh()->resolved_at)->not->toBeNull();
});

test('permissoes do cargo limitam consultar, decidir e administrar', function () {
    cargo('Professor', ['can_decide' => false]);
    $professor = pessoa('Professor', '44444444444');
    $cradt = pessoa('Cradt', '11111111111');
    $requerimento = pedido(pessoa('Aluno', '22222222222'), ['status' => 'encaminhado']);
    $envio = RequestForwarding::create(['requerimento_id' => $requerimento->id, 'sender_id' => $cradt->id, 'receiver_id' => $professor->id, 'status' => 'encaminhado']);
    $slug = $professor->getRouteSlug();

    $this->actingAs($professor);
    $this->get(route('painel.dashboard', $slug))->assertOk()->assertDontSee('data-bs-target="#finalizacaoModal', false);
    $this->post(route('painel.process', [$slug, $envio->id]), ['action' => 'finalizado'])->assertForbidden();
    $this->patch(route('application.updateStatus', $requerimento->id), ['status' => 'finalizado'])->assertForbidden();
    $this->get(route('diretor-geral.users.index'))->assertForbidden();
    $this->delete(route('diretor-geral.users.destroy', $cradt->id))->assertForbidden();
    expect($requerimento->fresh()->status)->toBe('encaminhado');

    Role::query()->update(['can_administer' => true]);
    $this->get(route('diretor-geral.users.index'))->assertOk();
    $this->delete(route('diretor-geral.users.destroy', $cradt->id))->assertForbidden(); // contas da CRADT e do Diretor são protegidas

    Role::query()->update(['can_consult' => false]);
    $this->get(route('painel.dashboard', $slug))->assertForbidden();
});

test('diretor cadastra a CRADT e a pessoa conclui o cadastro', function () {
    $diretor = pessoa('Diretor Geral', '55555555555');

    $this->actingAs($diretor)->get(route('diretor-geral.users.index'))->assertOk()->assertSee('Cadastrar CRADT');
    $this->post(route('diretor-geral.users.cradt'), ['cpf' => '529.982.247-25', 'matricula' => 'C100'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['cpf' => '52998224725', 'matricula' => 'C100', 'role' => 'Cradt', 'email' => null]);

    $this->post(route('diretor-geral.users.cradt'), ['cpf' => '52998224725', 'matricula' => 'C200'])->assertSessionHasErrorsIn('cradt', 'cpf');
    $this->actingAs(pessoa('Aluno', '22222222222'))->post(route('diretor-geral.users.cradt'), ['cpf' => '11144477735', 'matricula' => 'C300'])->assertForbidden();
});

test('aluno recebe um aviso de encaminhamento, mesmo com envio repetido ou reencaminhamento', function () {
    $cradt = pessoa('Cradt', '11111111111');
    $diretor = pessoa('Diretor Geral', '55555555555');
    cargo('Professor');
    $professor = pessoa('Professor', '44444444444');
    $requerimento = pedido(pessoa('Aluno', '22222222222'));

    $this->actingAs($cradt)->post(route('forwardings.store', $requerimento->id), ['receiver_id' => $diretor->id]);
    $this->actingAs($cradt)->post(route('forwardings.store', $requerimento->id), ['receiver_id' => $diretor->id]);
    $this->actingAs($diretor)->post(route('forwardings.reforward.store', RequestForwarding::first()->id), ['receiver_id' => $professor->id]);

    expect(RequestForwarding::count())->toBe(2)
        ->and(Notification::where('event_type', 'requirement_forwarded')->count())->toBe(1);
});

test('cada evento tem um unico listener', function () {
    foreach ([App\Events\ApplicationRequestCreated::class, App\Events\UserRegistered::class, App\Events\RequirementForwarded::class] as $evento) {
        expect(app('events')->getRawListeners()[$evento])->toHaveCount(1);
    }
});

test('erro de login aparece traduzido', function () {
    $this->post('/login', ['email' => 'ninguem@example.com', 'password' => 'errada'])
        ->assertSessionHasErrors(['email' => 'As credenciais informadas não conferem com nossos registros.']);
});
