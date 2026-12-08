<section aria-labelledby="titulo-informacoes">
    <h2 id="titulo-informacoes" class="sre-card-title !mb-1"><i class="fas fa-id-card" aria-hidden="true"></i>Informações do perfil</h2>
    <p class="!mb-4 text-sm text-musgo">Atualize os dados e o e-mail da sua conta.</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 !gap-4 sm:grid-cols-2">
            @foreach([
                ['name', 'Nome', 'text', 'name', true],
                ['email', 'E-mail', 'email', 'username', true],
                ['cpf', 'CPF', 'text', 'off', true],
                ['rg', 'RG', 'text', 'off', true],
                ['matricula', 'Matrícula', 'text', 'off', true],
                ['second_matricula', 'Segunda matrícula', 'text', 'off', false],
            ] as [$campo, $rotulo, $tipo, $preenchimento, $obrigatorio])
                <x-campo :id="$campo" :rotulo="$rotulo" :opcional="!$obrigatorio">
                    <input id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}" value="{{ old($campo, $user->$campo) }}" class="auth-input"
                        autocomplete="{{ $preenchimento }}" @required($obrigatorio) aria-invalid="{{ $errors->has($campo) ? 'true' : 'false' }}">
                </x-campo>
            @endforeach
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <p class="mb-0 text-sm text-tinta">
                Seu e-mail ainda não foi verificado.
                <button form="send-verification" class="font-semibold text-esmeralda underline underline-offset-2">Reenviar o e-mail de verificação</button>
            </p>
        @endif

        <button type="submit" class="btn-sre-primary w-full sm:w-auto"><i class="fas fa-check" aria-hidden="true"></i>Salvar alterações</button>
    </form>
</section>
