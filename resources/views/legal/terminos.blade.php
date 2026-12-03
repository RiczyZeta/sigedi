@extends('legal.layout')

@section('titulo', 'Términos de servicio')
@section('descripcion', 'Términos de servicio de SIGEDI y de su asistente virtual de WhatsApp: quién puede usarlo, reglas de uso, límites del asistente y responsabilidades.')
@section('nav_terminos', 'activo')

@section('contenido')
    <h1>Términos de servicio</h1>
    <p class="meta">
        {{ config('legal.sistema') }} y su asistente virtual de WhatsApp · Última actualización: {{ config('legal.actualizado') }}
    </p>

    <div class="resumen">
        <strong>En resumen:</strong> {{ config('legal.sistema') }} es un sistema para gestionar dispositivos tecnológicos
        e incidencias, con un asistente de WhatsApp para consultar y reportar. Solo pueden usarlo personas autorizadas, se
        debe usar para su fin y el asistente puede equivocarse, por lo que sus respuestas deben verificarse.
    </div>

    <h2>1. Aceptación</h2>
    <p>
        Al usar el sistema web de {{ config('legal.sistema') }} o escribir a su asistente de WhatsApp, usted acepta estos
        términos y la <a href="{{ route('legal.privacidad') }}">Política de privacidad</a>. Si no está de acuerdo, no use
        el servicio.
    </p>

    <h2>2. Qué es el servicio</h2>
    <p>
        {{ config('legal.nombre_completo') }}. Permite registrar y consultar dispositivos, reportar y dar seguimiento a
        incidencias, recibir notificaciones de cambios de estado y obtener respuestas a preguntas frecuentes de soporte
        básico.
    </p>

    <h2>3. Quién puede usarlo</h2>
    <ul>
        <li>El servicio está destinado a usuarios autorizados, registrados previamente por el administrador del sistema.</li>
        <li>El asistente de WhatsApp responde solo a números de WhatsApp registrados.</li>
        <li>No está dirigido a menores de edad.</li>
        <li>Usted es responsable de la confidencialidad de su contraseña y del uso que se haga de su cuenta y de su número registrado.</li>
    </ul>

    <h2>4. Reglas de uso</h2>
    <p>Al usar el servicio usted se compromete a:</p>
    <ul>
        <li>Brindar información veraz al reportar incidencias o consultar dispositivos.</li>
        <li>No intentar acceder a cuentas, datos o funciones para los que no tiene autorización.</li>
        <li>No enviar contenido ilícito, ofensivo, malicioso o ajeno al soporte tecnológico, ni intentar alterar o sobrecargar el sistema o el asistente.</li>
        <li>No usar el servicio para enviar publicidad, cadenas o mensajes masivos.</li>
        <li>Cumplir las condiciones de uso de WhatsApp y de Meta al comunicarse con el asistente.</li>
    </ul>
    <p>
        Podemos suspender o desactivar el acceso de quien incumpla estas reglas o ponga en riesgo la seguridad del
        servicio.
    </p>

    <h2>5. Límites del asistente virtual</h2>
    <div class="aviso">
        El asistente usa herramientas automatizadas y puede interpretar mal una consulta o no tener la información
        solicitada. Verifique los datos importantes en el sistema web o con el personal técnico. El asistente no
        reemplaza la atención del personal técnico ni sirve para emergencias.
    </div>
    <p>
        Las respuestas del asistente se basan en la información registrada en el sistema y en su base de preguntas
        frecuentes. Cuando un dato no existe, el asistente lo indica.
    </p>

    <h2>6. Servicios de terceros</h2>
    <p>
        El servicio funciona sobre WhatsApp (Meta Platforms) y puede usar otros proveedores, como un servicio de
        inteligencia artificial y alojamiento en la nube. Su uso de WhatsApp se rige también por los términos y la
        política de privacidad de WhatsApp. No controlamos esos servicios ni somos responsables de sus interrupciones o
        cambios.
    </p>

    <h2>7. Disponibilidad</h2>
    <p>
        Procuramos que el servicio funcione de forma continua, pero no garantizamos que esté libre de interrupciones o
        errores. Podemos modificarlo, actualizarlo o suspenderlo temporalmente por mantenimiento, seguridad o causas
        ajenas a nuestro control.
    </p>

    <h2>8. Datos personales</h2>
    <p>
        El tratamiento de sus datos se explica en la <a href="{{ route('legal.privacidad') }}">Política de privacidad</a>.
        Puede solicitar la eliminación de sus datos siguiendo los pasos de
        <a href="{{ route('legal.eliminacion') }}">Eliminación de datos</a>.
    </p>

    <h2>9. Propiedad intelectual</h2>
    <p>
        El sistema, su diseño y su código pertenecen a sus titulares. Su uso no le transfiere ningún derecho de propiedad
        sobre ellos. La información que usted registra sobre sus dispositivos e incidencias se usa para prestar el
        servicio, según la política de privacidad.
    </p>

    <h2>10. Limitación de responsabilidad</h2>
    <p>
        En la medida permitida por la ley, el servicio se ofrece «tal cual». No somos responsables por daños derivados de
        decisiones tomadas solo con base en las respuestas del asistente, de interrupciones de servicios de terceros o de
        un uso indebido de las cuentas por parte de los usuarios. Esto no limita derechos que la ley peruana reconozca
        como irrenunciables.
    </p>

    <h2>11. Cambios en estos términos</h2>
    <p>
        Podemos actualizar estos términos. La fecha de la última actualización figura al inicio de esta página. El uso
        del servicio después de un cambio implica su aceptación.
    </p>

    <h2>12. Ley aplicable</h2>
    <p>
        Estos términos se rigen por las leyes de la República del Perú.
    </p>

    <h2>13. Contacto</h2>
    <p>
        Para consultas sobre estos términos escriba a
        <a href="mailto:{{ config('legal.correo') }}">{{ config('legal.correo') }}</a>.
    </p>
@endsection
