@extends(config('sigedi.vista.layout', 'layouts.app'))

@section('title', 'Preguntas frecuentes · SIGEDI')
@section('titulo', 'Preguntas frecuentes')

@section(config('sigedi.vista.seccion', 'content'))
@include('sprint6._estilos')
@php $prueba = session('sprint6_prueba'); @endphp

<div class="s6">
    <div class="s6-encabezado">
        <div>
            <h1 class="s6-titulo"><i class="bi bi-journal-text me-1" aria-hidden="true"></i> Base de conocimiento del asistente</h1>
            <p class="s6-sub">HU21 · El asistente de WhatsApp responde las preguntas frecuentes solo con lo registrado aquí (RNF08)</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('ayuda') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-eye" aria-hidden="true"></i> Ver como usuario</a>
            <a href="{{ route('faq.create') }}" class="btn btn-success btn-sm"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nueva pregunta</a>
        </div>
    </div>

    @include('sprint6._mensajes')

    <div class="row g-3 mb-3">
        <div class="col-4"><div class="s6-card"><div class="s6-kpi-label">Preguntas activas</div><div class="s6-kpi-valor">{{ $totales['activas'] }}</div></div></div>
        <div class="col-4"><div class="s6-card"><div class="s6-kpi-label">Inactivas</div><div class="s6-kpi-valor">{{ $totales['inactivas'] }}</div></div></div>
        <div class="col-4"><div class="s6-card"><div class="s6-kpi-label">Consultas atendidas</div><div class="s6-kpi-valor">{{ $totales['consultas'] }}</div></div></div>
    </div>

    {{-- Probar la respuesta sin WhatsApp --}}
    <div class="s6-card mb-3">
        <h2 class="s6-card-titulo"><i class="bi bi-chat-dots me-1" aria-hidden="true"></i> Probar el asistente</h2>
        <p class="s6-card-sub">Escriba una consulta como lo haría un docente y vea qué respondería el asistente.</p>
        <form method="POST" action="{{ route('faq.probar') }}" class="row g-2">
            @csrf
            <div class="col-12 col-md-9">
                <label for="s6-consulta" class="visually-hidden">Consulta de prueba</label>
                <input type="text" id="s6-consulta" name="consulta" value="{{ old('consulta') }}" maxlength="500" class="form-control form-control-sm @error('consulta') is-invalid @enderror" placeholder="Ej.: la impresora del aula no imprime">
                @error('consulta')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-send" aria-hidden="true"></i> Probar</button>
            </div>
        </form>
        @if ($prueba)
            <div class="row g-3 mt-1">
                <div class="col-12 col-lg-7">
                    <div class="small text-secondary mb-1">Respuesta del asistente</div>
                    @if ($prueba['respuesta'])
                        <pre class="s6-chat">{{ $prueba['respuesta'] }}</pre>
                    @else
                        <div class="alert alert-secondary small mb-0">
                            Sin coincidencia suficiente: el asistente <strong>no inventa una respuesta</strong> y continúa con su menú
                            (consultar equipo, consultar incidencia o reportar falla). Si la consulta es frecuente, regístrela como nueva pregunta.
                        </div>
                    @endif
                </div>
                <div class="col-12 col-lg-5">
                    <div class="small text-secondary mb-1">Preguntas candidatas</div>
                    @forelse ($prueba['candidatas'] as $c)
                        <div class="d-flex justify-content-between align-items-start border-bottom py-1 small">
                            <span>n.° {{ $c['id'] }} · {{ $c['pregunta'] }}</span>
                            <span class="badge {{ $c['aceptable'] ? 'text-bg-success' : 'text-bg-light' }} ms-2">{{ number_format($c['puntaje'], 2, ',', ' ') }}</span>
                        </div>
                    @empty
                        <div class="small text-secondary">Ninguna pregunta comparte palabras clave con la consulta.</div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>

    <form method="GET" action="{{ route('faq.index') }}" class="s6-filtros">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <label class="form-label" for="s6-q">Buscar</label>
                <input type="search" id="s6-q" name="q" value="{{ $buscar }}" class="form-control form-control-sm" placeholder="Pregunta, respuesta o palabra clave">
            </div>
            <div class="col-8 col-md-4">
                <label class="form-label" for="s6-cat">Categoría</label>
                <select id="s6-cat" name="categoria" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    @foreach ($categorias as $cat)
                        <option value="{{ $cat }}" @selected($categoria === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-4 col-md-2">
                <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-funnel" aria-hidden="true"></i> Buscar</button>
            </div>
        </div>
    </form>

    <div class="s6-card">
        <div class="small text-secondary mb-2">{{ $preguntas->total() }} {{ $preguntas->total() === 1 ? 'pregunta encontrada' : 'preguntas encontradas' }}</div>
        @if ($preguntas->isEmpty())
            <p class="s6-vacio mb-0">No hay preguntas frecuentes. Cargue las iniciales con <code>php artisan db:seed --class=PreguntasFrecuentesSeeder</code> o registre una nueva.</p>
        @else
            <div class="table-responsive">
                <table class="s6-tabla">
                    <thead>
                        <tr>
                            <th>N.°</th>
                            <th>Pregunta</th>
                            <th>Categoría</th>
                            <th>Palabras clave</th>
                            <th class="s6-num">Consultas</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preguntas as $p)
                            <tr class="{{ $p->activo ? '' : 'text-secondary' }}">
                                <td class="fw-semibold">{{ $p->id }}</td>
                                <td style="min-width: 220px;">{{ $p->pregunta }}</td>
                                <td>{{ $p->categoria ?? '—' }}</td>
                                <td class="small" style="max-width: 260px;">{{ \Illuminate\Support\Str::limit((string) $p->palabras_clave, 90) ?: '—' }}</td>
                                <td class="s6-num">{{ $p->consultas }}</td>
                                <td>
                                    <span class="badge {{ $p->activo ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $p->activo ? 'Activa' : 'Inactiva' }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('faq.edit', $p) }}" class="btn btn-outline-success btn-sm">Editar</a>
                                    <form method="POST" action="{{ route('faq.estado', $p) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">{{ $p->activo ? 'Desactivar' : 'Activar' }}</button>
                                    </form>
                                    @if ($esAdministrador)
                                        <form method="POST" action="{{ route('faq.destroy', $p) }}" class="d-inline" onsubmit="return confirm('¿Eliminar la pregunta n.° {{ $p->id }}? Puede desactivarla en lugar de eliminarla.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Eliminar"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $preguntas->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>
@endsection
