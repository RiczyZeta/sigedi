@extends('legal.layout')

@section('titulo', 'Política de privacidad')
@section('descripcion', 'Política de privacidad de SIGEDI y de su asistente virtual de WhatsApp: qué datos se tratan, para qué, con quién se comparten y cómo ejercer sus derechos.')
@section('nav_privacidad', 'activo')

@section('contenido')
    <h1>Política de privacidad</h1>
    <p class="meta">
        {{ config('legal.sistema') }} y su asistente virtual de WhatsApp · Última actualización: {{ config('legal.actualizado') }}
    </p>

    <div class="resumen">
        <strong>En resumen:</strong> {{ config('legal.sistema') }} solo usa su número de WhatsApp y sus mensajes para
        atender consultas y reportes sobre los equipos tecnológicos que gestiona el sistema. No vendemos ni cedemos sus
        datos con fines comerciales, no enviamos publicidad y usted puede pedir la eliminación de sus datos en cualquier
        momento desde la página <a href="{{ route('legal.eliminacion') }}">Eliminación de datos</a>.
    </div>

    <h2>1. Quién es el responsable</h2>
    <p>
        El responsable del tratamiento de los datos es {{ config('legal.responsable') }}
        ({{ config('legal.pais') }}), que administra el sistema <strong>{{ config('legal.sistema') }}</strong>:
        {{ config('legal.nombre_completo') }}.
    </p>
    <p>
        Contacto para consultas y solicitudes sobre datos personales:
        <a href="mailto:{{ config('legal.correo') }}">{{ config('legal.correo') }}</a>.
    </p>

    <h2>2. A quién está dirigido el servicio</h2>
    <p>
        El sistema web y el asistente de WhatsApp están destinados a usuarios autorizados (administradores, técnicos y
        personas que reportan incidencias) que han sido registrados previamente por el administrador.
        <strong>No está dirigido a menores de edad</strong>, y no se registra a menores como usuarios del servicio.
    </p>

    <h2>3. Qué datos tratamos</h2>
    <h3>Sistema web</h3>
    <ul>
        <li>Nombre, correo electrónico y rol asignado (administrador, técnico o usuario solicitante).</li>
        <li>Número de WhatsApp autorizado para usar el asistente.</li>
        <li>Contraseña, almacenada de forma cifrada (nunca en texto legible).</li>
        <li>Incidencias que usted reporta o que se le asignan, y los registros de actividad (bitácora) asociados.</li>
    </ul>
    <h3>Asistente virtual de WhatsApp</h3>
    <ul>
        <li>El número de WhatsApp desde el cual usted escribe.</li>
        <li>El contenido de los mensajes de texto que envía al asistente (por ejemplo, el código de un equipo o la descripción de una falla).</li>
        <li>Datos técnicos del mensaje que entrega la plataforma de WhatsApp: identificador, fecha y hora.</li>
        <li>Las respuestas que el asistente le envía y, cuando corresponde, el número de ticket de la incidencia registrada.</li>
    </ul>
    <p>
        El asistente <strong>no solicita</strong> contraseñas, datos bancarios ni documentos de identidad, y no accede a
        su lista de contactos, fotos ni ubicación. Le pedimos no enviar información sensible o ajena al soporte
        tecnológico en sus mensajes.
    </p>

    <h2>4. Para qué usamos sus datos</h2>
    <ul>
        <li>Verificar que el número de WhatsApp esté autorizado antes de responder.</li>
        <li>Responder consultas sobre el estado de dispositivos e incidencias y preguntas frecuentes de soporte básico.</li>
        <li>Registrar reportes de incidencias enviados por WhatsApp y devolver su número de ticket.</li>
        <li>Notificar por WhatsApp los cambios de estado de una incidencia al técnico asignado.</li>
        <li>Mantener la trazabilidad y auditoría de las acciones de soporte técnico.</li>
        <li>Generar indicadores y reportes de gestión tecnológica.</li>
    </ul>
    <p>No usamos sus datos para publicidad, perfilamiento comercial ni para fines distintos a los indicados.</p>

    <h2>5. Consentimiento</h2>
    <p>
        El tratamiento se basa en su consentimiento informado, conforme a la Ley N.º 29733, Ley de Protección de Datos
        Personales, y su Reglamento (D.S. N.º 016-2024-JUS). Usted lo manifiesta al ser registrado como usuario y al
        escribir voluntariamente al asistente desde su número autorizado. Puede retirarlo en cualquier momento
        solicitando la eliminación de sus datos.
    </p>

    <h2>6. Uso de inteligencia artificial</h2>
    <p>
        Para interpretar consultas en lenguaje natural, el asistente puede usar un servicio de inteligencia artificial
        (Google Gemini API). Para reducir riesgos, procuramos enviar a ese servicio únicamente la información necesaria
        (por ejemplo, códigos de dispositivo, estados y la descripción de la falla) y <strong>no enviamos nombres ni
        otros datos personales de los usuarios</strong>.
    </p>
    <p>
        El asistente responde solo con información registrada en el sistema o en su base de preguntas frecuentes, y
        avisa cuando un dato no existe. No toma decisiones automatizadas que produzcan efectos jurídicos sobre las
        personas; las incidencias son atendidas por el personal técnico.
    </p>

    <h2>7. Con quién compartimos los datos</h2>
    <p>No vendemos ni cedemos sus datos a terceros con fines comerciales. Para que el servicio funcione intervienen estos proveedores:</p>
    <table class="tabla">
        <thead>
            <tr><th>Proveedor</th><th>Para qué interviene</th></tr>
        </thead>
        <tbody>
            <tr>
                <td>Meta Platforms (WhatsApp Business Platform / Cloud API)</td>
                <td>Transporta los mensajes entre su WhatsApp y el sistema. Su uso de WhatsApp también está sujeto a los
                    <a href="https://www.whatsapp.com/legal/privacy-policy" target="_blank" rel="noopener">términos y la política de privacidad de WhatsApp</a>.</td>
            </tr>
            <tr>
                <td>Google (Gemini API)</td>
                <td>Interpreta la intención de las consultas en lenguaje natural (ver sección 6). Consulte la
                    <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">política de privacidad de Google</a>.</td>
            </tr>
            <tr>
                <td>Proveedor de alojamiento en la nube</td>
                <td>Aloja el sistema web y su base de datos.</td>
            </tr>
        </tbody>
    </table>
    <p>
        Algunos de estos proveedores pueden procesar datos fuera del Perú. En ese caso solo se comparten los datos
        necesarios para el servicio, con proveedores que aplican medidas de seguridad adecuadas. También podremos
        entregar información cuando una autoridad competente lo exija conforme a ley.
    </p>

    <h2>8. Cuánto tiempo conservamos los datos</h2>
    <p>
        Conservamos los datos solo el tiempo necesario para atender sus consultas e incidencias y para mantener la
        trazabilidad del soporte técnico. Por diseño, el sistema no elimina a los usuarios sino que los desactiva, y
        la bitácora no permite editar ni borrar registros, para no perder el historial de las incidencias.
    </p>
    <p>
        Cuando usted solicita la eliminación de sus datos, se retira su acceso y su número de WhatsApp, y los registros
        que deban conservarse por trazabilidad quedan sin información que lo identifique. Más detalle en
        <a href="{{ route('legal.eliminacion') }}">Eliminación de datos</a>.
    </p>

    <h2>9. Cómo protegemos sus datos</h2>
    <ul>
        <li>Conexión cifrada (HTTPS) en el sistema web y en la comunicación con WhatsApp.</li>
        <li>Contraseñas cifradas, sesiones protegidas, protección contra solicitudes falsificadas (CSRF) y control de acceso por rol.</li>
        <li>El asistente responde solo a números de WhatsApp registrados y verifica que los mensajes recibidos provengan realmente de Meta.</li>
        <li>Las claves y tokens de acceso se guardan fuera del código fuente, en la configuración del servidor.</li>
    </ul>
    <p>Ningún sistema es totalmente invulnerable; si detectamos un incidente que afecte sus datos, actuaremos conforme a la normativa vigente.</p>

    <h2>10. Sus derechos</h2>
    <p>Conforme a la Ley N.º 29733 y su Reglamento, usted puede ejercer los derechos de:</p>
    <ul>
        <li><strong>Acceso:</strong> saber qué datos suyos tratamos.</li>
        <li><strong>Rectificación:</strong> corregir datos inexactos o incompletos.</li>
        <li><strong>Cancelación (supresión):</strong> solicitar la eliminación de sus datos.</li>
        <li><strong>Oposición:</strong> oponerse a un tratamiento determinado.</li>
    </ul>
    <p>
        Para ejercerlos escriba a <a href="mailto:{{ config('legal.correo') }}">{{ config('legal.correo') }}</a> o siga los
        pasos de <a href="{{ route('legal.eliminacion') }}">Eliminación de datos</a>. Si considera que no se atendió
        correctamente su solicitud, puede presentar un reclamo ante la Autoridad Nacional de Protección de Datos
        Personales del Ministerio de Justicia y Derechos Humanos del Perú.
    </p>

    <h2>11. Cookies</h2>
    <p>
        El sistema web usa únicamente cookies técnicas necesarias para mantener su sesión y proteger los formularios.
        No usamos cookies de publicidad ni de seguimiento de terceros.
    </p>

    <h2>12. Cambios en esta política</h2>
    <p>
        Podemos actualizar esta política para reflejar cambios en el servicio o en la normativa. La fecha de la última
        actualización figura al inicio de esta página.
    </p>

    <h2>13. Contacto</h2>
    <p>
        {{ config('legal.sistema') }} · {{ config('legal.pais') }}<br>
        Correo: <a href="mailto:{{ config('legal.correo') }}">{{ config('legal.correo') }}</a>
    </p>
@endsection
