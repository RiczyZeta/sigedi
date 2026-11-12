{{--
    Barras horizontales de una sola serie (un solo color), con el valor y el
    porcentaje al final de cada barra. Recibe $items: [['etiqueta', 'total', 'badge'?], ...]
--}}
@php
    $s6Items = collect($items ?? []);
    $s6Max = max(1, (int) $s6Items->max('total'));
    $s6Suma = (int) $s6Items->sum('total');
@endphp
@if ($s6Suma === 0)
    <p class="s6-vacio mb-0"><i class="bi bi-inbox me-1" aria-hidden="true"></i>{{ $vacio ?? 'Sin registros en el periodo.' }}</p>
@else
    <div class="s6-barras" role="list">
        @foreach ($s6Items as $s6Item)
            @php
                $s6Ancho = $s6Item['total'] > 0 ? max(1.5, round($s6Item['total'] * 100 / $s6Max, 1)) : 0;
                $s6Pct = \App\Support\Sprint6\Formato::porcentaje($s6Item['total'] * 100 / $s6Suma, 0);
            @endphp
            <div class="s6-barra-fila" role="listitem" title="{{ $s6Item['etiqueta'] }}: {{ $s6Item['total'] }} ({{ $s6Pct }})">
                <div class="s6-barra-nombre">
                    @if (! empty($s6Item['badge']) && ! empty($conBadge))
                        <span class="badge {{ $s6Item['badge'] }}">{{ $s6Item['etiqueta'] }}</span>
                    @else
                        {{ $s6Item['etiqueta'] }}
                    @endif
                </div>
                <div class="s6-barra-pista">
                    <div class="s6-barra" style="width: {{ $s6Ancho }}%"></div>
                </div>
                <div class="s6-barra-valor">{{ $s6Item['total'] }} <small>{{ $s6Pct }}</small></div>
            </div>
        @endforeach
    </div>
@endif
