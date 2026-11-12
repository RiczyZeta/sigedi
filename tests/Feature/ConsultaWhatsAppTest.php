<?php

namespace Tests\Feature;

use App\Models\Dispositivo;
use App\Models\Incidencia;
use App\Models\Role;
use App\Models\Ubicacion;
use App\Models\User;
use App\Services\WhatsApp\AsistenteWhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as SolicitudHttp;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * HU18 - Consultas por WhatsApp en lenguaje natural.
 * Gemini se simula con Http::fake(): las pruebas no dependen de internet ni consumen la cuota gratuita.
 */
class ConsultaWhatsAppTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    private AsistenteWhatsApp $asistente;

    private int $siguienteNumero = 900000001;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gemini' => ['key' => null, 'model' => 'gemini-prueba']]);
        Http::preventStrayRequests();   // si algo intenta salir a internet sin simulación, la prueba falla

        $this->asistente = app(AsistenteWhatsApp::class);
    }

    private function usuario(string $rol = Role::USUARIO, array $extra = []): User
    {
        return $this->crearUsuario($rol, $extra + ['whatsapp' => (string) $this->siguienteNumero++]);
    }

    private function escribir(User $usuario, string $texto): string
    {
        return $this->asistente->responder('51'.$usuario->whatsapp, $texto);
    }

    private function dispositivo(array $extra = []): Dispositivo
    {
        return Dispositivo::registrar($extra + [
            'tipo' => 'Computadora', 'marca' => 'Lenovo', 'modelo' => 'ThinkCentre M70', 'estado' => 'operativo',
            'ubicacion_id' => Ubicacion::firstOrCreate(['nombre' => 'Laboratorio 1'])->id,
        ]);
    }

    private function incidencia(Dispositivo $dispositivo, User $solicitante, string $codigo, array $extra = []): Incidencia
    {
        return Incidencia::create($extra + [
            'codigo' => $codigo, 'dispositivo_id' => $dispositivo->id, 'solicitante_id' => $solicitante->id,
            'categoria' => 'Hardware', 'descripcion' => 'No enciende desde esta mañana.',
            'impacto' => 'medio', 'urgencia' => 'media', 'prioridad' => 'media', 'estado' => 'registrada', 'canal' => 'web',
        ]);
    }

    private function respuestaDeGemini(array $contenido): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => json_encode($contenido)]]]]]];
    }

    // ------------------------------------------------------------ Dispositivos

    public function test_consulta_el_estado_de_un_dispositivo_por_su_codigo_incluso_en_minusculas(): void
    {
        $docente = $this->usuario();
        $this->dispositivo(['codigo_patrimonial' => 'PC-LAB1-05', 'estado' => 'en_mantenimiento']);

        foreach (['estado de DIS-0001', 'estado de dis 1', 'cómo está la pc-lab1-05'] as $mensaje) {
            $respuesta = $this->escribir($docente, $mensaje);

            $this->assertStringContainsString('DIS-0001', $respuesta, $mensaje);
            $this->assertStringContainsString('Computadora Lenovo ThinkCentre M70', $respuesta, $mensaje);
            $this->assertStringContainsString('Laboratorio 1', $respuesta, $mensaje);
            $this->assertStringContainsString('En mantenimiento', $respuesta, $mensaje);
        }
    }

    public function test_un_dispositivo_inexistente_se_informa_sin_inventar_datos(): void
    {
        $docente = $this->usuario();
        $this->dispositivo();

        $respuesta = $this->escribir($docente, 'estado de DIS-0099');

        $this->assertStringContainsString('No encontré ningún equipo con el código «DIS-0099»', $respuesta);
        $this->assertStringNotContainsString('Operativo', $respuesta);
    }

    // ------------------------------------------------------------ Incidencias

    public function test_el_solicitante_consulta_su_incidencia(): void
    {
        $docente = $this->usuario();
        $tecnico = $this->usuario(Role::TECNICO, ['name' => 'Pedro Técnico']);
        $this->incidencia($this->dispositivo(), $docente, 'INC-2026-001', [
            'tecnico_id' => $tecnico->id, 'estado' => 'asignada', 'prioridad' => 'alta',
        ]);

        $respuesta = $this->escribir($docente, 'cómo va mi ticket INC-2026-001');

        $this->assertStringContainsString('INC-2026-001', $respuesta);
        $this->assertStringContainsString('Asignada', $respuesta);
        $this->assertStringContainsString('Alta', $respuesta);
        $this->assertStringContainsString('Pedro Técnico', $respuesta);
    }

    public function test_el_solicitante_no_puede_consultar_una_incidencia_ajena(): void
    {
        $docente = $this->usuario();
        $otro = $this->usuario();
        $this->incidencia($this->dispositivo(), $otro, 'INC-2026-002', ['descripcion' => 'Falla confidencial del otro usuario.']);

        $respuesta = $this->escribir($docente, 'INC-2026-002');

        $this->assertStringContainsString('Solo puedes consultar las incidencias que registraste', $respuesta);
        $this->assertStringNotContainsString('Registrada', $respuesta);
    }

    public function test_el_tecnico_consulta_cualquier_incidencia_y_ve_la_solucion_si_esta_resuelta(): void
    {
        $tecnico = $this->usuario(Role::TECNICO);
        $this->incidencia($this->dispositivo(), $this->usuario(), 'INC-2026-003', [
            'estado' => 'resuelta', 'solucion' => 'Se reemplazó la fuente de poder.',
        ]);

        $respuesta = $this->escribir($tecnico, 'INC-2026-003');

        $this->assertStringContainsString('INC-2026-003', $respuesta);
        $this->assertStringContainsString('Resuelta', $respuesta);
        $this->assertStringContainsString('Se reemplazó la fuente de poder.', $respuesta);
    }

    public function test_una_incidencia_inexistente_se_informa(): void
    {
        $respuesta = $this->escribir($this->usuario(), 'INC-2026-999');

        $this->assertStringContainsString('No encontré la incidencia INC-2026-999', $respuesta);
    }

    public function test_mis_incidencias_lista_solo_las_abiertas_del_usuario(): void
    {
        $docente = $this->usuario();
        $otro = $this->usuario();
        $dispositivo = $this->dispositivo();
        $this->incidencia($dispositivo, $docente, 'INC-2026-010');
        $this->incidencia($dispositivo, $docente, 'INC-2026-011', ['prioridad' => 'critica']);
        $this->incidencia($dispositivo, $docente, 'INC-2026-012', ['estado' => 'cerrada']);
        $this->incidencia($dispositivo, $otro, 'INC-2026-013');

        $respuesta = $this->escribir($docente, 'mis incidencias');

        $this->assertStringContainsString('INC-2026-010', $respuesta);
        $this->assertStringContainsString('INC-2026-011', $respuesta);
        $this->assertStringNotContainsString('INC-2026-012', $respuesta);   // cerrada
        $this->assertStringNotContainsString('INC-2026-013', $respuesta);   // de otro usuario
        $this->assertLessThan(strpos($respuesta, 'INC-2026-010'), strpos($respuesta, 'INC-2026-011'));   // la crítica va primero
    }

    // ------------------------------------------------------------ Gemini

    public function test_gemini_interpreta_un_mensaje_en_lenguaje_natural_y_la_respuesta_usa_datos_de_sigedi(): void
    {
        config(['services.gemini.key' => 'clave-de-prueba']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->respuestaDeGemini([
            'intencion' => 'consultar_dispositivo', 'codigo_dispositivo' => 'DIS-0001',
            'codigo_incidencia' => null, 'descripcion' => null, 'categoria' => null,
        ]))]);
        $docente = $this->usuario();
        $this->dispositivo(['estado' => 'inoperativo']);

        $resultado = $this->asistente->procesar('51'.$docente->whatsapp, 'oye, cuéntame cómo anda la computadora del laboratorio');

        $this->assertSame('consultar_dispositivo', $resultado['intencion']);
        $this->assertSame('gemini', $resultado['interprete']);
        $this->assertStringContainsString('Estado: Inoperativo', $resultado['respuesta']);   // dato real de la base de datos

        Http::assertSent(fn (SolicitudHttp $s) => str_contains($s->url(), 'models/gemini-prueba:generateContent')
            && $s->hasHeader('x-goog-api-key', 'clave-de-prueba')
            && $s['generationConfig']['temperature'] === 0
            && $s['generationConfig']['responseMimeType'] === 'application/json');
    }

    public function test_si_gemini_propone_un_codigo_que_no_existe_no_se_inventa_el_estado(): void
    {
        config(['services.gemini.key' => 'clave-de-prueba']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->respuestaDeGemini([
            'intencion' => 'consultar_dispositivo', 'codigo_dispositivo' => 'DIS-0777',
        ]))]);
        $docente = $this->usuario();
        $this->dispositivo();

        $respuesta = $this->escribir($docente, 'oye, cuéntame cómo anda la computadora del laboratorio');

        $this->assertStringContainsString('No encontré ningún equipo con el código «DIS-0777»', $respuesta);
        $this->assertStringNotContainsString('Operativo', $respuesta);
    }

    public function test_si_gemini_no_responde_el_asistente_continua_con_las_reglas(): void
    {
        config(['services.gemini.key' => 'clave-de-prueba']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Cuota agotada']], 429)]);
        $docente = $this->usuario();
        $this->dispositivo();

        $resultado = $this->asistente->procesar('51'.$docente->whatsapp, 'la computadora DIS-0001 no enciende');

        $this->assertSame('reportar_incidencia', $resultado['intencion']);
        $this->assertSame('reglas', $resultado['interprete']);
        $this->assertStringContainsString('Voy a registrar este reporte', $resultado['respuesta']);
    }

    public function test_a_gemini_solo_se_envia_el_texto_del_mensaje(): void
    {
        config(['services.gemini.key' => 'clave-de-prueba']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->respuestaDeGemini(['intencion' => 'desconocida']))]);
        $docente = $this->usuario(extra: ['name' => 'Rosa Pérez Calle', 'whatsapp' => '987654321', 'email' => 'rosa@ina54.test']);

        $this->escribir($docente, 'cuéntame cómo anda mi equipo');

        Http::assertSent(function (SolicitudHttp $s) {
            $this->assertSame('cuéntame cómo anda mi equipo', $s['contents'][0]['parts'][0]['text']);
            foreach (['Rosa', 'Pérez', 'Calle', '987654321', 'rosa@ina54.test'] as $dato) {
                $this->assertStringNotContainsString($dato, $s->body());
            }

            return true;
        });
    }

    // ------------------------------------------------------------ No entendido

    public function test_un_mensaje_no_entendido_muestra_ejemplos_de_uso(): void
    {
        $respuesta = $this->escribir($this->usuario(), 'asdfgh');

        $this->assertStringContainsString('No entendí tu mensaje', $respuesta);
        $this->assertStringContainsString('estado de DIS-0012', $respuesta);
        $this->assertStringContainsString('mis incidencias', $respuesta);
    }
}
