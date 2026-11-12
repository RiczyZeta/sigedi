<?php

/*
|--------------------------------------------------------------------------
| SIGEDI · Configuración del Sprint 6
|--------------------------------------------------------------------------
| Indicadores (HU23), reportes PDF/Excel (HU08), base de conocimiento del
| asistente (HU21), notificaciones por WhatsApp (HU22), integración final
| web–WhatsApp y respaldo diario de la base de datos (RNF05).
|
| Los valores se leen del archivo .env. El comando
|     php artisan sigedi:instalar-sprint6
| detecta y escribe automáticamente las variables SIGEDI_* necesarias.
*/

return [

    'institucion' => [
        'nombre' => env('SIGEDI_INSTITUCION', 'Institución Educativa INA 54 – Tambogrande'),
        'area' => env('SIGEDI_AREA', 'Área de Cómputo/TI'),
        'ciudad' => env('SIGEDI_CIUDAD', 'Tambogrande – Piura'),
        // Ruta del escudo dentro de public/ (por ejemplo: img/escudo.png)
        'logo' => env('SIGEDI_LOGO'),
    ],

    // Layout del sistema que heredan las vistas del Sprint 6
    'vista' => [
        'layout' => env('SIGEDI_LAYOUT', 'layouts.app'),
        'seccion' => env('SIGEDI_SECCION', 'content'),
    ],

    'whatsapp' => [
        // Se reutilizan las credenciales del Sprint 5 (WHATSAPP_*)
        'token' => env('SIGEDI_WA_TOKEN', env('WHATSAPP_TOKEN', env('WHATSAPP_ACCESS_TOKEN'))),
        'phone_number_id' => env('SIGEDI_WA_PHONE_NUMBER_ID', env('WHATSAPP_PHONE_NUMBER_ID', env('WHATSAPP_PHONE_ID'))),
        'waba_id' => env('SIGEDI_WA_WABA_ID', env('WHATSAPP_BUSINESS_ACCOUNT_ID', env('WHATSAPP_WABA_ID'))),
        'version' => env('SIGEDI_WA_VERSION', env('WHATSAPP_API_VERSION', 'v23.0')),
        'graph_url' => env('SIGEDI_WA_GRAPH_URL', 'https://graph.facebook.com'),
        'prefijo_pais' => env('SIGEDI_WA_PREFIJO', '51'),
        'timeout' => (int) env('SIGEDI_WA_TIMEOUT', 10),
        'ruta_webhook' => env('SIGEDI_WA_RUTA_WEBHOOK', 'webhook/whatsapp'),

        // Opcional: plantilla aprobada por Meta para avisar fuera de la ventana
        // de 24 horas (tiene costo). Debe tener dos variables: {{1}} código y {{2}} estado.
        'plantilla_estado' => env('SIGEDI_WA_PLANTILLA_ESTADO'),
        'plantilla_idioma' => env('SIGEDI_WA_PLANTILLA_IDIOMA', 'es'),
    ],

    'notificaciones' => [
        // HU22: aviso al solicitante cuando cambia el estado de su incidencia
        'habilitadas' => (bool) env('SIGEDI_NOTIFICAR_WHATSAPP', true),
        // En el entorno de pruebas (php artisan test) no se envían mensajes reales
        'enviar_en_pruebas' => (bool) env('SIGEDI_WA_ENVIAR_EN_PRUEBAS', false),
        // Cambios hechos desde la consola (seeders, tinker) no notifican por defecto
        'enviar_desde_consola' => (bool) env('SIGEDI_WA_ENVIAR_DESDE_CONSOLA', false),
        'max_intentos' => (int) env('SIGEDI_WA_MAX_INTENTOS', 6),
        'dias_vigencia' => (int) env('SIGEDI_WA_DIAS_VIGENCIA', 7),
        // Minutos que se pausan los envíos tras un bloqueo de la cuenta (131031)
        'pausa_bloqueo_minutos' => (int) env('SIGEDI_WA_PAUSA_BLOQUEO', 30),
    ],

    'faq' => [
        // Cobertura mínima (0 a 1) para responder con la base de conocimiento
        'umbral' => (float) env('SIGEDI_FAQ_UMBRAL', 0.5),
    ],

    'respaldo' => [
        // RNF05: respaldo diario automático de la base de datos
        'habilitado' => (bool) env('SIGEDI_RESPALDO', true),
        'hora' => env('SIGEDI_RESPALDO_HORA', '13:00'),
        'conservar' => (int) env('SIGEDI_RESPALDO_CONSERVAR', 15),
        'mysqldump' => env('SIGEDI_MYSQLDUMP', 'mysqldump'),
        'ruta' => env('SIGEDI_RESPALDO_RUTA', storage_path('app/respaldos')),
    ],

];
