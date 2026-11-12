<?php

namespace App\Services\Sprint6;

use App\Models\PreguntaFrecuente;
use App\Support\Sprint6\MotorPreguntas;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * HU21 · Respuestas del asistente a preguntas frecuentes de soporte básico.
 *
 * Criterio de aceptación: «Las respuestas de preguntas frecuentes provienen de
 * la base de conocimiento administrada en el sistema». Si no hay una
 * coincidencia suficiente devuelve null y el asistente sigue con su flujo
 * normal, sin inventar información (RNF08 y riesgo R03).
 *
 * Uso desde el AsistenteWhatsApp del Sprint 5:
 *
 *     $faq = app(\App\Services\Sprint6\BaseConocimiento::class)->responder($texto);
 *     if ($faq !== null) {
 *         return $faq;   // texto listo para enviar por WhatsApp
 *     }
 */
class BaseConocimiento
{
    /** Respuesta lista para WhatsApp o null si el mensaje no corresponde a una pregunta frecuente. */
    public function responder(string $texto): ?string
    {
        return $this->intentarResponder($texto)['texto'] ?? null;
    }

    /**
     * @return array{tipo:string, texto:string, pregunta:?PreguntaFrecuente, puntaje:?float}|null
     */
    public function intentarResponder(string $texto, bool $registrarConsulta = true): ?array
    {
        $texto = trim($texto);
        if ($texto === '' || mb_strlen($texto) > 1000 || ! EsquemaSigedi::tabla('preguntas_frecuentes')) {
            return null;
        }

        // Los mensajes con un código DIS-NNNN o INC-AAAA-NNN los atiende el flujo del Sprint 5
        if (MotorPreguntas::contieneCodigo($texto)) {
            return null;
        }

        if (MotorPreguntas::pideListado($texto)) {
            $listado = $this->listado();

            return $listado === null ? null : ['tipo' => 'listado', 'texto' => $listado, 'pregunta' => null, 'puntaje' => null];
        }

        $numero = MotorPreguntas::numeroPedido($texto);
        if ($numero !== null) {
            $pregunta = PreguntaFrecuente::query()->activas()->find($numero);
            if (! $pregunta) {
                return ['tipo' => 'no_encontrada', 'texto' => 'No encontré la pregunta frecuente n.° '.$numero.'. Escribe *faq* para ver la lista.', 'pregunta' => null, 'puntaje' => null];
            }
            if ($registrarConsulta) {
                $this->registrarConsulta($pregunta);
            }

            return ['tipo' => 'respuesta', 'texto' => $this->formatear($pregunta), 'pregunta' => $pregunta, 'puntaje' => null];
        }

        $coincidencias = $this->buscar($texto, 2);
        $mejor = $coincidencias->first();
        if (! $mejor || ! $mejor['aceptable']) {
            return null;
        }

        $alternativa = $coincidencias->get(1);
        if ($alternativa && (! $alternativa['aceptable'] || $alternativa['puntaje'] < $mejor['puntaje'] * 0.75)) {
            $alternativa = null;
        }

        if ($registrarConsulta) {
            $this->registrarConsulta($mejor['pregunta']);
        }

        return [
            'tipo' => 'respuesta',
            'texto' => $this->formatear($mejor['pregunta'], $alternativa['pregunta'] ?? null),
            'pregunta' => $mejor['pregunta'],
            'puntaje' => $mejor['puntaje'],
        ];
    }

    /**
     * @return Collection<int, array{pregunta:PreguntaFrecuente, puntaje:float, cobertura:float, claves:int, aceptable:bool}>
     */
    public function buscar(string $texto, int $limite = 5): Collection
    {
        if (! EsquemaSigedi::tabla('preguntas_frecuentes')) {
            return collect();
        }

        $preguntas = PreguntaFrecuente::query()->activas()->orderBy('id')->get()->keyBy('id');
        $umbral = (float) config('sigedi.faq.umbral', 0.5);

        $datos = $preguntas->map(fn (PreguntaFrecuente $p) => [
            'id' => $p->id,
            'pregunta' => $p->pregunta,
            'palabras_clave' => $p->palabras_clave,
        ])->values()->all();

        return collect(MotorPreguntas::clasificar($texto, $datos))
            ->take($limite)
            ->map(fn (array $r) => [
                'pregunta' => $preguntas->get($r['id']),
                'puntaje' => $r['puntaje'],
                'cobertura' => $r['cobertura'],
                'claves' => $r['claves'],
                'aceptable' => MotorPreguntas::aceptable($r, $umbral),
            ])
            ->values();
    }

    public function listado(int $maximo = 15): ?string
    {
        $preguntas = PreguntaFrecuente::query()->activas()
            ->orderByDesc('consultas')->orderBy('id')
            ->limit($maximo)->get(['id', 'pregunta']);

        if ($preguntas->isEmpty()) {
            return null;
        }

        $lineas = ['📚 *Preguntas frecuentes de soporte*'];
        foreach ($preguntas->sortBy('id') as $p) {
            $lineas[] = '*'.$p->id.'.* '.$p->pregunta;
        }
        $lineas[] = '';
        $lineas[] = 'Escribe *faq* y el número, por ejemplo: *faq '.$preguntas->sortBy('id')->first()->id.'*.';

        return implode("\n", $lineas);
    }

    public function formatear(PreguntaFrecuente $pregunta, ?PreguntaFrecuente $alternativa = null): string
    {
        $texto = '📘 *'.$pregunta->pregunta."*\n\n".trim($pregunta->respuesta);

        if ($alternativa) {
            $texto .= "\n\nTambién puede servirte: «".$alternativa->pregunta.'» (escribe *faq '.$alternativa->id.'*).';
        }

        if (! str_contains(mb_strtoupper($pregunta->respuesta), 'DIS-')) {
            $texto .= "\n\nSi la falla continúa, repórtala con el código del equipo, por ejemplo: «la impresora DIS-0012 no imprime».";
        }

        return $texto."\n_Respuesta de la base de conocimiento del área de Cómputo/TI._";
    }

    protected function registrarConsulta(PreguntaFrecuente $pregunta): void
    {
        DB::table('preguntas_frecuentes')
            ->where('id', $pregunta->id)
            ->update([
                'consultas' => DB::raw('consultas + 1'),
                'ultima_consulta_at' => now(),
            ]);
    }
}
