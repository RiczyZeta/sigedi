{{--
    Opcional (HU08): botones para la vista de dispositivos del Sprint 2/4.
    Exportan respetando los filtros que estén en la URL (q, tipo, ubicacion, estado).
    Uso, junto a «Importar desde Excel»:
        @include('sprint6.partials.botones-exportar-inventario')
--}}
@if (\Illuminate\Support\Facades\Route::has('reportes.inventario.excel'))
    <div class="btn-group" role="group" aria-label="Exportar inventario">
        <a class="btn btn-outline-success" href="{{ route('reportes.inventario.pdf', request()->except('page')) }}" target="_blank">
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> PDF
        </a>
        <a class="btn btn-outline-success" href="{{ route('reportes.inventario.excel', request()->except('page')) }}">
            <i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Excel
        </a>
    </div>
@endif
