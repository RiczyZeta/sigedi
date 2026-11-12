<?php

namespace App\Support\Sprint6;

/**
 * Motor de coincidencias de la base de conocimiento (HU21).
 *
 * Compara la consulta del usuario con las palabras clave y la redacción de
 * cada pregunta frecuente. No usa IA ni servicios externos: si no encuentra
 * una coincidencia suficiente devuelve una lista vacía y el asistente no
 * inventa una respuesta (RNF08).
 *
 * Es PHP puro (sin Laravel) para poder probarlo de forma aislada.
 */
final class MotorPreguntas
{
    /** Palabras que no aportan significado a la búsqueda. */
    private const VACIAS = [
        'a', 'al', 'algo', 'algun', 'alguna', 'alguno', 'ahi', 'ahora', 'aca', 'alli', 'ante', 'aqui', 'asi', 'aun',
        'anda', 'aunque', 'ayer', 'ayuda', 'ayudar', 'ayudame', 'ayudeme', 'bien', 'buen', 'buena', 'buenas', 'bueno',
        'buenos', 'cada', 'casi', 'como', 'con', 'consulta', 'contra', 'creo', 'cual', 'cuales', 'cuando', 'de', 'debo',
        'deberia', 'del', 'desde', 'dia', 'dias', 'donde', 'dos', 'el', 'ella', 'ellas', 'ello', 'ellos', 'en',
        'entonces', 'entre', 'era', 'eres', 'es', 'esa', 'esas', 'ese', 'eso', 'esos', 'esta', 'estaba', 'estan',
        'estar', 'estas', 'este', 'esto', 'estos', 'estoy', 'estimado', 'estimada', 'favor', 'fue', 'funciona',
        'funcionan', 'funcionando', 'gracias',
        'ha', 'hace', 'hacer', 'hacerlo', 'hago', 'han', 'hasta', 'hay', 'hola', 'hoy', 'la', 'las', 'le', 'les',
        'lo', 'los', 'mas', 'me', 'mi', 'mio', 'mis', 'mucho', 'muy', 'nada', 'necesito', 'ni', 'no', 'noche',
        'noches', 'nos', 'nosotros', 'nuestra', 'nuestro', 'o', 'ok', 'oki', 'okey', 'otra', 'otro', 'para',
        'parece', 'pero', 'poco', 'por', 'porfa', 'porfavor', 'porque', 'pregunta', 'profe', 'profesor', 'profesora',
        'pues', 'puede', 'pueden', 'puedo', 'que', 'quien', 'quiere', 'quiero', 'quisiera', 'sabe', 'saber', 'sale',
        'salio', 'saludos', 'se', 'sea', 'senor', 'senora', 'senorita', 'ser', 'si', 'sin', 'sirve', 'sobre', 'solo',
        'son', 'su', 'sus', 'tal', 'tambien',
        'tarde', 'tardes', 'te', 'tengo', 'tiene', 'tienen', 'toda', 'todas', 'todo', 'todos', 'tu', 'tus', 'un',
        'una', 'uno', 'unos', 'usted', 'ustedes', 'va', 'vez', 'y', 'ya', 'yo',
    ];

    /** @var array<string, true>|null */
    private static ?array $vacias = null;

    public static function normalizar(string $texto): string
    {
        return Catalogo::clave($texto);
    }

    public static function esVacia(string $palabra): bool
    {
        self::$vacias ??= array_fill_keys(self::VACIAS, true);

        return isset(self::$vacias[$palabra]);
    }

    /** Singular simple: «impresoras» → «impresora», «parlantes» → «parlante». */
    public static function singular(string $palabra): string
    {
        $n = strlen($palabra);
        if ($n > 4 && str_ends_with($palabra, 's') && ! str_ends_with($palabra, 'ss')) {
            return substr($palabra, 0, -1);
        }

        return $palabra;
    }

    /** @return list<string> Palabras significativas de un texto. */
    public static function tokens(string $texto): array
    {
        $resultado = [];
        foreach (explode(' ', self::normalizar($texto)) as $palabra) {
            if ($palabra === '' || strlen($palabra) < 2 || ctype_digit($palabra) || self::esVacia($palabra)) {
                continue;
            }
            $s = self::singular($palabra);
            if (self::esVacia($s)) {
                continue;
            }
            $resultado[] = $s;
        }

        return array_values(array_unique($resultado));
    }

    /** Dos palabras coinciden si son iguales o comparten un prefijo largo («imprime» / «imprimir»). */
    public static function coinciden(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }

        $la = strlen($a);
        $lb = strlen($b);
        $min = min($la, $lb);
        if ($min < 4) {
            return false;
        }

        $prefijo = 0;
        while ($prefijo < $min && $a[$prefijo] === $b[$prefijo]) {
            $prefijo++;
        }

        // Si una palabra es prefijo de la otra basta con 4 letras; si solo comparten
        // el inicio se exigen 5. En ambos casos el prefijo debe cubrir el 70 %.
        $minimo = $prefijo === $min ? 4 : 5;

        return $prefijo >= $minimo && $prefijo / max($la, $lb) >= 0.7;
    }

    /**
     * Frases clave separadas por comas, punto y coma o saltos de línea.
     *
     * @return list<list<string>>
     */
    public static function frases(?string $palabrasClave): array
    {
        $resultado = [];
        foreach (preg_split('/[,;\n]+/', (string) $palabrasClave) ?: [] as $frase) {
            $palabras = self::tokens($frase);
            if ($palabras !== []) {
                $resultado[] = $palabras;
            }
        }

        return $resultado;
    }

    /**
     * Ordena las preguntas por afinidad con la consulta.
     *
     * @param  iterable<array{id:int|string, pregunta:string, palabras_clave:?string}>  $preguntas
     * @return list<array{id:int|string, claves:int, cobertura:float, puntaje:float}>
     */
    public static function clasificar(string $consulta, iterable $preguntas): array
    {
        $q = self::tokens($consulta);
        if ($q === []) {
            return [];
        }

        $resultados = [];
        foreach ($preguntas as $p) {
            $frases = self::frases($p['palabras_clave'] ?? '');
            $redaccion = self::tokens((string) ($p['pregunta'] ?? ''));
            if ($frases === []) {
                $frases = array_map(fn (string $t) => [$t], $redaccion);
            }

            $porClave = [];
            $frasesCompuestas = 0;
            foreach ($frases as $frase) {
                $indices = [];
                foreach ($frase as $palabra) {
                    $encontrada = null;
                    foreach ($q as $i => $t) {
                        if (self::coinciden($t, $palabra)) {
                            $encontrada = $i;
                            break;
                        }
                    }
                    if ($encontrada === null) {
                        $indices = [];
                        break;
                    }
                    $indices[] = $encontrada;
                }
                if ($indices === []) {
                    continue;
                }
                foreach ($indices as $i) {
                    $porClave[$i] = true;
                }
                if (count($frase) > 1) {
                    $frasesCompuestas++;
                }
            }

            if ($porClave === []) {
                continue;
            }

            $cubiertos = $porClave;
            foreach ($q as $i => $t) {
                if (isset($cubiertos[$i])) {
                    continue;
                }
                foreach ($redaccion as $r) {
                    if (self::coinciden($t, $r)) {
                        $cubiertos[$i] = true;
                        break;
                    }
                }
            }

            $claves = count($porClave) + $frasesCompuestas;
            $cobertura = count($cubiertos) / count($q);

            $resultados[] = [
                'id' => $p['id'],
                'claves' => $claves,
                'cobertura' => round($cobertura, 3),
                'puntaje' => round($claves + $cobertura, 3),
            ];
        }

        usort($resultados, fn (array $a, array $b) => [$b['puntaje'], $b['cobertura'], $a['id']] <=> [$a['puntaje'], $a['cobertura'], $b['id']]);

        return $resultados;
    }

    /** Una coincidencia es suficiente si cubre dos palabras clave o la mitad de la consulta. */
    public static function aceptable(array $resultado, float $umbral = 0.5): bool
    {
        return $resultado['claves'] >= 2 || ($resultado['claves'] >= 1 && $resultado['cobertura'] >= $umbral);
    }

    /** ¿El texto contiene un código DIS-NNNN o INC-AAAA-NNN? (lo atiende el flujo del Sprint 5). */
    public static function contieneCodigo(string $texto): bool
    {
        return (bool) preg_match('/\b(?:dis|inc)[\s\-_]*\d/i', $texto);
    }

    /** ¿Pide el listado de preguntas frecuentes? */
    public static function pideListado(string $texto): bool
    {
        $k = self::normalizar($texto);

        return in_array($k, ['faq', 'faqs', 'preguntas frecuentes', 'pregunta frecuente', 'ver preguntas frecuentes', 'preguntas', 'dudas frecuentes'], true);
    }

    /** Número pedido con «faq 3» o «pregunta 3». */
    public static function numeroPedido(string $texto): ?int
    {
        if (preg_match('/^(?:faq|pregunta|preg)\s*#?\s*(\d{1,5})$/', self::normalizar($texto), $m)) {
            return (int) $m[1];
        }

        return null;
    }
}
