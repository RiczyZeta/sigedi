<?php

namespace App\Services\WhatsApp;

use App\Models\Dispositivo;
use App\Models\Incidencia;

/**
 * HU18 - Interpretación del mensaje del usuario.
 *
 * Combina dos fuentes:
 *  1. Reglas locales (siempre se ejecutan): detectan códigos INC-AAAA-NNN, códigos de dispositivo
 *     (DIS-NNNN, también «dis 46», o el código patrimonial) y palabras clave.
 *  2. Gemini API (solo cuando las reglas no bastan): aporta intención, descripción y categoría.
 *
 * Los códigos que proponga cualquiera de las dos fuentes se VALIDAN contra la base de datos: si no existen
 * solo se conservan como «mencionados» para responder que no se encontraron. La IA no puede inventar datos.
 */
class Interprete
{
    public const CONFIRMAR = ['si', 'sii', 'ok', 'dale', 'claro', 'confirmo', 'confirmar', 'confirmado', 'correcto', 'yes', 'si confirmo', 'si, confirmo', 'si registralo', 'registralo'];

    public const CANCELAR = ['no', 'nop', 'cancelar', 'cancela', 'cancelalo', 'anular', 'anula', 'olvidalo', 'no gracias', 'no registrar'];

    private const MINIMO_DESCRIPCION = 10;

    public function __construct(private GeminiCliente $gemini) {}

    /**
     * Interpretación completa (reglas + Gemini + validación contra la base de datos).
     *
     * @return array{intencion:string, dispositivo:?Dispositivo, mencionado:?string, incidencia:?string, descripcion:?string, categoria:?string, interprete:string}
     */
    public function interpretar(string $texto): array
    {
        $reglas = self::reglas($texto);
        $intencion = $reglas['intencion'];
        $referencias = $reglas['referencias'];
        $incidencia = $reglas['incidencia'];
        $descripcion = $reglas['descripcion'];
        $categoria = $reglas['categoria'];
        $interprete = 'reglas';

        if ($this->reglasNoBastan($reglas)) {
            $ia = $this->gemini->interpretar($texto);

            if ($ia !== null) {
                $interprete = 'gemini';

                if ($intencion === 'desconocida' || in_array($intencion, ['consultar_dispositivo', 'consultar_incidencia'], true)) {
                    $intencion = $ia['intencion'];
                }
                if ($ia['codigo_dispositivo']) {
                    $referencias[] = $ia['codigo_dispositivo'];
                }
                $incidencia ??= self::normalizarIncidencia($ia['codigo_incidencia']);
                if ($ia['descripcion'] && mb_strlen($ia['descripcion']) >= self::MINIMO_DESCRIPCION) {
                    $descripcion = $ia['descripcion'];
                }
                $categoria = $ia['categoria'] ?? $categoria;
            }
        }

        [$dispositivo, $mencionado] = $this->resolverDispositivo($referencias);

        return [
            'intencion' => $intencion,
            'dispositivo' => $dispositivo,
            'mencionado' => $mencionado,
            'incidencia' => $incidencia,
            'descripcion' => $descripcion,
            'categoria' => $categoria,
            'interprete' => $interprete,
        ];
    }

    /**
     * Busca el dispositivo escrito en un texto, solo con reglas (se usa en medio del flujo de reporte).
     *
     * @return array{0:?Dispositivo, 1:?string} [dispositivo encontrado, código mencionado que no existe]
     */
    public function localizarDispositivo(string $texto): array
    {
        return $this->resolverDispositivo(self::referenciasDeDispositivo($texto));
    }

    /**
     * Interpretación solo con reglas locales; no consulta la base de datos ni Gemini.
     *
     * @return array{intencion:string, referencias:array<int,string>, incidencia:?string, descripcion:?string, categoria:string}
     */
    public static function reglas(string $texto): array
    {
        $plano = self::plano($texto);
        $referencias = self::referenciasDeDispositivo($texto);
        $incidencia = self::codigoIncidencia($texto);

        return [
            'intencion' => self::detectarIntencion($plano, $referencias !== [], $incidencia !== null),
            'referencias' => $referencias,
            'incidencia' => $incidencia,
            'descripcion' => self::limpiarDescripcion($texto),
            'categoria' => self::detectarCategoria($plano),
        ];
    }

    // ------------------------------------------------------------------ Reglas

    private static function detectarIntencion(string $plano, bool $hayDispositivo, bool $hayIncidencia): string
    {
        if (in_array($plano, self::CONFIRMAR, true)) {
            return 'confirmar';
        }
        if (in_array($plano, self::CANCELAR, true)) {
            return 'cancelar';
        }

        if (preg_match('/\bmis (incidencias|reportes|tickets|casos|solicitudes|fallas|pendientes)\b/', $plano)) {
            return 'mis_incidencias';
        }
        if ($hayIncidencia) {
            return 'consultar_incidencia';
        }
        if (preg_match('/\bmi (incidencia|ticket|reporte|caso|solicitud)\b/', $plano)) {
            return 'mis_incidencias';
        }

        if (preg_match(self::FALLA, $plano)) {
            return 'reportar_incidencia';
        }

        if ($hayDispositivo || preg_match('/\b(estado|como esta|como va|donde esta|ubicacion|ubicado|consultar|consulta|revisar|informacion|info|datos|situacion|en que estado)\b/', $plano)) {
            return 'consultar_dispositivo';
        }

        if (preg_match('/\b(ayuda|ayudame|que puedes hacer|que haces|como funciona|opciones|menu|comandos|help|instrucciones)\b/', $plano)) {
            return 'ayuda';
        }
        if (preg_match('/^(hola+|holi|buenas|buenos dias|buen dia|buenas tardes|buenas noches|hey|ey|que tal|saludos|hi)\b/', $plano)
            && str_word_count($plano) <= 5) {
            return 'saludo';
        }

        return 'desconocida';
    }

    /** Palabras y frases que indican una falla (ya sin tildes). */
    private const FALLA = '/\b(no (imprime|enciende|prende|funciona|funcionan|sirve|abre|carga|arranca|inicia|responde|conecta|reconoce|detecta|lee|da)|se (malogro|malogra|congela|cuelga|apaga|reinicia|trabo|traba|cayo|quemo)|malograd[oa]|averiad[oa]|danad[oa]|rot[oa]|quemad[oa]|lent[oa]|sin (internet|senal|energia|luz|sonido|imagen)|pantalla (azul|negra|rota|en blanco)|falla|fallas|fallo|fallando|problema|problemas|averia|error|reportar|reportarte|quiero reportar|necesito reportar)\b/';

    private static function detectarCategoria(string $plano): string
    {
        return match (true) {
            (bool) preg_match('/\b(impresora|imprime|imprimir|toner|tinta|cartucho|atasco)\b/', $plano) => 'Impresión',
            (bool) preg_match('/\b(internet|wifi|wi-fi|red|router|senal|conecta|conexion|cable de red)\b/', $plano) => 'Red e Internet',
            (bool) preg_match('/\b(mouse|raton|teclado|monitor|parlante|parlantes|audifonos?|camara|microfono|usb)\b/', $plano) => 'Periféricos',
            (bool) preg_match('/\b(programa|windows|office|word|excel|virus|sistema operativo|pantalla azul|instalar|instalacion|software|lenta|lento|actualizacion|contrasena)\b/', $plano) => 'Software',
            (bool) preg_match('/\b(enciende|prende|apaga|placa|fuente|disco|memoria|ram|bateria|cargador|ventilador|pantalla|quemo|quemado)\b/', $plano) => 'Hardware',
            default => 'Otro',
        };
    }

    /** Minúsculas, sin tildes ni signos: «¿Cuál es el estado de DIS-0001?» => «cual es el estado de dis-0001». */
    public static function plano(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $texto = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        ]);
        $texto = preg_replace('/[^a-z0-9\-\s]/u', ' ', $texto);

        return trim(preg_replace('/\s+/', ' ', $texto));
    }

    /** INC-2026-7, «inc 2026 007» => INC-2026-007. */
    public static function codigoIncidencia(string $texto): ?string
    {
        return self::normalizarIncidencia($texto);
    }

    private static function normalizarIncidencia(?string $texto): ?string
    {
        if ($texto !== null && preg_match('/\binc[\s\-_]*(\d{4})[\s\-_]*0*(\d{1,4})\b/i', $texto, $m)) {
            return sprintf('INC-%s-%03d', $m[1], (int) $m[2]);
        }

        return null;
    }

    /**
     * Códigos de dispositivo escritos en el texto, en orden de confianza:
     * primero el código interno (DIS-NNNN, también «dis 46») y luego los que parecen códigos patrimoniales.
     *
     * @return array<int,string>
     */
    public static function referenciasDeDispositivo(string $texto): array
    {
        $referencias = [];

        if ($interno = Dispositivo::normalizarCodigoInterno($texto)) {
            $referencias[] = $interno;
        }

        // Código patrimonial: empieza con letra, tiene guion y al menos un número (PC-LAB1-05, IMP-010).
        if (preg_match_all('/\b[a-z][a-z0-9]{0,7}(?:-[a-z0-9]{1,12}){1,4}\b/i', $texto, $coincidencias)) {
            foreach ($coincidencias[0] as $candidato) {
                if (preg_match('/^(inc|dis)-/i', $candidato) || ! preg_match('/\d/', $candidato)) {
                    continue;
                }
                $referencias[] = $candidato;
            }
        }

        return array_values(array_unique($referencias));
    }

    /** Descripción de la falla: el mensaje sin códigos ni muletillas iniciales. */
    public static function limpiarDescripcion(string $texto): ?string
    {
        $limpio = preg_replace('/\binc[\s\-_]*\d{4}[\s\-_]*\d{1,4}\b/i', ' ', $texto);
        $limpio = preg_replace('/\bdis[\s\-_]*0*\d{1,6}\b/i', ' ', $limpio);
        foreach (self::referenciasDeDispositivo($texto) as $referencia) {
            $limpio = str_ireplace($referencia, ' ', $limpio);
        }
        $limpio = preg_replace('/^\s*(hola+|buenas(\s+(tardes|noches))?|buenos\s+d[ií]as)[\s,!.]*/iu', '', $limpio);
        $limpio = preg_replace('/^\s*(quiero|necesito|deseo|quisiera)?\s*reportar\s*(una\s*)?/iu', '', $limpio);
        $limpio = preg_replace('/\s+([:;,.])/u', '$1', $limpio);
        $limpio = preg_replace('/\s+/u', ' ', $limpio);
        $limpio = trim($limpio, " \t\n\r:;,.-");

        return $limpio === '' ? null : $limpio;
    }

    // ------------------------------------------------------------------ Validación contra la base de datos

    /** @param array<int,string> $referencias */
    private function resolverDispositivo(array $referencias): array
    {
        foreach ($referencias as $referencia) {
            if ($dispositivo = $this->buscarDispositivo($referencia)) {
                return [$dispositivo, null];
            }
        }

        return [null, $referencias[0] ?? null];
    }

    /** Busca por código interno (DIS-NNNN) o por código patrimonial, sin distinguir mayúsculas. */
    public function buscarDispositivo(string $referencia): ?Dispositivo
    {
        $interno = Dispositivo::normalizarCodigoInterno($referencia);

        if ($interno && ($dispositivo = Dispositivo::with('ubicacion')->where('codigo', $interno)->first())) {
            return $dispositivo;
        }

        return Dispositivo::with('ubicacion')
            ->whereRaw('LOWER(codigo_patrimonial) = ?', [mb_strtolower(trim($referencia))])
            ->first();
    }

    /** ¿Hace falta consultar a Gemini? Solo cuando las reglas no resolvieron el mensaje por sí solas. */
    private function reglasNoBastan(array $reglas): bool
    {
        return match ($reglas['intencion']) {
            'desconocida', 'reportar_incidencia' => true,
            'consultar_dispositivo' => $reglas['referencias'] === [],
            'consultar_incidencia' => $reglas['incidencia'] === null,
            default => false,
        };
    }
}
