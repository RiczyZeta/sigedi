@extends('layouts.app')

@section('titulo', 'Asistente')

@section('contenido')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0"><i class="bi bi-robot"></i> Asistente virtual de WhatsApp</h1>
    </div>

    {{-- Indicadores de uso --}}
    <div class="row g-3 mb-4">
        @foreach($indicadores as $i)
            <div class="col-6 col-lg-4 col-xl-2">
                <div class="card h-100">
                    <div class="sg-stat">
                        <div class="sg-stat-icon bg-{{ $i['color'] }}-subtle text-{{ $i['color'] }}-emphasis"><i class="bi {{ $i['icono'] }}"></i></div>
                        <div>
                            <div class="sg-stat-num">{{ $i['valor'] }}</div>
                            <div class="sg-stat-lbl">{{ $i['etiqueta'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        {{-- Estado de la conexión --}}
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted fw-bold mb-3">Estado de la conexión</h2>
                    <ul class="list-unstyled mb-3">
                        @foreach($conexion as $nombre => $configurado)
                            <li class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <span>{{ $nombre }}</span>
                                @if($configurado)
                                    <span class="badge bg-success">Configurado</span>
                                @else
                                    <span class="badge bg-danger">Falta en el .env</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <div class="small text-muted mb-1">Dirección del webhook (se registra en Meta for Developers):</div>
                    <code class="d-block text-break">{{ $webhook }}</code>
                    @unless(str_starts_with($webhook, 'https://'))
                        <div class="alert alert-warning small mt-2 mb-0 py-2">
                            Esta es la dirección local. Para Meta usa la del túnel:
                            <code>https://…trycloudflare.com/webhook/whatsapp</code> (abre este panel desde esa dirección para verla aquí).
                        </div>
                    @endunless
                    <div class="small text-muted mt-3 mb-1">Comprobar toda la conexión antes de probar desde el celular:</div>
                    <code class="d-block text-break">php artisan whatsapp:diagnostico --url={{ str_starts_with($webhook, 'https://') ? $webhook : 'https://…trycloudflare.com/webhook/whatsapp' }}</code>
                    <p class="small text-muted mt-3 mb-0">Las claves nunca se muestran: solo si están configuradas. Si Gemini no está configurado,
                        el asistente sigue funcionando con las reglas locales.</p>
                </div>
            </div>
        </div>

        {{-- Últimos mensajes --}}
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-muted fw-bold mb-3">Últimos mensajes</h2>
                    @if($mensajes->isEmpty())
                        <p class="text-muted mb-0">Todavía no hay mensajes. Escribe al número de WhatsApp del asistente o usa
                            <code>php artisan whatsapp:simular</code>.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                <tr><th>Fecha</th><th>Usuario</th><th>Mensaje</th><th>Intención</th><th>Intérprete</th><th>Envío</th></tr>
                                </thead>
                                <tbody>
                                @foreach($mensajes as $m)
                                    <tr>
                                        <td class="text-nowrap small">{{ $m->created_at?->format('d/m H:i') }}</td>
                                        <td class="small">{{ $m->usuario?->name ?? $m->telefono }}</td>
                                        <td class="small">{{ \Illuminate\Support\Str::limit((string) $m->texto, 60) }}</td>
                                        <td><span class="badge text-bg-light border">{{ $m->intencion ?? '—' }}</span></td>
                                        <td class="small">{{ $m->interprete ?? '—' }}</td>
                                        <td>
                                            <span class="badge bg-{{ $m->estado_envio === 'enviado' ? 'success' : ($m->estado_envio === 'error' ? 'danger' : 'secondary') }}">{{ $m->estado_envio }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
