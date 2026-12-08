<?php

use App\Models\ProfileChangeRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('remover a segunda matricula e trocar o CPF valem apos a aprovacao', function () {
    Storage::fake('public');
    $cradt = User::factory()->create(['role' => 'Cradt', 'cpf' => '11111111111']);
    $aluno = User::factory()->create(['role' => 'Aluno', 'cpf' => '22222222222', 'second_matricula' => 'ABC123']);
    $arquivo = fn () => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf');

    $this->actingAs($aluno)->post(route('profile.request-update'), ['fields' => [
        'second_matricula' => ['selected' => 'on', 'remove' => 'on', 'current' => 'ABC123', 'document' => $arquivo()],
        'cpf' => ['selected' => 'on', 'value' => '444.555.666-77', 'current' => '22222222222', 'document' => $arquivo()],
    ]])->assertSessionHasNoErrors();

    expect(ProfileChangeRequest::where('field', 'cpf')->value('new_value'))->toBe('44455566677');
    $this->getJson('/profile/check-duplicate?field=cpf&value=111.111.111-11')->assertJson(['exists' => true]);

    $grupo = ProfileChangeRequest::value('request_group_id');
    $this->actingAs($cradt)->post(route('profile-requests.approve-group', $grupo));

    expect($aluno->refresh()->second_matricula)->toBeNull()
        ->and($aluno->cpf)->toBe('44455566677');
});
