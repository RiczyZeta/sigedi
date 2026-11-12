<?php

namespace Tests\Unit\Sprint6;

use App\Support\Sprint6\Catalogo;
use App\Support\Sprint6\MotorPreguntas;
use PHPUnit\Framework\TestCase;

/**
 * Pruebas unitarias del motor de coincidencias de la base de conocimiento (HU21)
 * y de la clasificación de estados (sin base de datos).
 */
class MotorPreguntasTest extends TestCase
{
    private function preguntas(): array
    {
        return [
            ['id' => 1, 'pregunta' => '¿Qué hago si la impresora no imprime?', 'palabras_clave' => 'impresora, imprime, imprimir, papel, atasco'],
            ['id' => 2, 'pregunta' => '¿Qué hago si no tengo internet o el Wi-Fi no conecta?', 'palabras_clave' => 'internet, wifi, wi fi, red, conexion, conecta'],
            ['id' => 3, 'pregunta' => '¿Qué hago si el proyector no muestra imagen?', 'palabras_clave' => 'proyector, hdmi, imagen'],
        ];
    }

    public function test_normaliza_tildes_mayusculas_y_signos(): void
    {
        $this->assertSame('que hago si la impresora no imprime', MotorPreguntas::normalizar('¿Qué hago si la IMPRESORA no imprime?'));
        $this->assertSame(['impresora', 'imprime'], MotorPreguntas::tokens('Mi impresora no imprime'));
    }

    public function test_relaciona_variantes_de_una_misma_palabra(): void
    {
        $this->assertTrue(MotorPreguntas::coinciden('imprime', 'imprimir'));
        $this->assertTrue(MotorPreguntas::coinciden('prende', 'prender'));
        $this->assertFalse(MotorPreguntas::coinciden('carga', 'cargador'));
        $this->assertFalse(MotorPreguntas::coinciden('contrasena', 'contrato'));
    }

    public function test_elige_la_pregunta_correcta(): void
    {
        $r = MotorPreguntas::clasificar('la impresora del aula no imprime', $this->preguntas());
        $this->assertSame(1, $r[0]['id']);
        $this->assertTrue(MotorPreguntas::aceptable($r[0]));

        $r = MotorPreguntas::clasificar('el wi-fi no conecta', $this->preguntas());
        $this->assertSame(2, $r[0]['id']);
    }

    public function test_no_responde_saludos_ni_temas_ajenos(): void
    {
        $this->assertSame([], MotorPreguntas::clasificar('hola buenos días', $this->preguntas()));
        $this->assertSame([], MotorPreguntas::clasificar('mi celular no carga', $this->preguntas()));
    }

    public function test_detecta_codigos_listado_y_numero(): void
    {
        $this->assertTrue(MotorPreguntas::contieneCodigo('la impresora DIS-0012 no imprime'));
        $this->assertTrue(MotorPreguntas::contieneCodigo('estado de inc 2026 001'));
        $this->assertFalse(MotorPreguntas::contieneCodigo('¿dónde está el código dis del equipo?'));
        $this->assertTrue(MotorPreguntas::pideListado('Preguntas frecuentes'));
        $this->assertSame(3, MotorPreguntas::numeroPedido('faq 3'));
        $this->assertNull(MotorPreguntas::numeroPedido('mi impresora'));
    }

    public function test_clasifica_estados_sin_importar_el_formato(): void
    {
        $this->assertSame('en_atencion', Catalogo::faseIncidencia('En atención'));
        $this->assertSame('en_atencion', Catalogo::faseIncidencia('en_atencion'));
        $this->assertSame('cerrada', Catalogo::faseIncidencia('CERRADA'));
        $this->assertSame('inoperativo', Catalogo::faseDispositivo('Inoperativo'));
        $this->assertSame('operativo', Catalogo::faseDispositivo('operativo'));
        $this->assertSame('mantenimiento', Catalogo::faseDispositivo('en_mantenimiento'));
        $this->assertSame('baja', Catalogo::faseDispositivo('De baja'));
        $this->assertSame('critica', Catalogo::nivelPrioridad('Crítica'));
        $this->assertSame('WhatsApp', Catalogo::etiquetaCanal('whatsapp'));
    }
}
