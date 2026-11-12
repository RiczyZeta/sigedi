@extends(config('sigedi.vista.layout', 'layouts.app'))

@section('title', 'Ayuda · SIGEDI')
@section('titulo', 'Ayuda')

@section(config('sigedi.vista.seccion', 'content'))
@include('sprint6._estilos')

<div class="s6">
    <div class="s6-encabezado">
        <div>
            <h1 class="s6-titulo"><i class="bi bi-question-circle me-1" aria-hidden="true"></i> Ayuda y preguntas frecuentes</h1>
            <p class="s6-sub">Las mismas respuestas que brinda el asistente de WhatsApp del área de Cómputo/TI</p>
        </div>
    </div>

    <form method="GET" action="{{ route('ayuda') }}" class="s6-filtros" role="search">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-9">
                <label class="form-label" for="s6-ayuda-q">¿Qué problema tiene?</label>
                <input type="search" id="s6-ayuda-q" name="q" value="{{ $buscar }}" class="form-control" placeholder="Ej.: el proyector no muestra imagen">
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success w-100"><i class="bi bi-search" aria-hidden="true"></i> Buscar</button>
                @if ($buscar !== '')
                    <a href="{{ route('ayuda') }}" class="btn btn-outline-secondary">Ver todo</a>
                @endif
            </div>
        </div>
    </form>

    @if ($grupos->isEmpty())
        <div class="s6-card">
            <p class="mb-2">No encontramos una respuesta para «{{ $buscar }}».</p>
            <p class="small text-secondary mb-0">
                Reporte la falla desde <strong>Incidencias</strong> o por WhatsApp escribiendo el código del equipo y el problema,
                por ejemplo: «la impresora DIS-0012 no imprime».
            </p>
        </div>
    @else
        @foreach ($grupos as $categoria => $preguntas)
            <h2 class="h6 fw-bold mt-3 mb-2 text-uppercase small text-secondary">{{ $categoria }}</h2>
            <div class="accordion mb-2" id="s6-ac-{{ $loop->index }}">
                @foreach ($preguntas as $p)
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#s6-p-{{ $p->id }}" aria-expanded="false" aria-controls="s6-p-{{ $p->id }}">
                                {{ $p->pregunta }}
                            </button>
                        </h3>
                        <div id="s6-p-{{ $p->id }}" class="accordion-collapse collapse {{ $buscar !== '' && $loop->first ? 'show' : '' }}" data-bs-parent="#s6-ac-{{ $loop->parent->index }}">
                            <div class="accordion-body" style="white-space: pre-line;">{{ $p->respuesta }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    @endif
</div>
@endsection
