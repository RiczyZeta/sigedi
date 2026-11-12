@extends(config('sigedi.vista.layout', 'layouts.app'))

@php $editando = $pregunta->exists; @endphp

@section('title', ($editando ? 'Editar pregunta' : 'Nueva pregunta').' · SIGEDI')
@section('titulo', $editando ? 'Editar pregunta frecuente' : 'Nueva pregunta frecuente')

@section(config('sigedi.vista.seccion', 'content'))
@include('sprint6._estilos')

<div class="s6">
    <div class="s6-encabezado">
        <div>
            <h1 class="s6-titulo">
                <i class="bi bi-journal-plus me-1" aria-hidden="true"></i>
                {{ $editando ? 'Editar pregunta frecuente n.° '.$pregunta->id : 'Nueva pregunta frecuente' }}
            </h1>
            <p class="s6-sub">La respuesta se envía tal cual por WhatsApp: use frases cortas y pasos numerados.</p>
        </div>
        <a href="{{ route('faq.index') }}" class="btn btn-outline-secondary btn-sm">Volver al listado</a>
    </div>

    <div class="s6-card">
        <form method="POST" action="{{ $editando ? route('faq.update', $pregunta) : route('faq.store') }}" novalidate>
            @csrf
            @if ($editando)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-12 col-lg-8">
                    <label for="s6-pregunta" class="form-label fw-semibold">Pregunta <span class="text-danger">*</span></label>
                    <input type="text" id="s6-pregunta" name="pregunta" maxlength="200" required
                           value="{{ old('pregunta', $pregunta->pregunta) }}"
                           class="form-control @error('pregunta') is-invalid @enderror"
                           placeholder="Ej.: ¿Qué hago si el proyector no muestra imagen?">
                    @error('pregunta')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12 col-lg-4">
                    <label for="s6-categoria" class="form-label fw-semibold">Categoría</label>
                    <input type="text" id="s6-categoria" name="categoria" maxlength="40" list="s6-categorias"
                           value="{{ old('categoria', $pregunta->categoria) }}"
                           class="form-control @error('categoria') is-invalid @enderror" placeholder="Ej.: Proyectores">
                    <datalist id="s6-categorias">
                        @foreach ($categorias as $cat)
                            <option value="{{ $cat }}"></option>
                        @endforeach
                    </datalist>
                    @error('categoria')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="s6-respuesta" class="form-label fw-semibold">Respuesta del asistente <span class="text-danger">*</span></label>
                    <textarea id="s6-respuesta" name="respuesta" rows="7" maxlength="1500" required
                              class="form-control @error('respuesta') is-invalid @enderror"
                              placeholder="1) Verifique que el proyector esté encendido.&#10;2) Revise el cable HDMI...">{{ old('respuesta', $pregunta->respuesta) }}</textarea>
                    <div class="form-text"><span id="s6-contador">0</span> / 1500 caracteres · WhatsApp admite *negrita* y _cursiva_.</div>
                    @error('respuesta')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="s6-claves" class="form-label fw-semibold">Palabras clave</label>
                    <input type="text" id="s6-claves" name="palabras_clave" maxlength="300"
                           value="{{ old('palabras_clave', $pregunta->palabras_clave) }}"
                           class="form-control @error('palabras_clave') is-invalid @enderror"
                           placeholder="proyector, hdmi, imagen, no proyecta">
                    <div class="form-text">Separadas por comas. Incluya sinónimos y cómo lo escriben los docentes (sin importar tildes). Puede usar frases: «pantalla azul».</div>
                    @error('palabras_clave')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <input type="hidden" name="activo" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="s6-activo" name="activo" value="1" @checked(old('activo', $pregunta->activo ?? true))>
                        <label class="form-check-label" for="s6-activo">Activa: el asistente puede usar esta respuesta</label>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-success"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ $editando ? 'Guardar cambios' : 'Registrar pregunta' }}</button>
                <a href="{{ route('faq.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var t = document.getElementById('s6-respuesta'), c = document.getElementById('s6-contador');
        if (!t || !c) { return; }
        var actualizar = function () { c.textContent = t.value.length; };
        t.addEventListener('input', actualizar);
        actualizar();
    })();
</script>
@endsection
