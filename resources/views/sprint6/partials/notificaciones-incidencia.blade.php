{{--
    Opcional (HU22): avisos de WhatsApp enviados al solicitante, para el detalle de la incidencia.
    Uso, debajo de la solución aplicada en incidencias/show.blade.php:
        @include('sprint6.partials.notificaciones-incidencia', ['incidencia' => $incidencia])
--}}
@php
    $s6IdIncidencia = is_object($incidencia ?? null) ? ($incidencia->id ?? null) : ($incidencia ?? null);
    $s6Avisos = ($s6IdIncidencia && \App\Services\Sprint6\EsquemaSigedi::tabla('whatsapp_notificaciones'))
        ? \App\Models\NotificacionWhatsApp::query()->where('incidencia_id', $s6IdIncidencia)->orderByDesc('id')->limit(10)->get()
        : collect();
@endphp
@if ($s6Avisos->isNotEmpty())
    <div class="card mt-3">
        <div class="card-header bg-white fw-semibold small"><i class="bi bi-whatsapp me-1 text-success" aria-hidden="true"></i> Avisos por WhatsApp al solicitante</div>
        <ul class="list-group list-group-flush small">
            @foreach ($s6Avisos as $s6Aviso)
                <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                    <div>
                        {{ \App\Support\Sprint6\Catalogo::etiquetaEstadoIncidencia($s6Aviso->estado_anterior) }} →
                        <strong>{{ \App\Support\Sprint6\Catalogo::etiquetaEstadoIncidencia($s6Aviso->estado_nuevo) }}</strong>
                        <div class="text-secondary">{{ \App\Support\Sprint6\Formato::fecha($s6Aviso->created_at) }}
                            @if ($s6Aviso->codigo_error)
                                · {{ \App\Support\Sprint6\ErroresWhatsApp::explicar($s6Aviso->codigo_error) }}
                            @endif
                        </div>
                    </div>
                    <span class="badge {{ $s6Aviso->badgeEstado() }}">{{ $s6Aviso->etiquetaEstado() }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
