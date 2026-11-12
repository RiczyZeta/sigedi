<?php

namespace Tests\Feature;

use App\Models\Dispositivo;
use App\Models\Incidencia;
use App\Models\Role;
use App\Models\Ubicacion;
use App\Models\WhatsappConversacion;
use App\Services\WhatsApp\AsistenteWhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * HU18 / OE5 - Medición del asistente con 20 preguntas controladas (Tabla 52).
 * Se mide SOLO con las reglas locales (sin Gemini), el escenario más desfavorable.
 * Meta del indicador: al menos 80 % de respuestas correctas.
 */
class PreguntasControladasAsistenteTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    public function test_el_asistente_responde_correctamente_al_menos_el_80_por_ciento_de_las_20_preguntas(): void
    {
        config(['services.gemini' => ['key' => null, 'model' => 'gemini-prueba']]);
        Http::preventStrayRequests();

        $docente = $this->crearUsuario(Role::USUARIO, ['whatsapp' => '907452060']);
        $laboratorio = Ubicacion::create(['nombre' => 'Laboratorio 1']);
        $uno = Dispositivo::registrar([
            'codigo_patrimonial' => 'PC-LAB1-05', 'tipo' => 'Computadora', 'marca' => 'Lenovo', 'modelo' => 'M70',
            'estado' => 'operativo', 'ubicacion_id' => $laboratorio->id,
        ]);
        Dispositivo::registrar(['tipo' => 'Impresora', 'marca' => 'Epson', 'modelo' => 'L3250', 'estado' => 'operativo', 'ubicacion_id' => $laboratorio->id]);
        Incidencia::create([
            'codigo' => 'INC-2026-001', 'dispositivo_id' => $uno->id, 'solicitante_id' => $docente->id,
            'categoria' => 'Hardware', 'descripcion' => 'No enciende desde esta mañana.',
            'impacto' => 'medio', 'urgencia' => 'media', 'prioridad' => 'media', 'estado' => 'registrada', 'canal' => 'web',
        ]);

        // [pregunta, intención esperada, texto que debe contener la respuesta]
        $preguntas = [
            ['hola', 'saludo', 'Hola,'],
            ['ayuda', 'ayuda', 'Puedo ayudarte'],
            ['buenas tardes', 'saludo', 'Hola,'],
            ['¿qué puedes hacer?', 'ayuda', 'Puedo ayudarte'],
            ['¿Cuál es el estado de DIS-0001?', 'consultar_dispositivo', 'DIS-0001'],
            ['estado de dis 1', 'consultar_dispositivo', 'DIS-0001'],
            ['cómo está la pc-lab1-05', 'consultar_dispositivo', 'DIS-0001'],
            ['dónde está DIS-0002', 'consultar_dispositivo', 'Laboratorio 1'],
            ['consultar DIS-0002', 'consultar_dispositivo', 'DIS-0002'],
            ['estado de DIS-0099', 'consultar_dispositivo', 'No encontré'],
            ['estado del equipo', 'consultar_dispositivo', 'Indícame el código'],
            ['INC-2026-001', 'consultar_incidencia', 'INC-2026-001'],
            ['cómo va mi ticket INC-2026-001', 'consultar_incidencia', 'Registrada'],
            ['INC-2026-999', 'consultar_incidencia', 'No encontré la incidencia'],
            ['mis incidencias', 'mis_incidencias', 'INC-2026-001'],
            ['quiero ver mis reportes', 'mis_incidencias', 'INC-2026-001'],
            ['la impresora DIS-0002 no imprime nada desde ayer', 'reportar_incidencia', 'Voy a registrar este reporte'],
            ['reportar falla en DIS-0001: pantalla azul al iniciar', 'reportar_incidencia', 'Voy a registrar este reporte'],
            ['mi computadora no enciende', 'reportar_incidencia', '¿Cuál es el código del equipo?'],
            ['asdfgh', 'desconocida', 'No entendí tu mensaje'],
        ];

        $asistente = app(AsistenteWhatsApp::class);
        $incorrectas = [];

        foreach ($preguntas as [$mensaje, $intencionEsperada, $contenido]) {
            WhatsappConversacion::query()->delete();   // cada pregunta es independiente (sin reporte pendiente)

            $resultado = $asistente->procesar('51907452060', $mensaje);

            if ($resultado['intencion'] !== $intencionEsperada || ! str_contains($resultado['respuesta'], $contenido)) {
                $incorrectas[] = "«{$mensaje}» => {$resultado['intencion']}";
            }
        }

        $correctas = count($preguntas) - count($incorrectas);

        $this->assertGreaterThanOrEqual(
            0.8,
            $correctas / count($preguntas),
            "Solo {$correctas} de ".count($preguntas).' respuestas correctas. Fallaron: '.implode(' | ', $incorrectas)
        );
        $this->assertSame(0, Incidencia::where('canal', 'whatsapp')->count(), 'Ninguna pregunta debe registrar incidencias sin confirmación.');
    }
}
