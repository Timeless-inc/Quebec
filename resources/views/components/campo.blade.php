@props(['id', 'rotulo', 'erro' => null, 'bag' => 'default', 'opcional' => false, 'ajuda' => null])

{{-- Campo de formulário: rótulo visível, o controle (slot), ajuda e o erro do servidor logo abaixo. --}}
<div {{ $attributes->class('min-w-0') }}>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-floresta">
        {{ $rotulo }}@if($opcional) <span class="font-normal text-musgo">(opcional)</span>@endif
    </label>
    {{ $slot }}
    @if($ajuda)
        <p class="mb-0 !mt-1.5 text-sm text-musgo">{{ $ajuda }}</p>
    @endif
    @error($erro ?? $id, $bag)
        <p class="mb-0 !mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
    @enderror
</div>
