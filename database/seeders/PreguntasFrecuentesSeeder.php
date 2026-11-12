<?php

namespace Database\Seeders;

use App\Models\PreguntaFrecuente;
use Illuminate\Database\Seeder;

/**
 * Base de conocimiento inicial del asistente (HU21).
 *
 * Contenido de soporte básico para el área de Cómputo/TI de la I.E. INA 54.
 * Validarlo con el Jefe de Talleres (Product Owner) y ajustarlo desde
 * SIGEDI › Reportes › Preguntas frecuentes.
 *
 *     php artisan db:seed --class=PreguntasFrecuentesSeeder
 */
class PreguntasFrecuentesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::preguntas() as $datos) {
            PreguntaFrecuente::query()->firstOrCreate(
                ['pregunta' => $datos['pregunta']],
                $datos + ['activo' => true]
            );
        }
    }

    /** @return list<array{pregunta:string, respuesta:string, palabras_clave:string, categoria:string}> */
    public static function preguntas(): array
    {
        return [
            [
                'categoria' => 'Impresoras',
                'pregunta' => '¿Qué hago si la impresora no imprime?',
                'respuesta' => "1) Verifica que la impresora esté encendida y sin luces de error.\n2) Revisa que tenga papel y que no haya hojas atascadas.\n3) En la computadora abre «Impresoras y escáneres» y confirma que sea la impresora predeterminada.\n4) Cancela los documentos en cola y vuelve a enviar la impresión.\n5) Apaga la impresora 30 segundos y enciéndela de nuevo.",
                'palabras_clave' => 'impresora, imprime, imprimir, impresion, papel, atasco, atascada, atascado, cola de impresion, tinta, toner, hoja',
            ],
            [
                'categoria' => 'Red e internet',
                'pregunta' => '¿Qué hago si no tengo internet o el Wi-Fi no conecta?',
                'respuesta' => "1) Comprueba que el Wi-Fi del equipo esté activado o que el cable de red esté bien conectado.\n2) Conéctate a la red institucional e ingresa la clave que te brindó el área de Cómputo/TI.\n3) Olvida la red y vuelve a conectarte.\n4) Reinicia el equipo.\n5) Si ningún equipo del ambiente tiene internet, el problema es del punto de acceso: repórtalo indicando el ambiente.",
                'palabras_clave' => 'internet, wifi, wi fi, red, redes, conexion, conectar, conecta, conecto, senal, router, access point, navegador, pagina',
            ],
            [
                'categoria' => 'Proyectores',
                'pregunta' => '¿Qué hago si el proyector no muestra imagen?',
                'respuesta' => "1) Verifica que el proyector esté encendido y que la luz indicadora no parpadee en rojo.\n2) Revisa que el cable HDMI o VGA esté bien conectado en ambos extremos.\n3) En el control presiona «Source» o «Entrada» y elige la entrada correcta (HDMI o VGA).\n4) En la laptop presiona Windows + P y elige «Duplicar».\n5) Si la imagen sale borrosa, ajusta el enfoque o cambia el cable.",
                'palabras_clave' => 'proyector, multimedia, ecran, hdmi, vga, imagen, proyecta, proyectar, data, televisor, tv',
            ],
            [
                'categoria' => 'Computadoras',
                'pregunta' => '¿Qué hago si la computadora no enciende?',
                'respuesta' => "1) Verifica que el cable de energía esté conectado al equipo y al tomacorriente.\n2) Si usa estabilizador o supresor de picos, confirma que esté encendido.\n3) Prueba el tomacorriente con otro equipo.\n4) En laptops, conecta el cargador y espera unos minutos.\n5) Si notas olor a quemado o chispas, desconecta el equipo y no lo vuelvas a encender.",
                'palabras_clave' => 'enciende, encender, prende, prender, apagado, apagada, energia, corriente, estabilizador, arranca, cargador',
            ],
            [
                'categoria' => 'Computadoras',
                'pregunta' => '¿Qué hago si la computadora está muy lenta?',
                'respuesta' => "1) Cierra los programas y pestañas del navegador que no estés usando.\n2) Reinicia el equipo (no solo lo suspendas).\n3) Evita guardar archivos grandes en el escritorio.\n4) Verifica que quede espacio libre en el disco.\n5) Si sigue lenta, el área de Cómputo/TI programará un mantenimiento preventivo.",
                'palabras_clave' => 'lenta, lento, lentitud, demora, demorando, cuelga, colgada, congela, congelada, tarda, pesada',
            ],
            [
                'categoria' => 'Audio',
                'pregunta' => '¿Qué hago si no se escucha el audio?',
                'respuesta' => "1) Revisa que el volumen no esté en silencio (icono del parlante en la barra de tareas).\n2) Verifica que los parlantes estén encendidos y conectados a la salida de audio (conector verde).\n3) Haz clic en el icono de sonido y elige el dispositivo de salida correcto.\n4) Si usas el proyector por HDMI, el sonido puede salir por el proyector: cambia la salida de audio.",
                'palabras_clave' => 'audio, sonido, parlante, volumen, escucha, oye, bocina, altavoz, microfono, silencio',
            ],
            [
                'categoria' => 'Periféricos',
                'pregunta' => '¿Qué hago si el mouse o el teclado no responden?',
                'respuesta' => "1) Desconecta y vuelve a conectar el USB en otro puerto.\n2) Si es inalámbrico, cambia las pilas y revisa el receptor USB.\n3) Reinicia el equipo.\n4) Prueba el mouse o el teclado en otra computadora para descartar que esté dañado.",
                'palabras_clave' => 'mouse, raton, teclado, cursor, puntero, tecla, inalambrico, usb, responde',
            ],
            [
                'categoria' => 'Accesos',
                'pregunta' => 'Olvidé mi contraseña de SIGEDI, ¿qué hago?',
                'respuesta' => 'Por seguridad, el asistente no restablece contraseñas. Acércate al área de Cómputo/TI o solicita al administrador de SIGEDI que actualice tu contraseña. Recuerda no compartirla con nadie.',
                'palabras_clave' => 'contrasena, clave, password, olvide, olvido, acceso, ingresar, iniciar sesion, login, bloqueado',
            ],
            [
                'categoria' => 'Uso del asistente',
                'pregunta' => '¿Cómo reporto una falla por WhatsApp?',
                'respuesta' => 'Escribe el código del equipo y la falla en un solo mensaje, por ejemplo: «la impresora DIS-0012 no imprime». El asistente te pedirá confirmar y te enviará el número de ticket (INC-AAAA-NNN) para que hagas seguimiento.',
                'palabras_clave' => 'reportar, reporto, reporte, registrar falla, ticket, avisar falla, como reporto, nueva incidencia',
            ],
            [
                'categoria' => 'Uso del asistente',
                'pregunta' => '¿Dónde encuentro el código DIS del equipo?',
                'respuesta' => 'El código interno DIS-NNNN está en la etiqueta pegada en el equipo. Si no la encuentras, pide el código al área de Cómputo/TI; también figura en el inventario de SIGEDI.',
                'palabras_clave' => 'codigo, etiqueta, dis, codigo del equipo, codigo interno, rotulo, patrimonial, identificar equipo',
            ],
            [
                'categoria' => 'Uso del asistente',
                'pregunta' => '¿Cómo consulto el estado de mi incidencia?',
                'respuesta' => 'Escribe el código de tu ticket, por ejemplo «INC-2026-001», o escribe «mis incidencias» para ver las que tienes abiertas. Además, recibirás un aviso por WhatsApp cuando cambie su estado.',
                'palabras_clave' => 'estado de mi incidencia, seguimiento, mi ticket, avance, consultar incidencia, como va, novedades',
            ],
            [
                'categoria' => 'Atención',
                'pregunta' => '¿Cuál es el horario de atención del área de Cómputo/TI?',
                'respuesta' => 'El área de Cómputo/TI atiende de lunes a viernes durante el horario escolar. Puedes reportar fallas por WhatsApp en cualquier momento: los reportes recibidos fuera del horario se atienden el siguiente día hábil.',
                'palabras_clave' => 'horario, hora, atienden, atencion, abierto, disponible, turno',
            ],
            [
                'categoria' => 'Seguridad',
                'pregunta' => '¿Qué hago si sospecho que el equipo tiene virus?',
                'respuesta' => "1) No abras archivos ni enlaces sospechosos.\n2) No conectes tu USB en ese equipo.\n3) Desconecta el equipo de internet si muestra ventanas o mensajes extraños.\n4) Repórtalo para que el área de Cómputo/TI lo revise con el antivirus.",
                'palabras_clave' => 'virus, malware, antivirus, publicidad, ventanas emergentes, hackeado, infectado, sospechoso',
            ],
        ];
    }
}
