@extends('legal.layout')

@section('titulo', 'Eliminación de datos del usuario')
@section('descripcion', 'Cómo solicitar la eliminación de sus datos personales en SIGEDI y en su asistente virtual de WhatsApp.')
@section('nav_eliminacion', 'activo')

@section('contenido')
    <h1>Eliminación de datos del usuario</h1>
    <p class="meta">
        {{ config('legal.sistema') }} y su asistente virtual de WhatsApp · Última actualización: {{ config('legal.actualizado') }}
    </p>

    <div class="resumen">
        Usted puede pedir en cualquier momento que eliminemos los datos personales que {{ config('legal.sistema') }}
        tiene sobre usted, incluido el número de WhatsApp y los mensajes enviados al asistente. Esta página explica cómo
        hacerlo y qué ocurre después.
    </div>

    <h2>1. Cómo solicitar la eliminación</h2>
    <p>
        Envíe un mensaje a <a href="mailto:{{ config('legal.correo') }}?subject={{ rawurlencode('Solicitud de eliminación de datos - ' . config('legal.sistema')) }}">{{ config('legal.correo') }}</a>
        con el asunto <strong>«Solicitud de eliminación de datos – {{ config('legal.sistema') }}»</strong> e indique:
    </p>
    <ol>
        <li>Su nombre completo.</li>
        <li>El número de WhatsApp que usa con el asistente, con código de país (por ejemplo, +51 y los 9 dígitos).</li>
        <li>El correo con el que fue registrado en el sistema web, si lo recuerda.</li>
        <li>Si desea eliminar todos sus datos o solo algunos (por ejemplo, solo los mensajes de WhatsApp).</li>
    </ol>
    <p>
        Para proteger su privacidad, verificaremos que la solicitud proviene de usted; por ejemplo, pidiéndole que
        responda desde el correo registrado en el sistema o que confirme un dato de su cuenta. No le pediremos copia de
        documentos de identidad.
    </p>

    <div class="aviso">
        <strong>Si usted solo quiere dejar de usar el asistente:</strong> basta con no escribirle. El asistente solo
        responde a los mensajes que usted envía y no le escribe por iniciativa propia, salvo las notificaciones de
        cambio de estado de incidencias dirigidas al personal técnico asignado.
    </div>

    <h2>2. Qué sucede cuando solicita la eliminación</h2>
    <table class="tabla">
        <thead>
            <tr><th>Dato</th><th>Qué hacemos</th></tr>
        </thead>
        <tbody>
            <tr>
                <td>Número de WhatsApp autorizado</td>
                <td>Se retira de su cuenta y deja de estar autorizado; el asistente ya no responderá a ese número.</td>
            </tr>
            <tr>
                <td>Mensajes enviados al asistente</td>
                <td>Se eliminan o se desvinculan de su identidad.</td>
            </tr>
            <tr>
                <td>Cuenta del sistema web</td>
                <td>Se desactiva el acceso y se retiran sus datos personales (nombre, correo y número de WhatsApp).</td>
            </tr>
            <tr>
                <td>Incidencias y bitácora</td>
                <td>Pueden conservarse para mantener la trazabilidad del inventario y del soporte técnico,
                    pero <strong>sin información que lo identifique</strong>.</td>
            </tr>
        </tbody>
    </table>
    <p>
        Los datos que mantienen los propios proveedores (por ejemplo, el historial de su aplicación de WhatsApp en su
        teléfono) se rigen por sus políticas; puede borrar ese historial directamente desde WhatsApp.
    </p>

    <h2>3. Plazo de respuesta</h2>
    <p>
        Atenderemos su solicitud dentro de los plazos que establece la normativa peruana de protección de datos
        personales y le confirmaremos por el mismo medio cuando la eliminación se haya realizado.
    </p>

    <h2>4. Si no está conforme</h2>
    <p>
        Si considera que su solicitud no fue atendida correctamente, puede presentar un reclamo ante la Autoridad
        Nacional de Protección de Datos Personales del Ministerio de Justicia y Derechos Humanos del Perú.
    </p>

    <p style="margin-top: 26px;">
        <a class="boton" href="mailto:{{ config('legal.correo') }}?subject={{ rawurlencode('Solicitud de eliminación de datos - ' . config('legal.sistema')) }}">Enviar solicitud por correo</a>
    </p>

    <p class="meta" style="margin-top: 22px;">
        Más información sobre cómo tratamos sus datos en la
        <a href="{{ route('legal.privacidad') }}">Política de privacidad</a>.
    </p>
@endsection
