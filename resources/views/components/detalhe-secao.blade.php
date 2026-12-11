@props(['titulo', 'icone'])

<section {{ $attributes->class('min-w-0 rounded-2xl !border border-musgo/15 bg-white !p-4') }}>
    <h3 class="sre-card-title !mb-3"><i class="fas {{ $icone }}" aria-hidden="true"></i>{{ $titulo }}</h3>
    {{ $slot }}
</section>
