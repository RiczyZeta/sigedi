<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Services\WhatsApp\AsistenteWhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * HU19 - Solo los números registrados y activos pueden usar el asistente.
 */
class AccesoAsistenteTest extends TestCase
{
    use RefreshDatabase, CreaUsuarios;

    private AsistenteWhatsApp $asistente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->asistente = app(AsistenteWhatsApp::class);
    }

    public function test_un_numero_registrado_y_activo_recibe_el_saludo_con_su_nombre(): void
    {
        $this->crearUsuario(Role::USUARIO, ['name' => 'Franklin Riofrio', 'whatsapp' => '907452060', 'activo' => true]);

        $respuesta = $this->asistente->responder('51907452060', 'Hola');

        $this->assertStringContainsString('Hola, Franklin', $respuesta);
        $this->assertStringNotContainsString('Acceso restringido', $respuesta);
    }

    public function test_un_numero_no_registrado_recibe_acceso_restringido(): void
    {
        $this->crearUsuario(Role::USUARIO, ['whatsapp' => '907452060', 'activo' => true]);

        $respuesta = $this->asistente->responder('51911111111', '¿Cuál es el estado de DIS-0001?');

        $this->assertSame(AsistenteWhatsApp::MENSAJE_RESTRINGIDO, $respuesta);
        $this->assertStringNotContainsString('DIS-0001', $respuesta);
    }

    public function test_un_usuario_desactivado_recibe_acceso_restringido(): void
    {
        $this->crearUsuario(Role::USUARIO, ['whatsapp' => '907452060', 'activo' => false]);

        $this->assertSame(AsistenteWhatsApp::MENSAJE_RESTRINGIDO, $this->asistente->responder('51907452060', 'Hola'));
    }

    public function test_el_numero_se_reconoce_aunque_este_registrado_con_otro_formato(): void
    {
        $usuario = $this->crearUsuario(Role::USUARIO, ['whatsapp' => '+51 907 452 060', 'activo' => true]);

        $this->assertTrue($usuario->is($this->asistente->identificarRemitente('51907452060')));
        $this->assertNull($this->asistente->identificarRemitente('123'));
    }

    public function test_un_mensaje_que_no_es_de_texto_recibe_la_indicacion_de_escribir(): void
    {
        $this->crearUsuario(Role::USUARIO, ['whatsapp' => '907452060', 'activo' => true]);

        $this->assertSame(AsistenteWhatsApp::MENSAJE_SOLO_TEXTO, $this->asistente->responder('51907452060', null));
    }
}
