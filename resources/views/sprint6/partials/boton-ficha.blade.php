{{--
    Opcional: botón «Imprimir ficha» para la ficha del dispositivo (HU15).
    Uso, junto a «Editar» y «Volver al listado»:
        @include('sprint6.partials.boton-ficha', ['dispositivo' => $dispositivo])
--}}
@php $s6IdDispositivo = is_object($dispositivo ?? null) ? ($dispositivo->id ?? null) : ($dispositivo ?? null); @endphp
@if ($s6IdDispositivo && \Illuminate\Support\Facades\Route::has('reportes.ficha.pdf'))
    <a href="{{ route('reportes.ficha.pdf', ['dispositivo' => $s6IdDispositivo]) }}" target="_blank" class="btn btn-outline-success btn-sm">
        <i class="bi bi-printer" aria-hidden="true"></i> Imprimir ficha
    </a>
@endif
