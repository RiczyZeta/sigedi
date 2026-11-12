<?php

namespace App\Console\Commands\Sprint6;

use App\Providers\Sprint6ServiceProvider;
use App\Services\Sprint6\EsquemaSigedi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Integra el Sprint 6 en el proyecto SIGEDI existente, desde la terminal de Laragon:
 *
 *     php artisan sigedi:instalar-sprint6
 *
 * Es idempotente: puede ejecutarse varias veces sin duplicar cambios.
 */
class InstalarSprint6 extends Command
{
    protected $signature = 'sigedi:instalar-sprint6
        {--yes : Acepta todas las opciones sin preguntar}
        {--sin-menu : No agrega los enlaces del Sprint 6 al layout}
        {--sin-migrar : No ejecuta las migraciones}';

    protected $description = 'Integra el Sprint 6 de SIGEDI: indicadores (HU23), reportes PDF/Excel (HU08), preguntas frecuentes (HU21), avisos por WhatsApp (HU22) e integración web–WhatsApp';

    /** @var list<string> */
    private array $pendientes = [];

    public function handle(): int
    {
        $this->newLine();
        $this->components->info('SIGEDI · Instalación del Sprint 6 (semanas 11 y 12)');

        $this->verificarRequisitos();
        $this->registrarProveedor();
        $archivoLayout = $this->configurarVistas();
        $this->configurarLogo();
        $this->configurarWhatsApp();
        $this->configurarRespaldo();

        if ($archivoLayout && ! $this->option('sin-menu')) {
            $this->agregarMenu($archivoLayout);
        }
        if (! $this->option('sin-migrar')) {
            $this->migrar();
        }
        $this->cargarPreguntas();

        $this->callSilently('optimize:clear');
        $this->mostrarPendientes();

        return self::SUCCESS;
    }

    // ------------------------------------------------------------------
    // 1. Requisitos
    // ------------------------------------------------------------------

    protected function verificarRequisitos(): void
    {
        $this->components->twoColumnDetail('<fg=green;options=bold>1. Requisitos de los Sprints 1 a 5</>');

        foreach (['roles', 'users', 'ubicaciones', 'dispositivos', 'incidencias', 'bitacoras'] as $tabla) {
            $ok = Schema::hasTable($tabla);
            $this->detalle('Tabla '.$tabla, $ok);
            if (! $ok) {
                $this->pendientes[] = 'Falta la tabla «'.$tabla.'». Verifique que la base de datos del .env sea la de SIGEDI.';
            }
        }

        $columnas = [
            ['dispositivos', 'codigo', 'Código interno DIS-NNNN (HU24, Sprint 5)'],
            ['bitacoras', 'fecha', 'Fecha de la actividad (Sprint 4)'],
            ['incidencias', 'fecha_cierre', 'Fecha de cierre (Sprint 3)'],
            ['users', 'whatsapp', 'Número de WhatsApp del usuario (Sprint 1)'],
        ];
        foreach ($columnas as [$tabla, $columna, $texto]) {
            if (Schema::hasTable($tabla)) {
                $this->detalle($texto, Schema::hasColumn($tabla, $columna), 'se usará una alternativa');
            }
        }

        $this->detalle('PhpSpreadsheet (Excel)', class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class));
        if (! class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $this->pendientes[] = 'Instale PhpSpreadsheet: composer require phpoffice/phpspreadsheet';
        }

        $dompdf = class_exists(\Barryvdh\DomPDF\Facade\Pdf::class);
        $this->detalle('barryvdh/laravel-dompdf (PDF)', $dompdf, 'se usará la versión imprimible');
        if (! $dompdf) {
            $this->pendientes[] = 'Para descargar PDF directamente: composer require barryvdh/laravel-dompdf';
        }

        $this->detalle('Modelo App\Models\Incidencia (avisos HU22)', class_exists(\App\Models\Incidencia::class));

        try {
            $simulador = array_key_exists('whatsapp:simular', Artisan::all());
        } catch (Throwable) {
            $simulador = false;
        }
        $this->detalle('Comando whatsapp:simular (Sprint 5)', $simulador, 'el simulador web usará solo la base de conocimiento');
        $this->newLine();
    }

    // ------------------------------------------------------------------
    // 2. Proveedor de servicios
    // ------------------------------------------------------------------

    protected function registrarProveedor(): void
    {
        $this->components->twoColumnDetail('<fg=green;options=bold>2. Proveedor del Sprint 6</>');

        $archivo = base_path('bootstrap/providers.php');
        if (! is_file($archivo)) {
            $this->detalle('bootstrap/providers.php', false);
            $this->pendientes[] = 'Agregue App\Providers\Sprint6ServiceProvider::class a la lista de providers (bootstrap/providers.php o config/app.php).';

            return;
        }

        if (str_contains((string) file_get_contents($archivo), 'Sprint6ServiceProvider')) {
            $this->detalle('Sprint6ServiceProvider ya estaba registrado', true);

            return;
        }

        try {
            if (method_exists(ServiceProvider::class, 'addProviderToBootstrapFile')) {
                ServiceProvider::addProviderToBootstrapFile(Sprint6ServiceProvider::class, $archivo);
            } else {
                $contenido = (string) file_get_contents($archivo);
                $contenido = preg_replace('/\]\s*;\s*$/', '    '.Sprint6ServiceProvider::class."::class,\n];\n", $contenido, 1);
                file_put_contents($archivo, $contenido);
            }
            $this->detalle('Sprint6ServiceProvider registrado en bootstrap/providers.php', true);
        } catch (Throwable $e) {
            $this->detalle('No se pudo registrar el proveedor: '.$e->getMessage(), false);
            $this->pendientes[] = 'Agregue manualmente App\Providers\Sprint6ServiceProvider::class en bootstrap/providers.php';
        }
    }

    // ------------------------------------------------------------------
    // 3. Vistas: layout y sección del sistema
    // ------------------------------------------------------------------

    protected function configurarVistas(): ?string
    {
        $this->components->twoColumnDetail('<fg=green;options=bold>3. Layout del sistema</>');

        $directorio = resource_path('views/layouts');
        $archivos = is_dir($directorio) ? (glob($directorio.DIRECTORY_SEPARATOR.'*.blade.php') ?: []) : [];
        usort($archivos, fn ($a, $b) => (basename($a) === 'app.blade.php' ? 0 : 1) <=> (basename($b) === 'app.blade.php' ? 0 : 1));

        $ignorar = ['title', 'titulo', 'title-page', 'scripts', 'script', 'styles', 'style', 'css', 'js', 'head', 'meta',
            'header', 'footer', 'estilos', 'breadcrumb', 'breadcrumbs', 'page-title', 'subtitulo', 'subtitle'];

        foreach ($archivos as $archivo) {
            $contenido = (string) file_get_contents($archivo);
            preg_match_all('/@yield\(\s*[\'"]([\w.\-]+)[\'"]/', $contenido, $m);
            $secciones = array_values(array_filter(array_unique($m[1]), fn ($s) => ! in_array(strtolower($s), $ignorar, true)));
            if ($secciones === []) {
                continue;
            }

            $seccion = collect(['content', 'contenido', 'main', 'body', 'cuerpo'])->first(fn ($s) => in_array($s, $secciones, true)) ?? $secciones[0];
            $layout = 'layouts.'.basename($archivo, '.blade.php');

            $this->escribirEnv('SIGEDI_LAYOUT', $layout);
            $this->escribirEnv('SIGEDI_SECCION', $seccion);
            $this->detalle('Las vistas del Sprint 6 heredan '.$layout." con @section('".$seccion."')", true);

            return $archivo;
        }

        $this->escribirEnv('SIGEDI_LAYOUT', 'sprint6.layouts.base');
        $this->escribirEnv('SIGEDI_SECCION', 'content');
        $this->detalle('No se encontró un layout con @yield: se usará el layout de respaldo del Sprint 6', false);
        $this->pendientes[] = 'Revise SIGEDI_LAYOUT y SIGEDI_SECCION en el .env si desea usar el layout propio del sistema.';

        return null;
    }

    protected function configurarLogo(): void
    {
        if ($this->envTiene('SIGEDI_LOGO')) {
            return;
        }

        $carpetas = ['', 'img', 'images', 'imagenes', 'imagen', 'assets', 'assets/img', 'assets/images', 'logo', 'logos'];
        $mejor = null;
        foreach ($carpetas as $carpeta) {
            foreach (['png', 'jpg', 'jpeg', 'PNG', 'JPG', 'JPEG'] as $ext) {
                foreach (glob(public_path(($carpeta !== '' ? $carpeta.'/' : '').'*.'.$ext)) ?: [] as $archivo) {
                    $nombre = strtolower(basename($archivo));
                    if (filesize($archivo) > 2_000_000 || ! preg_match('/escudo|insignia|logo|ina/', $nombre)) {
                        continue;
                    }
                    if ($mejor === null || (str_contains($nombre, 'escudo') && ! str_contains(strtolower(basename($mejor)), 'escudo'))) {
                        $mejor = $archivo;
                    }
                }
            }
        }

        if ($mejor) {
            $relativo = str_replace('\\', '/', ltrim(substr($mejor, strlen(public_path())), '/\\'));
            $this->escribirEnv('SIGEDI_LOGO', $relativo);
            $this->detalle('Escudo para los reportes: public/'.$relativo, true);
        } else {
            $this->detalle('Escudo para los reportes', false, 'defina SIGEDI_LOGO=img/escudo.png en el .env');
        }
    }

    // ------------------------------------------------------------------
    // 4. WhatsApp: reutiliza las variables del Sprint 5
    // ------------------------------------------------------------------

    protected function configurarWhatsApp(): void
    {
        $this->newLine();
        $this->components->twoColumnDetail('<fg=green;options=bold>4. Credenciales de WhatsApp (Sprint 5)</>');

        $claves = $this->clavesEnv('WHATSAPP_');
        $buscar = function (callable $criterio) use ($claves): ?string {
            foreach ($claves as $c) {
                if ($criterio($c)) {
                    return $c;
                }
            }

            return null;
        };

        $mapa = [
            'SIGEDI_WA_TOKEN' => $buscar(fn ($c) => str_contains($c, 'TOKEN') && ! preg_match('/VERIF|WEBHOOK|HUB|CHALLENGE/', $c)),
            'SIGEDI_WA_PHONE_NUMBER_ID' => $buscar(fn ($c) => preg_match('/PHONE|NUMERO|NUMBER/', $c) && ! preg_match('/BUSINESS|WABA|CUENTA|ACCOUNT|PRUEBA|TEST|DESTINO/', $c)),
            'SIGEDI_WA_WABA_ID' => $buscar(fn ($c) => (bool) preg_match('/WABA|BUSINESS|CUENTA|ACCOUNT/', $c)),
            'SIGEDI_WA_VERSION' => $buscar(fn ($c) => str_contains($c, 'VERSION')),
        ];

        foreach ($mapa as $destino => $origen) {
            if ($this->envTiene($destino)) {
                $this->detalle($destino.' ya estaba configurado', true);
                continue;
            }
            if ($origen) {
                $this->escribirEnv($destino, '"${'.$origen.'}"');
                $this->detalle($destino.' ← '.$origen, true);
            } elseif ($destino !== 'SIGEDI_WA_WABA_ID' && $destino !== 'SIGEDI_WA_VERSION') {
                $this->detalle($destino, false, 'no se encontró una variable WHATSAPP_ equivalente');
                $this->pendientes[] = 'Defina '.$destino.' en el .env (mismo valor que usa el Sprint 5).';
            }
        }

        if (! $this->envTiene('SIGEDI_NOTIFICAR_WHATSAPP')) {
            $this->escribirEnv('SIGEDI_NOTIFICAR_WHATSAPP', 'true');
        }
    }

    protected function configurarRespaldo(): void
    {
        if ($this->envTiene('SIGEDI_MYSQLDUMP')) {
            return;
        }

        foreach (['C:/laragon/bin/mysql', 'D:/laragon/bin/mysql'] as $base) {
            $encontrados = glob($base.'/*/bin/mysqldump.exe') ?: [];
            rsort($encontrados);
            if ($encontrados !== []) {
                $this->escribirEnv('SIGEDI_MYSQLDUMP', '"'.str_replace('\\', '/', $encontrados[0]).'"');
                $this->detalle('mysqldump de Laragon para el respaldo diario (RNF05)', true);

                return;
            }
        }
    }

    // ------------------------------------------------------------------
    // 5. Menú
    // ------------------------------------------------------------------

    protected function agregarMenu(string $archivo): void
    {
        $this->newLine();
        $this->components->twoColumnDetail('<fg=green;options=bold>5. Menú del sistema</>');

        $contenido = (string) file_get_contents($archivo);
        $linea = "@include('sprint6.partials.menu')";

        if (str_contains($contenido, 'sprint6.partials.menu')) {
            $this->detalle('El menú «Reportes» ya estaba en '.basename($archivo), true);

            return;
        }

        $posicion = $this->cierreNavbar($contenido);
        if ($posicion === null) {
            $this->detalle('No se encontró <ul class="navbar-nav"> en '.basename($archivo), false);
            $this->pendientes[] = 'Agregue '.$linea.' dentro del menú (<ul class="navbar-nav">) de '.basename($archivo).'.';

            return;
        }

        if (! $this->option('yes') && ! $this->confirm('¿Agregar el menú «Reportes» del Sprint 6 al layout '.basename($archivo).'? (se guarda una copia)', true)) {
            $this->pendientes[] = 'Agregue '.$linea.' dentro del <ul class="navbar-nav"> de '.basename($archivo).'.';

            return;
        }

        $carpeta = storage_path('app/sprint6');
        File::ensureDirectoryExists($carpeta);
        copy($archivo, $carpeta.DIRECTORY_SEPARATOR.basename($archivo).'.antes-del-sprint6');

        $eol = str_contains($contenido, "\r\n") ? "\r\n" : "\n";
        $inicioLinea = strrpos(substr($contenido, 0, $posicion), "\n");
        $inicioLinea = $inicioLinea === false ? 0 : $inicioLinea + 1;
        $previo = substr($contenido, $inicioLinea, $posicion - $inicioLinea);

        if (trim($previo) === '') {
            $insercion = $previo.'    '.$linea.$eol;
            $contenido = substr_replace($contenido, $insercion, $inicioLinea, 0);
        } else {
            $contenido = substr_replace($contenido, $linea, $posicion, 0);
        }

        file_put_contents($archivo, $contenido);
        $this->detalle('Menú «Reportes» agregado (copia en storage/app/sprint6)', true);
    }

    /** Posición del </ul> que cierra el primer <ul class="navbar-nav">, respetando listas anidadas. */
    protected function cierreNavbar(string $html): ?int
    {
        if (! preg_match('/<ul\b[^>]*class\s*=\s*["\'][^"\']*\bnavbar-nav\b[^"\']*["\'][^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $desplazamiento = $m[0][1] + strlen($m[0][0]);
        $profundidad = 1;
        while (preg_match('/<\/?ul\b/i', $html, $t, PREG_OFFSET_CAPTURE, $desplazamiento)) {
            $profundidad += str_starts_with($t[0][0], '</') ? -1 : 1;
            if ($profundidad === 0) {
                return $t[0][1];
            }
            $desplazamiento = $t[0][1] + strlen($t[0][0]);
        }

        return null;
    }

    // ------------------------------------------------------------------
    // 6. Base de datos
    // ------------------------------------------------------------------

    protected function migrar(): void
    {
        $this->newLine();
        $this->components->twoColumnDetail('<fg=green;options=bold>6. Base de datos</>');

        if (Schema::hasTable('preguntas_frecuentes') && Schema::hasTable('whatsapp_notificaciones')) {
            $this->detalle('Tablas preguntas_frecuentes y whatsapp_notificaciones', true);

            return;
        }

        if (! $this->option('yes') && ! $this->confirm('¿Ejecutar ahora «php artisan migrate» para crear las tablas del Sprint 6?', true)) {
            $this->pendientes[] = 'Ejecute: php artisan migrate';

            return;
        }

        $this->call('migrate', ['--force' => true]);
        EsquemaSigedi::olvidar();
    }

    protected function cargarPreguntas(): void
    {
        if (! Schema::hasTable('preguntas_frecuentes')) {
            return;
        }

        if (DB::table('preguntas_frecuentes')->count() > 0) {
            $this->detalle('La base de conocimiento ya tiene preguntas', true);

            return;
        }

        if (! $this->option('yes') && ! $this->confirm('¿Cargar las 13 preguntas frecuentes iniciales de soporte (HU21)?', true)) {
            $this->pendientes[] = 'Cargue las preguntas iniciales: php artisan db:seed --class=PreguntasFrecuentesSeeder';

            return;
        }

        $this->call('db:seed', ['--class' => \Database\Seeders\PreguntasFrecuentesSeeder::class, '--force' => true]);
    }

    // ------------------------------------------------------------------
    // 7. Resumen
    // ------------------------------------------------------------------

    protected function mostrarPendientes(): void
    {
        $this->newLine();
        $this->components->info('Sprint 6 integrado. Rutas nuevas: /indicadores · /reportes · /preguntas-frecuentes · /whatsapp/canal · /ayuda');

        $asistente = $this->ubicarAsistente();
        $this->pendientes[] = 'HU21 · Conecte la base de conocimiento al asistente (ver docs/sprint6/LEEME_SPRINT6.md, paso 6)'
            .($asistente ? ': '.$asistente : '.');

        $this->components->warn('Pasos que quedan a su cargo:');
        $this->components->bulletList(array_values(array_unique($this->pendientes)));

        $this->line('  Opcional en sus vistas actuales:');
        $this->components->bulletList([
            "dispositivos/index ....... @include('sprint6.partials.botones-exportar-inventario')",
            "ficha del dispositivo .... @include('sprint6.partials.boton-ficha', ['dispositivo' => \$dispositivo])",
            "incidencias/show ......... @include('sprint6.partials.notificaciones-incidencia', ['incidencia' => \$incidencia])",
            "panel ................... @include('sprint6.partials.resumen-panel')",
        ]);

        $this->line('  Verifique con: <fg=yellow>php artisan test --filter=Sprint6</>');
        $this->newLine();
    }

    protected function ubicarAsistente(): ?string
    {
        try {
            $finder = (new Finder())->files()->in(app_path())->name('*.php')->contains('class AsistenteWhatsApp');
            foreach ($finder as $archivo) {
                $relativo = str_replace('\\', '/', substr($archivo->getRealPath(), strlen(base_path()) + 1));
                $lineas = [];
                foreach (preg_split('/\R/', $archivo->getContents()) ?: [] as $n => $texto) {
                    if (preg_match('/default\s*(=>|:)|desconocid|no_entend|\'otro\'|"otro"/i', $texto)) {
                        $lineas[] = $n + 1;
                    }
                }

                return $relativo.($lineas ? ' (revise cerca de las líneas '.implode(', ', array_slice($lineas, 0, 4)).')' : '');
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Utilidades
    // ------------------------------------------------------------------

    protected function detalle(string $texto, bool $ok, string $alternativa = ''): void
    {
        $estado = $ok ? '<fg=green;options=bold>OK</>' : ($alternativa !== '' ? '<fg=yellow;options=bold>AVISO</> <fg=gray>'.$alternativa.'</>' : '<fg=red;options=bold>FALTA</>');
        $this->components->twoColumnDetail($texto, $estado);
    }

    /** @return list<string> */
    protected function clavesEnv(string $prefijo): array
    {
        $archivo = base_path('.env');
        if (! is_file($archivo)) {
            return [];
        }
        preg_match_all('/^\s*('.preg_quote($prefijo, '/').'[A-Z0-9_]+)\s*=/m', (string) file_get_contents($archivo), $m);

        return array_values(array_unique($m[1]));
    }

    protected function envTiene(string $clave): bool
    {
        $archivo = base_path('.env');

        return is_file($archivo) && preg_match('/^[ \t]*'.preg_quote($clave, '/').'[ \t]*=[ \t]*[^\s#]/m', (string) file_get_contents($archivo)) === 1;
    }

    protected function escribirEnv(string $clave, string $valor): void
    {
        $archivo = base_path('.env');
        if (! is_file($archivo)) {
            $this->pendientes[] = 'No existe el archivo .env: agregue '.$clave.'='.$valor;

            return;
        }

        $contenido = (string) file_get_contents($archivo);
        $eol = str_contains($contenido, "\r\n") ? "\r\n" : "\n";
        $linea = $clave.'='.$valor;
        // [^\r\n]* conserva el fin de línea CRLF de los .env creados en Windows
        $patron = '/^'.preg_quote($clave, '/').'=[^\r\n]*/m';

        if (preg_match($patron, $contenido)) {
            $contenido = preg_replace($patron, str_replace(['\\', '$'], ['\\\\', '\\$'], $linea), $contenido, 1);
        } else {
            $contenido = rtrim($contenido).$eol;
            if (! str_contains($contenido, '# SIGEDI · Sprint 6')) {
                $contenido .= $eol.'# SIGEDI · Sprint 6'.$eol;
            }
            $contenido .= $linea.$eol;
        }

        file_put_contents($archivo, $contenido);
    }
}
