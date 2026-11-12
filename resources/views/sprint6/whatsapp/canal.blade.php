@extends(config('sigedi.vista.layout', 'layouts.app'))

@section('title', 'Canal WhatsApp · SIGEDI')
@section('titulo', 'Canal WhatsApp')

@section(config('sigedi.vista.seccion', 'content'))
@include('sprint6._estilos')
@php
    $E = \App\Support\Sprint6\ErroresWhatsApp::class;
    $F = \App\Support\Sprint6\Formato::class;
    $C = \App\Support\Sprint6\Catalogo::class;
    $simulacion = session('sprint6_simulacion');
@endphp

<div class="s6">
    <div class="s6-encabezado">
        <div>
            <h1 class="s6-titulo"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Canal WhatsApp · integración web–WhatsApp</h1>
            <p class="s6-sub">Estado del número en Meta, avisos de cambio de estado (HU22) y simulador del asistente</p>
        </div>
        <form method="POST" action="{{ route('whatsapp.diagnostico') }}">
            @csrf
            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-heart-pulse" aria-hidden="true"></i> Ejecutar diagnóstico</button>
        </form>
    </div>

    @include('sprint6._mensajes')

    @if ($bloqueo)
        <div class="alert alert-danger d-flex gap-2" role="alert">
            <i class="bi bi-shield-exclamation fs-5" aria-hidden="true"></i>
            <div>
                <strong>Meta rechazó los envíos con el error {{ $bloqueo['codigo'] }} desde el {{ $bloqueo['desde'] }}.</strong>
                {{ $E::explicar($bloqueo['codigo']) }}
                <div class="small mt-1">Los avisos quedan registrados y se reintentan solos cuando el canal se libere. Mientras tanto use el simulador para las demostraciones.</div>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-3">
        {{-- Configuración --}}
        <div class="col-12 col-lg-5">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Configuración (.env)</h2>
                <p class="s6-card-sub">Credenciales del Sprint 5 reutilizadas; los secretos no se muestran completos</p>
                <table class="s6-tabla">
                    <tbody>
                        <tr><td>Token de acceso</td><td class="text-end">{{ $configuracion['token'] }}</td></tr>
                        <tr><td>ID del número</td><td class="text-end s6-codigo">{{ $configuracion['phone_number_id'] }}</td></tr>
                        <tr><td>ID de la cuenta (WABA)</td><td class="text-end s6-codigo">{{ $configuracion['waba_id'] }}</td></tr>
                        <tr><td>Versión Graph API</td><td class="text-end s6-codigo">{{ $configuracion['version'] }}</td></tr>
                        <tr><td>Webhook</td><td class="text-end s6-codigo small">{{ $configuracion['webhook'] }}</td></tr>
                        <tr>
                            <td>Avisos automáticos (HU22)</td>
                            <td class="text-end">
                                <span class="badge {{ $notificacionesActivas ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $notificacionesActivas ? 'Activados' : 'Desactivados' }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                @unless ($configurado)
                    <div class="alert alert-warning small mt-3 mb-0">{{ $E::explicar('sin_configuracion') }} Ejecute <code>php artisan sigedi:instalar-sprint6</code> para detectarlas.</div>
                @endunless
            </div>
        </div>

        {{-- Diagnóstico health_status --}}
        <div class="col-12 col-lg-7">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Diagnóstico de Meta (health_status)</h2>
                <p class="s6-card-sub">
                    @if ($diagnostico)
                        Última consulta: {{ $diagnostico['consultado'] ?? '—' }}
                    @else
                        Aún no se ha consultado. Pulse «Ejecutar diagnóstico».
                    @endif
                </p>
                @if ($diagnostico)
                    @if (! empty($diagnostico['mensaje']))
                        <p class="small text-danger mb-2">{{ $diagnostico['mensaje'] }}</p>
                    @endif
                    @foreach ($diagnostico['nodos'] ?? [] as $nodo)
                        @php
                            $claseNodo = match ($nodo['estado']) {
                                'AVAILABLE' => 'text-bg-success',
                                'LIMITED' => 'text-bg-warning',
                                default => 'text-bg-danger',
                            };
                        @endphp
                        <div class="border rounded-3 p-2 mb-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="small">{{ $nodo['nombre'] }}</strong>
                                <span class="badge {{ $claseNodo }}">{{ $nodo['estado'] }}</span>
                            </div>
                            @if (! empty($nodo['error']))
                                <div class="small text-danger mt-1">{{ $nodo['error'] }}</div>
                            @endif
                            @foreach ($nodo['entidades'] ?? [] as $ent)
                                <div class="small mt-1">
                                    <span class="text-secondary">{{ $ent['tipo'] }} {{ $ent['id'] }}:</span> <strong>{{ $ent['estado'] }}</strong>
                                    @foreach ($ent['errores'] as $er)
                                        <div class="ms-3 text-danger">
                                            • {{ $er['codigo'] }} — {{ $er['descripcion'] }}
                                            @if ($er['solucion'])
                                                <span class="text-body">· Solución sugerida: {{ $er['solucion'] }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                    @foreach ($ent['info'] as $info)
                                        <div class="ms-3 text-secondary">• {{ $info }}</div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                @endif
                <details class="s6-datos">
                    <summary>¿Qué hacer ante el error 131031 (cuenta bloqueada)?</summary>
                    <ol class="small mt-2 mb-0 ps-3">
                        <li>Ejecute el diagnóstico: si una entidad aparece <strong>BLOCKED</strong>, Meta indica la causa y la solución sugerida.</li>
                        <li>Entre a <strong>Business Support Home</strong> (business.facebook.com › Calidad de la cuenta). Si figura una infracción, use <strong>Solicitar revisión</strong> explicando que es un proyecto académico de la I.E. INA 54 con número de prueba.</li>
                        <li>Si no figura ninguna infracción, la causa suele ser el <strong>PIN de verificación en dos pasos</strong>: desactívelo en WhatsApp Manager, vuelva a registrar el número y defina un PIN nuevo.</li>
                        <li>Complete la verificación del negocio en el Centro de seguridad y evite ráfagas de mensajes de prueba al mismo número.</li>
                        <li>Si el bloqueo continúa, abra un caso en Meta Direct Support con el ID de la cuenta, el número y el código 131031.</li>
                    </ol>
                </details>
            </div>
        </div>
    </div>

    {{-- Notificaciones HU22 --}}
    <div class="s6-card mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <h2 class="s6-card-titulo">Avisos de cambio de estado (HU22)</h2>
                <p class="s6-card-sub mb-2">Cada cambio de estado de una incidencia genera un aviso al número del solicitante</p>
            </div>
            <form method="POST" action="{{ route('whatsapp.reintentar.todas') }}">
                @csrf
                <button type="submit" class="btn btn-outline-success btn-sm"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Reintentar pendientes y fallidos</button>
            </form>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="{{ route('whatsapp.canal') }}" class="btn btn-sm {{ $estadoFiltro === '' ? 'btn-success' : 'btn-outline-secondary' }}">Todos <span class="badge text-bg-light ms-1">{{ $conteos->sum() }}</span></a>
            @foreach (\App\Models\NotificacionWhatsApp::ESTADOS as $clave => $info)
                <a href="{{ route('whatsapp.canal', ['estado_envio' => $clave]) }}" class="btn btn-sm {{ $estadoFiltro === $clave ? 'btn-success' : 'btn-outline-secondary' }}">
                    {{ $info['etiqueta'] }} <span class="badge {{ $info['badge'] }} ms-1">{{ $conteos[$clave] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        @if ($notificaciones->isEmpty())
            <p class="s6-vacio mb-0">Aún no hay avisos. Se generan al asignar, atender, resolver o cerrar una incidencia.</p>
        @else
            <div class="table-responsive">
                <table class="s6-tabla">
                    <thead>
                        <tr><th>Fecha</th><th>Incidencia</th><th>Destinatario</th><th>Cambio</th><th>Envío</th><th>Detalle</th><th class="text-end">Acción</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($notificaciones as $n)
                            <tr>
                                <td class="text-nowrap">{{ $F::fecha($n->created_at) }}</td>
                                <td class="fw-semibold text-nowrap">{{ $n->incidencia_codigo ?? '—' }}</td>
                                <td>{{ $n->destinatario ?? '—' }}</td>
                                <td class="text-nowrap small">{{ $C::etiquetaEstadoIncidencia($n->estado_anterior) }} → <strong>{{ $C::etiquetaEstadoIncidencia($n->estado_nuevo) }}</strong></td>
                                <td>
                                    <span class="badge {{ $n->badgeEstado() }}">{{ $n->etiquetaEstado() }}</span>
                                    @if ($n->intentos > 0)
                                        <div class="small text-secondary">{{ $n->intentos }} {{ $n->intentos === 1 ? 'intento' : 'intentos' }}</div>
                                    @endif
                                </td>
                                <td class="small" style="max-width: 320px;">
                                    @if ($n->codigo_error)
                                        <span class="s6-codigo">{{ $n->codigo_error }}</span> ·
                                    @endif
                                    {{ \Illuminate\Support\Str::limit((string) ($n->detalle_error ?: ($n->estado_envio === 'enviada' ? 'Entregado a WhatsApp '.$F::fecha($n->enviada_at) : '')), 160) }}
                                </td>
                                <td class="text-end">
                                    @if ($n->estado_envio !== 'enviada')
                                        <form method="POST" action="{{ route('whatsapp.reintentar', ['notificacion' => $n->id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success btn-sm">Reintentar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $notificaciones->links('pagination::bootstrap-5') }}</div>
        @endif
        <p class="s6-kpi-nota mt-2 mb-0">
            Sin costo: los avisos se envían como mensaje libre. Si pasaron más de 24 h desde el último mensaje del usuario (error 131047),
            el aviso queda pendiente y se entrega automáticamente cuando el usuario vuelve a escribir al asistente.
        </p>
    </div>

    {{-- Simulador --}}
    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="s6-card">
                <h2 class="s6-card-titulo"><i class="bi bi-chat-square-text me-1" aria-hidden="true"></i> Simulador del asistente</h2>
                <p class="s6-card-sub">
                    Prueba el asistente sin enviar mensajes por Meta
                    @if ($simuladorDisponible)
                        (usa <code>php artisan whatsapp:simular</code> del Sprint 5).
                    @else
                        (solo base de conocimiento: no se encontró <code>whatsapp:simular</code>).
                    @endif
                </p>
                <form method="POST" action="{{ route('whatsapp.simular') }}" class="row g-2">
                    @csrf
                    <div class="col-12 col-md-5">
                        <label class="form-label small mb-1" for="s6-sim-numero">Número que escribe</label>
                        <input type="text" id="s6-sim-numero" name="numero" list="s6-sim-usuarios" value="{{ old('numero') }}" class="form-control form-control-sm @error('numero') is-invalid @enderror" placeholder="910118188">
                        <datalist id="s6-sim-usuarios">
                            @foreach ($usuariosWhatsApp as $u)
                                <option value="{{ preg_replace('/\D+/', '', $u->whatsapp) }}">{{ $u->name }}</option>
                            @endforeach
                        </datalist>
                        @error('numero')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-7">
                        <label class="form-label small mb-1" for="s6-sim-mensaje">Mensaje</label>
                        <input type="text" id="s6-sim-mensaje" name="mensaje" maxlength="500" value="{{ old('mensaje') }}" class="form-control form-control-sm @error('mensaje') is-invalid @enderror" placeholder="Ej.: estado de DIS-0012">
                        @error('mensaje')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-send" aria-hidden="true"></i> Simular mensaje</button>
                    </div>
                </form>

                @if ($simulacion)
                    <div class="mt-3">
                        <div class="small text-secondary mb-1">Usuario</div>
                        <pre class="s6-chat s6-chat-usuario">{{ $simulacion['mensaje'] }}</pre>
                        <div class="small text-secondary mt-2 mb-1">Respuesta · {{ $simulacion['origen'] }}</div>
                        <pre class="s6-chat">{{ $simulacion['salida'] }}</pre>
                        @if (! empty($simulacion['aviso']))
                            <div class="small text-secondary mt-1"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ $simulacion['aviso'] }}</div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="s6-card">
                <h2 class="s6-card-titulo">Base de conocimiento (HU21)</h2>
                <p class="s6-card-sub">Preguntas frecuentes que el asistente responde</p>
                <div class="d-flex gap-4 mb-3">
                    <div><div class="s6-kpi-label">Activas</div><div class="s6-kpi-valor">{{ $faq['activas'] }}</div></div>
                    <div><div class="s6-kpi-label">Consultas atendidas</div><div class="s6-kpi-valor">{{ $faq['consultas'] }}</div></div>
                </div>
                <a href="{{ route('faq.index') }}" class="btn btn-outline-success btn-sm">Administrar preguntas frecuentes</a>
            </div>
        </div>
    </div>
</div>
@endsection
