@php
    $isDiretorGeral = auth()->user()->isDiretorGeral();
    $layoutComponent = $isDiretorGeral ? 'app-diretor-geral-layout' : 'app-cradt';
    $indexRoute = $isDiretorGeral ? route('diretor-geral.users.index') : route('users.index');
    $updateRoute = $isDiretorGeral ? route('diretor-geral.users.update', $user->id) : route('users.update', $user->id);
    $rotuloCampo = 'mb-1.5 block text-sm font-semibold text-floresta';
    $campos = [
        ['name', 'Nome', 'text'],
        ['username', 'Nome de usuário', 'text'],
        ['email', 'E-mail', 'email'],
        ['cpf', 'CPF', 'text'],
        ['matricula', 'Matrícula principal', 'text'],
    ];
@endphp

<x-dynamic-component :component="$layoutComponent">
    @if($isDiretorGeral)
        <x-slot name="header">
            <h2 class="mb-0 text-xl font-bold text-floresta">Editar usuário</h2>
        </x-slot>
    @endif

    <div class="sre-container space-y-6 py-6 pb-10">
        @unless($isDiretorGeral)
            <x-page-title icon="fa-user-edit" title="Editar usuário" :subtitle="$user->name">
                <x-slot name="actions">
                    <a href="{{ $indexRoute }}" class="btn-sre-outline"><i class="fas fa-arrow-left text-musgo" aria-hidden="true"></i>Voltar para usuários</a>
                </x-slot>
            </x-page-title>
        @endunless

        <form action="{{ $updateRoute }}" method="POST" class="sre-card !p-5 sm:!p-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach($campos as [$campo, $rotulo, $tipo])
                    <div>
                        <label for="{{ $campo }}" class="{{ $rotuloCampo }}">{{ $rotulo }}</label>
                        <input type="{{ $tipo }}" name="{{ $campo }}" id="{{ $campo }}" value="{{ old($campo, $user->$campo) }}" required class="auth-input"
                            @error($campo) aria-invalid="true" aria-describedby="{{ $campo }}-erro" @enderror>
                        @error($campo)
                            <p id="{{ $campo }}-erro" class="mb-0 mt-1.5 text-sm font-medium text-red-800">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div>
                    <label for="second_matricula" class="{{ $rotuloCampo }}">Segunda matrícula <span class="font-normal text-musgo">(opcional)</span></label>
                    <div class="flex !gap-2">
                        <input type="text" name="second_matricula" id="second_matricula" value="{{ old('second_matricula', $user->second_matricula) }}" class="auth-input"
                            @error('second_matricula') aria-invalid="true" aria-describedby="second_matricula-erro" @enderror>
                        @if($user->second_matricula)
                            <button type="button" id="clear_second_matricula" class="btn-sre-danger shrink-0 !h-12">Remover</button>
                        @endif
                    </div>
                    @error('second_matricula')
                        <p id="second_matricula-erro" class="mb-0 mt-1.5 text-sm font-medium text-red-800">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="rg" class="{{ $rotuloCampo }}">RG</label>
                    <input type="text" name="rg" id="rg" value="{{ old('rg', $user->rg) }}" required class="auth-input"
                        @error('rg') aria-invalid="true" aria-describedby="rg-erro" @enderror>
                    @error('rg')
                        <p id="rg-erro" class="mb-0 mt-1.5 text-sm font-medium text-red-800">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="role" class="{{ $rotuloCampo }}">Cargo</label>
                    <select name="role" id="role" required class="auth-input" @error('role') aria-invalid="true" aria-describedby="role-erro" @enderror>
                        <option value="Aluno" @selected(old('role', $user->role) == 'Aluno')>Aluno</option>
                        <option value="Cradt" @selected(old('role', $user->role) == 'Cradt')>CRADT</option>
                        <option value="Diretor Geral" @selected(old('role', $user->role) == 'Diretor Geral')>Diretor Geral</option>
                        @foreach($roles as $customRole)
                            <option value="{{ $customRole->label }}" @selected(old('role', $user->role) == $customRole->label)>{{ $customRole->label }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <p id="role-erro" class="mb-0 mt-1.5 text-sm font-medium text-red-800">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-8 flex flex-col-reverse justify-end gap-2 border-t border-musgo/10 !pt-5 sm:flex-row">
                <a href="{{ $indexRoute }}" class="btn-sre-outline">Cancelar</a>
                <button type="submit" class="btn-sre-primary">Salvar alterações</button>
            </div>
        </form>
    </div>
</x-dynamic-component>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const clearButton = document.getElementById('clear_second_matricula');
        const secondMatriculaInput = document.getElementById('second_matricula');
        
        if (clearButton && secondMatriculaInput) {
            clearButton.addEventListener('click', function() {
                secondMatriculaInput.value = '';
                alert('A segunda matrícula será removida quando você salvar as alterações.');
            });
        }
        
        const cpfInput = document.getElementById('cpf');
        if (cpfInput) {
            cpfInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                
                if (value.length > 11) {
                    value = value.substring(0, 11);
                }
                
                if (value.length > 9) {
                    value = value.replace(/^(\d{3})(\d{3})(\d{3})(\d{0,2})/, '$1.$2.$3-$4');
                } else if (value.length > 6) {
                    value = value.replace(/^(\d{3})(\d{3})(\d{0,3})/, '$1.$2.$3');
                } else if (value.length > 3) {
                    value = value.replace(/^(\d{3})(\d{0,3})/, '$1.$2');
                }
                
                e.target.value = value;
            });
        }
        
        const rgInput = document.getElementById('rg');
        if (rgInput) {
            rgInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                
                if (value.length > 9) {
                    value = value.substring(0, 9);
                }
                
                if (value.length > 6) {
                    value = value.slice(0, 2) + '.' + value.slice(2, 5) + '.' + value.slice(5);
                } else if (value.length > 2) {
                    value = value.slice(0, 2) + '.' + value.slice(2);
                }
                
                e.target.value = value;
            });
        }
    });
</script>
