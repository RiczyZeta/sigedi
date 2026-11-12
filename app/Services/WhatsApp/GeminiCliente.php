<?php

namespace App\Services\WhatsApp;

use App\Models\Incidencia;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * HU18 - Cliente de Gemini API (Google AI Studio, capa gratuita).
 *
 * Solo sirve para INTERPRETAR el mensaje (qué quiere el usuario y a qué código se refiere). Nunca redacta la
 * respuesta: ésta se arma siempre con datos de MySQL (RNF08, riesgo R03).
 *
 * Privacidad y límites (riesgos R06 y R08): al modelo se envía únicamente el texto del mensaje, recortado a
 * 1000 caracteres, sin el nombre ni el número de teléfono del usuario; la espera máxima es de 6 segundos.
 *
 * Si Gemini no está configurado, no tiene cuota o no responde, devuelve null y el asistente continúa con las reglas.
 */
class GeminiCliente
{
    public const LIMITE_CARACTERES = 1000;

    public const ESPERA_SEGUNDOS = 6;

    /** Intenciones que se le permite devolver al modelo. */
    public const INTENCIONES = [
        'saludo', 'ayuda', 'consultar_dispositivo', 'consultar_incidencia',
        'mis_incidencias', 'reportar_incidencia', 'desconocida',
    ];

    private const INSTRUCCION = <<<'TXT'
Eres el clasificador de mensajes del asistente de soporte técnico de un colegio peruano (I.E. INA 54). Recibes un mensaje de WhatsApp en español y devuelves SOLO un JSON con estos campos:
- intencion: saludo, ayuda, consultar_dispositivo, consultar_incidencia, mis_incidencias, reportar_incidencia o desconocida.
- codigo_dispositivo: el código del equipo que el usuario escribió (formato DIS-NNNN, por ejemplo «dis 12» => DIS-0012, o un código patrimonial como PC-LAB1-05). Si no escribió ninguno, null.
- codigo_incidencia: el código de incidencia escrito (formato INC-AAAA-NNN). Si no escribió ninguno, null.
- descripcion: si quiere reportar una falla, una frase corta con el problema, sin el código del equipo. Si no, null.
- categoria: si reporta una falla, una de Hardware, Software, Red e Internet, Impresión, Periféricos u Otro. Si no, null.
Reglas: no inventes códigos; si el mensaje no trae un código devuelve null. No respondas al usuario ni agregues texto fuera del JSON.
TXT;

    public function configurado(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /**
     * @return array{intencion:string, codigo_dispositivo:?string, codigo_incidencia:?string, descripcion:?string, categoria:?string}|null
     */
    public function interpretar(string $texto): ?array
    {
        if (! $this->configurado()) {
            return null;
        }

        $texto = mb_substr(trim($texto), 0, self::LIMITE_CARACTERES);
        if ($texto === '') {
            return null;
        }

        $modelo = trim((string) config('services.gemini.model')) ?: 'gemini-flash-latest';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent";

        try {
            $respuesta = Http::withHeaders(['x-goog-api-key' => (string) config('services.gemini.key')])
                ->acceptJson()
                ->timeout(self::ESPERA_SEGUNDOS)
                ->post($url, [
                    'systemInstruction' => ['parts' => [['text' => self::INSTRUCCION]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $texto]]]],
                    'generationConfig' => [
                        'temperature' => 0,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => $this->esquema(),
                    ],
                ]);
        } catch (Throwable $e) {
            Log::warning('Gemini: sin respuesta, se usan las reglas locales.', ['error' => $e->getMessage()]);

            return null;
        }

        if ($respuesta->failed()) {
            Log::warning('Gemini: respuesta con error, se usan las reglas locales.', [
                'estado' => $respuesta->status(),
                'error' => $respuesta->json('error.message'),
            ]);

            return null;
        }

        $datos = json_decode((string) $respuesta->json('candidates.0.content.parts.0.text'), true);

        if (! is_array($datos) || ! in_array($datos['intencion'] ?? null, self::INTENCIONES, true)) {
            Log::warning('Gemini: la respuesta no tiene el formato esperado.');

            return null;
        }

        $texto = fn ($valor) => is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
        $categoria = $texto($datos['categoria'] ?? null);

        return [
            'intencion' => $datos['intencion'],
            'codigo_dispositivo' => $texto($datos['codigo_dispositivo'] ?? null),
            'codigo_incidencia' => $texto($datos['codigo_incidencia'] ?? null),
            'descripcion' => $texto($datos['descripcion'] ?? null),
            'categoria' => in_array($categoria, Incidencia::CATEGORIAS, true) ? $categoria : null,
        ];
    }

    /** Esquema de la salida estructurada (los tipos van en mayúsculas, como lo exige la API). */
    private function esquema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'intencion' => ['type' => 'STRING', 'enum' => self::INTENCIONES],
                'codigo_dispositivo' => ['type' => 'STRING', 'nullable' => true],
                'codigo_incidencia' => ['type' => 'STRING', 'nullable' => true],
                'descripcion' => ['type' => 'STRING', 'nullable' => true],
                'categoria' => ['type' => 'STRING', 'nullable' => true],   // se valida contra Incidencia::CATEGORIAS
            ],
            'required' => ['intencion'],
        ];
    }
}
