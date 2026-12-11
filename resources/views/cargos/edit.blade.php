@php $userCount = \App\Models\User::where('role', $cargo->label)->count(); @endphp

<x-app-diretor-geral-layout>
    <div class="sre-container space-y-6 py-6 pb-10">
        <x-page-title icon="fa-user-tag" title="Editar cargo" :subtitle="$cargo->label">
            <x-slot name="actions">
                <a href="{{ route('cargos.index') }}" class="btn-sre-outline"><i class="fas fa-arrow-left text-musgo" aria-hidden="true"></i>Voltar para cargos</a>
            </x-slot>
        </x-page-title>

        @if($userCount > 0)
            <div class="tone-amber flex items-center !gap-3 rounded-xl !px-4 py-2.5 text-sm font-semibold ring-1 ring-inset">
                <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                {{ $userCount === 1 ? 'Há 1 usuário com este cargo.' : "Há {$userCount} usuários com este cargo." }} Ao mudar o nome, o cargo deles é atualizado junto.
            </div>
        @endif

        <form action="{{ route('cargos.update', $cargo) }}" method="POST" class="sre-card !p-5 sm:!p-6">
            @csrf
            @method('PUT')

            @include('cargos._campos')

            <div class="mt-8 flex flex-col-reverse justify-end gap-2 border-t border-musgo/10 !pt-5 sm:flex-row">
                <a href="{{ route('cargos.index') }}" class="btn-sre-outline">Cancelar</a>
                <button type="submit" class="btn-sre-primary">Salvar alterações</button>
            </div>
        </form>
    </div>
</x-app-diretor-geral-layout>
