@props(['events'])

{{-- Modais de evento (Bootstrap) usados por Novo evento, Evento de exceção, Configurar e Editar. --}}
@foreach($events->where('is_exception', false) as $event)
    <x-event-edit :event="$event" />
@endforeach

<x-event-add />
<x-event-add-exception />
<x-event-config />
