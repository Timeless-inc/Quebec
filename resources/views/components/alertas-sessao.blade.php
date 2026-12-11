{{-- Retorno das ações que redirecionam com "success", "status" ou "error" na sessão. --}}
@foreach(['success' => ['tone-emerald', 'fa-check-circle'], 'status' => ['tone-emerald', 'fa-check-circle'], 'error' => ['tone-red', 'fa-exclamation-circle']] as $tipo => [$tom, $icone])
    @if(session($tipo))
        <div class="{{ $tom }} flex items-center !gap-3 rounded-xl !px-4 py-2.5 text-sm font-semibold ring-1 ring-inset" role="alert">
            <i class="fas {{ $icone }}" aria-hidden="true"></i>{{ session($tipo) }}
        </div>
    @endif
@endforeach
