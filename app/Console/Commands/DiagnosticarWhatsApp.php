<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\WhatsApp\GeminiCliente;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Sprint 5 (semana 10) - Puesta en marcha con WhatsApp real.
 *
 * Revisa, en orden, todo lo que necesita el asistente para funcionar desde la aplicación de WhatsApp:
 *   1. Variables del .env.
 *   2. Token y número de prueba en la Graph API de Meta.
 *   3. Suscripción de la app a la cuenta de WhatsApp Business (WABA).
 *   4. Webhook publicado con el túnel (opción --url): verificación y firma.
 *   5. Base de datos (tablas del asistente y usuarios con WhatsApp registrado).
 *   6. Gemini (opcional).
 *
 * Uso:
 *   php artisan whatsapp:diagnostico
 *   php artisan whatsapp:diagnostico --url=https://xxxx.trycloudflare.com/webhook/whatsapp
 *   php artisan whatsapp:diagnostico --suscribir
 *   php artisan whatsapp:diagnostico --gemini
 */
class DiagnosticarWhatsApp extends Command
{
    protected $signature = 'whatsapp:diagnostico
        {--url= : Dirección pública del webhook (la del túnel), por ejemplo https://xxxx.trycloudflare.com/webhook/whatsapp}
        {--suscribir : Suscribe la app a la cuenta de WhatsApp Business si aún no lo está}
        {--gemini : Hace una consulta de prueba a Gemini (consume una solicitud de la capa gratuita)}';

    protected $description = 'Revisa paso a paso la conexión del asistente con WhatsApp Cloud API';

    private int $errores = 0;

    private int $avisos = 0;

    public function handle(): int
    {
        $config = (array) config('services.whatsapp');
        $version = (string) ($config['api_version'] ?? $config['graph_version'] ?? 'v23.0');
        $graph = 'https://graph.facebook.com/'.($version !== '' ? $version : 'v23.0');

        // 1. Variables del .env -------------------------------------------------------------
        $this->titulo('1. Variables del archivo .env');

        $variables = [
            'token' => 'WHATSAPP_TOKEN',
            'phone_number_id' => 'WHATSAPP_PHONE_NUMBER_ID',
            'verify_token' => 'WHATSAPP_VERIFY_TOKEN',
            'app_secret' => 'WHATSAPP_APP_SECRET',
        ];

        foreach ($variables as $clave => $variable) {
            filled($config[$clave] ?? null)
                ? $this->bien($variable, 'configurado')
                : $this->mal($variable, 'falta en el .env');
        }

        filled($config['business_account_id'] ?? null)
            ? $this->bien('WHATSAPP_BUSINESS_ACCOUNT_ID', 'configurado')
            : $this->aviso('WHATSAPP_BUSINESS_ACCOUNT_ID', 'opcional; sin él no se revisa la suscripción de la app');

        if (blank($config['token'] ?? null) || blank($config['phone_number_id'] ?? null)) {
            $this->line('');
            $this->components->error('Completa el .env y ejecuta php artisan config:clear antes de continuar.');

            return self::FAILURE;
        }

        $token = (string) $config['token'];

        // 2. Token y número -----------------------------------------------------------------
        $this->titulo('2. Token y número de WhatsApp en la Graph API');

        $respuesta = $this->llamar(fn () => Http::withToken($token)->acceptJson()->timeout(10)
            ->get("{$graph}/{$config['phone_number_id']}", ['fields' => 'display_phone_number,verified_name,quality_rating']));

        if ($respuesta?->successful()) {
            $this->bien('Token de acceso', 'válido');
            $this->bien('Número del asistente', trim($respuesta->json('display_phone_number', '¿?').' · '.$respuesta->json('verified_name', '')));
        } else {
            $this->mal('Token o identificador del número', $this->explicarErrorMeta($respuesta));
        }

        // 3. Suscripción de la app a la WABA ------------------------------------------------
        $this->titulo('3. Suscripción de la app a la cuenta de WhatsApp Business');
        $this->revisarSuscripcion($graph, $token, (string) ($config['business_account_id'] ?? ''));

        // 4. Webhook publicado con el túnel -------------------------------------------------
        $this->titulo('4. Webhook publicado (túnel)');
        $this->revisarWebhook((string) $this->option('url'), (string) ($config['verify_token'] ?? ''));

        // 5. Base de datos ------------------------------------------------------------------
        $this->titulo('5. Base de datos');
        $this->revisarBaseDeDatos();

        // 6. Gemini -------------------------------------------------------------------------
        $this->titulo('6. Gemini API (interpretación en lenguaje natural)');
        $this->revisarGemini();

        // Resumen ---------------------------------------------------------------------------
        $this->line('');

        if ($this->errores > 0) {
            $this->components->error("Hay {$this->errores} problema(s) por corregir. La guía docs/CONECTAR_WHATSAPP_REAL.md explica cada uno.");

            return self::FAILURE;
        }

        $this->components->info($this->avisos > 0
            ? "Conexión lista, con {$this->avisos} aviso(s). Escribe «hola» al número de prueba desde un número registrado en SIGEDI."
            : 'Todo listo. Escribe «hola» al número de prueba desde un número registrado en SIGEDI.');

        return self::SUCCESS;
    }

    private function revisarSuscripcion(string $graph, string $token, string $waba): void
    {
        if ($waba === '') {
            $this->aviso('Suscripción', 'no revisada (falta WHATSAPP_BUSINESS_ACCOUNT_ID)');

            return;
        }

        $url = "{$graph}/{$waba}/subscribed_apps";
        $respuesta = $this->llamar(fn () => Http::withToken($token)->acceptJson()->timeout(10)->get($url));

        if (! $respuesta?->successful()) {
            $this->aviso('Suscripción', 'no se pudo consultar: '.$this->explicarErrorMeta($respuesta));

            return;
        }

        if (count((array) $respuesta->json('data', [])) > 0) {
            $this->bien('App suscrita a la WABA', 'sí (Meta enviará los mensajes al webhook)');

            return;
        }

        if (! $this->option('suscribir')) {
            $this->mal('App suscrita a la WABA', 'no; ejecuta este comando con --suscribir');

            return;
        }

        $alta = $this->llamar(fn () => Http::withToken($token)->acceptJson()->timeout(10)->post($url));

        $alta?->successful() && $alta->json('success') === true
            ? $this->bien('App suscrita a la WABA', 'suscrita ahora mismo')
            : $this->mal('App suscrita a la WABA', 'no se pudo suscribir: '.$this->explicarErrorMeta($alta));
    }

    private function revisarWebhook(string $url, string $verifyToken): void
    {
        try {
            $this->line('    Dirección local: '.route('whatsapp.verificar'));
        } catch (Throwable) {
            $this->mal('Ruta del webhook', 'no está registrada: revisa routes/whatsapp.php y AppServiceProvider');
        }

        if ($url === '') {
            $this->aviso('Prueba a través del túnel', 'no realizada; usa --url=https://xxxx.trycloudflare.com/webhook/whatsapp');

            return;
        }

        if (! str_starts_with($url, 'https://')) {
            $this->mal('Dirección pública', 'Meta solo acepta direcciones https://');

            return;
        }

        if (! str_ends_with(rtrim($url, '/'), '/webhook/whatsapp')) {
            $this->aviso('Dirección pública', 'normalmente termina en /webhook/whatsapp');
        }

        // a) Verificación: lo mismo que hace Meta al pulsar «Verificar y guardar».
        $reto = 'sigedi'.random_int(100000, 999999);
        $verificacion = $this->llamar(fn () => Http::timeout(15)->get($url, [
            'hub.mode' => 'subscribe',
            'hub.verify_token' => $verifyToken,
            'hub.challenge' => $reto,
        ]));

        if ($verificacion === null) {
            $this->mal('Verificación (GET)', 'no hubo respuesta: ¿está abierto el túnel y encendido Laragon?');

            return;
        }

        match (true) {
            $verificacion->ok() && trim($verificacion->body()) === $reto => $this->bien('Verificación (GET)', 'responde el reto con el token configurado'),
            $verificacion->status() === 403 => $this->mal('Verificación (GET)', 'error 403: WHATSAPP_VERIFY_TOKEN no coincide (o falta config:clear)'),
            $verificacion->status() === 404 => $this->mal('Verificación (GET)', 'error 404: la ruta no existe en ese sitio; revisa --http-host-header sigedi.test en el túnel'),
            $verificacion->status() >= 500 => $this->mal('Verificación (GET)', 'error '.$verificacion->status().' en SIGEDI; revisa storage/logs/laravel.log'),
            default => $this->mal('Verificación (GET)', 'respuesta inesperada ('.$verificacion->status().'); ¿la dirección apunta a SIGEDI?'),
        };

        // b) Firma: una notificación SIN firma debe rechazarse con 403 (RNF02).
        $sinFirma = $this->llamar(fn () => Http::timeout(15)->asJson()->post($url, ['object' => 'whatsapp_business_account', 'entry' => []]));

        match ($sinFirma?->status()) {
            403 => $this->bien('Firma de Meta (POST)', 'una notificación sin firma se rechaza (403)'),
            419 => $this->mal('Firma de Meta (POST)', 'error 419: la ruta quedó en el grupo «web» (CSRF); debe cargarse con el grupo «api»'),
            200 => $this->mal('Firma de Meta (POST)', 'se aceptó una notificación sin firma; revisa el middleware VerificarFirmaMeta'),
            null => $this->mal('Firma de Meta (POST)', 'no hubo respuesta'),
            default => $this->mal('Firma de Meta (POST)', 'respuesta inesperada ('.$sinFirma->status().')'),
        };
    }

    private function revisarBaseDeDatos(): void
    {
        try {
            Schema::hasTable('whatsapp_mensajes') && Schema::hasColumn('whatsapp_mensajes', 'wa_message_id')
                ? $this->bien('Tabla whatsapp_mensajes', 'lista')
                : $this->mal('Tabla whatsapp_mensajes', 'falta o está desactualizada: ejecuta php artisan migrate');

            Schema::hasTable('whatsapp_conversaciones')
                ? $this->bien('Tabla whatsapp_conversaciones', 'lista')
                : $this->mal('Tabla whatsapp_conversaciones', 'falta: ejecuta php artisan migrate');

            // El límite de 120 solicitudes por minuto del webhook usa la caché.
            if (config('cache.default') === 'database') {
                $tabla = (string) config('cache.stores.database.table', 'cache');

                Schema::hasTable($tabla)
                    ? $this->bien("Tabla {$tabla} (caché)", 'lista')
                    : $this->mal("Tabla {$tabla} (caché)", 'falta: ejecuta php artisan make:cache-table y php artisan migrate');
            }

            $conWhatsApp = User::where('activo', true)->whereNotNull('whatsapp')->where('whatsapp', '!=', '')->count();

            $conWhatsApp > 0
                ? $this->bien('Usuarios activos con WhatsApp', (string) $conWhatsApp)
                : $this->aviso('Usuarios activos con WhatsApp', 'ninguno: registra el número (9 dígitos) en Usuarios para poder escribir al asistente');
        } catch (Throwable $e) {
            $this->mal('Conexión con la base de datos', $e->getMessage());
        }
    }

    private function revisarGemini(): void
    {
        $gemini = app(GeminiCliente::class);

        if (! $gemini->configurado()) {
            $this->aviso('GEMINI_API_KEY', 'sin configurar: el asistente funciona solo con las reglas locales');

            return;
        }

        $this->bien('GEMINI_API_KEY', 'configurada · modelo '.(config('services.gemini.model') ?: 'gemini-flash-latest'));

        if (! $this->option('gemini')) {
            return;
        }

        $resultado = $gemini->interpretar('quiero saber cómo está el equipo dis 1');

        $resultado !== null
            ? $this->bien('Consulta de prueba', 'intención «'.$resultado['intencion'].'», código '.($resultado['codigo_dispositivo'] ?? '—'))
            : $this->aviso('Consulta de prueba', 'Gemini no respondió (cuota, clave o modelo); revisa storage/logs/laravel.log');
    }

    // ------------------------------------------------------------------ Utilidades

    /** Ejecuta la llamada HTTP; si no hay conexión devuelve null en lugar de detener el diagnóstico. */
    private function llamar(callable $llamada): ?Response
    {
        try {
            return $llamada();
        } catch (Throwable) {
            return null;
        }
    }

    /** Traduce los errores más comunes de la Graph API a una indicación concreta. */
    private function explicarErrorMeta(?Response $respuesta): string
    {
        if ($respuesta === null) {
            return 'sin conexión con graph.facebook.com';
        }

        $codigo = (int) $respuesta->json('error.code');
        $mensaje = (string) $respuesta->json('error.message', 'error '.$respuesta->status());

        return match ($codigo) {
            190 => 'token vencido o no válido (código 190): genera el token permanente con el usuario del sistema',
            100 => 'identificador incorrecto o sin permisos (código 100): revisa el ID en «Configuración de la API»',
            200, 10 => 'el token no tiene los permisos whatsapp_business_messaging y whatsapp_business_management',
            default => $mensaje,
        };
    }

    private function titulo(string $texto): void
    {
        $this->line('');
        $this->line("<options=bold>{$texto}</>");
    }

    private function bien(string $elemento, string $detalle): void
    {
        $this->components->twoColumnDetail($elemento, "<fg=green;options=bold>OK</> {$detalle}");
    }

    private function aviso(string $elemento, string $detalle): void
    {
        $this->avisos++;
        $this->components->twoColumnDetail($elemento, "<fg=yellow;options=bold>AVISO</> {$detalle}");
    }

    private function mal(string $elemento, string $detalle): void
    {
        $this->errores++;
        $this->components->twoColumnDetail($elemento, "<fg=red;options=bold>ERROR</> {$detalle}");
    }
}
