<?php

/*
|--------------------------------------------------------------------------
| Datos de las páginas legales de SIGEDI
|--------------------------------------------------------------------------
| Se usan en /privacidad y /eliminacion-datos (requisito de Meta for
| Developers para publicar la app de WhatsApp en modo "Live").
|
| IMPORTANTE: defina LEGAL_CONTACT_EMAIL en el archivo .env del servidor
| (en Wasmer, en las variables de entorno de la app) con un correo activo.
*/

return [

    'sistema' => 'SIGEDI',

    'nombre_completo' => 'Sistema web con asistente virtual en WhatsApp para la gestión de dispositivos e incidencias tecnológicas',

    // Quién figura como responsable del tratamiento de los datos.
    'responsable' => 'el equipo administrador de SIGEDI',

    'pais' => 'Perú',

    // Correo activo donde se reciben consultas y solicitudes sobre datos personales.
    'correo' => env('LEGAL_CONTACT_EMAIL', 'CONFIGURAR-LEGAL_CONTACT_EMAIL@dominio.com'),

    // Fecha de la última actualización de los textos legales.
    'actualizado' => env('LEGAL_UPDATED_AT', '24 de noviembre de 2026'),

];
