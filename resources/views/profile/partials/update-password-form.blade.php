<section aria-labelledby="titulo-senha">
    <h2 id="titulo-senha" class="sre-card-title !mb-1"><i class="fas fa-lock" aria-hidden="true"></i>Alterar senha</h2>
    <p class="!mb-4 text-sm text-musgo">Use uma senha longa, que você não usa em outro lugar.</p>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        <div class="grid grid-cols-1 items-start !gap-4 md:grid-cols-3">
            @foreach([
                ['current_password', 'Senha atual', 'current-password'],
                ['password', 'Nova senha', 'new-password'],
                ['password_confirmation', 'Confirmar nova senha', 'new-password'],
            ] as [$campo, $rotulo, $preenchimento])
                <x-campo :id="'update_password_' . $campo" :rotulo="$rotulo" :erro="$campo" bag="updatePassword">
                    <input id="update_password_{{ $campo }}" name="{{ $campo }}" type="password" class="auth-input" autocomplete="{{ $preenchimento }}" required
                        aria-invalid="{{ $errors->updatePassword->has($campo) ? 'true' : 'false' }}">
                </x-campo>
            @endforeach
        </div>

        <div class="flex sm:justify-end">
            <button type="submit" class="btn-sre-primary w-full sm:w-auto"><i class="fas fa-check" aria-hidden="true"></i>Salvar nova senha</button>
        </div>
    </form>
</section>
