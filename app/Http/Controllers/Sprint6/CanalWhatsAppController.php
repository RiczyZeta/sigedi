<?php

namespace App\Http\Controllers\Sprint6;

use App\Http\Controllers\Controller;
use App\Models\NotificacionWhatsApp;
use App\Services\Sprint6\BaseConocimiento;
use App\Services\Sprint6\EsquemaSigedi;
use App\Services\Sprint6\MensajeroWhatsApp;
use App\Services\Sprint6\NotificadorWhatsApp;
use App\Support\Sprint6\ErroresWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Integración final web–WhatsApp: estado del canal, diagnóstico de Meta
 * (health_status), registro de notificaciones (HU22), reintentos y simulador
 * del asistente para demostrar el flujo aunque Meta bloquee el número de prueba.
 */
class CanalWhatsAppController extends Controller
{
    public function index(Request $request, MensajeroWhatsApp $mensajero)
    {
        $estado = (string) $request->query('estado_envio', '');
        $tabla = (new NotificacionWhatsApp())->getTable();

        $notificaciones = NotificacionWhatsApp::query()
            ->leftJoin('incidencias as i', 'i.id', '=', $tabla.'.incidencia_id')
            ->leftJoin('users as u', 'u.id', '=', $tabla.'.user_id')
            ->select($tabla.'.*', 'i.codigo as incidencia_codigo', 'u.name as destinatario')
            ->when(array_key_exists($estado, NotificacionWhatsApp::ESTADOS), fn ($q) => $q->where($tabla.'.estado_envio', $estado))
            ->orderByDesc($tabla.'.id')
            ->paginate(12)
            ->withQueryString();

        $conteos = NotificacionWhatsApp::query()
            ->select('estado_envio', DB::raw('COUNT(*) as total'))
            ->groupBy('estado_envio')
            ->pluck('total', 'estado_envio');

        $faq = EsquemaSigedi::tabla('preguntas_frecuentes')
            ? ['activas' => DB::table('preguntas_frecuentes')->where('activo', true)->count(), 'consultas' => (int) DB::table('preguntas_frecuentes')->sum('consultas')]
            : ['activas' => 0, 'consultas' => 0];

        return view('sprint6.whatsapp.canal', [
            'configuracion' => $mensajero->resumenConfiguracion(),
            'configurado' => $mensajero->configurado(),
            'bloqueo' => $mensajero->bloqueoActivo(),
            'diagnostico' => $mensajero->ultimoDiagnostico(),
            'notificaciones' => $notificaciones,
            'conteos' => $conteos,
            'estadoFiltro' => $estado,
            'faq' => $faq,
            'simuladorDisponible' => $this->comandoSimulador() !== null,
            'usuariosWhatsApp' => DB::table('users')->whereNotNull('whatsapp')->where('whatsapp', '<>', '')->where('activo', true)->orderBy('name')->get(['id', 'name', 'whatsapp']),
            'notificacionesActivas' => (bool) config('sigedi.notificaciones.habilitadas', true),
        ]);
    }

    public function diagnostico(MensajeroWhatsApp $mensajero)
    {
        $resultado = $mensajero->estadoSalud();

        if (! empty($resultado['disponible'])) {
            return back()->with('sprint6_ok', 'Meta informa que el canal está disponible (AVAILABLE). Se reanudaron los envíos.');
        }

        return back()->with('sprint6_error', $resultado['mensaje'] ?? 'Meta informa restricciones en el canal. Revise el detalle del diagnóstico.');
    }

    public function reintentar(NotificacionWhatsApp $notificacion, NotificadorWhatsApp $notificador)
    {
        $notificador->intentarEnvio($notificacion, true);

        return back()->with(
            $notificacion->estado_envio === NotificacionWhatsApp::ENVIADA ? 'sprint6_ok' : 'sprint6_error',
            $notificacion->estado_envio === NotificacionWhatsApp::ENVIADA
                ? 'Aviso enviado por WhatsApp.'
                : 'No se pudo enviar: '.ErroresWhatsApp::explicar($notificacion->codigo_error)
        );
    }

    public function reintentarTodas(NotificadorWhatsApp $notificador)
    {
        $r = $notificador->reintentar(true, true);

        return back()->with($r['enviadas'] > 0 ? 'sprint6_ok' : 'sprint6_error',
            'Reintento terminado: '.$r['intentadas'].' intentados, '.$r['enviadas'].' enviados.'
            .($r['enviadas'] === 0 && $r['intentadas'] > 0 ? ' Revise el diagnóstico del canal.' : ''));
    }

    /** Simula una conversación con el asistente (comando whatsapp:simular del Sprint 5). */
    public function simular(Request $request, BaseConocimiento $base)
    {
        $datos = $request->validate([
            'numero' => ['required', 'string', 'regex:/^\+?[\d\s]{9,16}$/'],
            'mensaje' => ['required', 'string', 'max:500'],
        ], [
            'numero.required' => 'Indique el número de WhatsApp que se simulará.',
            'numero.regex' => 'El número debe tener entre 9 y 15 dígitos.',
            'mensaje.required' => 'Escriba el mensaje que enviaría el usuario.',
        ]);

        $numero = preg_replace('/\D+/', '', $datos['numero']);
        $mensaje = $datos['mensaje'];
        $aviso = null;

        $comando = $this->comandoSimulador();
        if ($comando) {
            $argumentos = array_values(array_filter(
                array_keys($comando->getDefinition()->getArguments()),
                fn ($a) => $a !== 'command'
            ));

            if (count($argumentos) >= 2) {
                try {
                    Artisan::call('whatsapp:simular', [$argumentos[0] => $numero, $argumentos[1] => $mensaje]);
                    Log::info('SIGEDI: simulación del asistente desde la web', ['usuario_id' => $request->user()?->getAuthIdentifier()]);

                    return back()->withInput()->with('sprint6_simulacion', [
                        'origen' => 'Asistente del Sprint 5 (php artisan whatsapp:simular)',
                        'mensaje' => $mensaje,
                        'salida' => trim(Artisan::output()) ?: '(El simulador no mostró salida)',
                    ]);
                } catch (Throwable $e) {
                    $aviso = 'El comando whatsapp:simular falló: '.$e->getMessage();
                }
            } else {
                $aviso = 'El comando whatsapp:simular no tiene los argumentos esperados (número y mensaje).';
            }
        } else {
            $aviso = 'No se encontró el comando whatsapp:simular; se simuló solo la base de conocimiento (HU21).';
        }

        $faq = $base->intentarResponder($mensaje, false);

        return back()->withInput()->with('sprint6_simulacion', [
            'origen' => 'Base de conocimiento (HU21)',
            'mensaje' => $mensaje,
            'salida' => $faq['texto'] ?? 'Sin coincidencia en la base de conocimiento: el asistente respondería con su menú, sin inventar datos (RNF08).',
            'aviso' => $aviso,
        ]);
    }

    protected function comandoSimulador(): ?\Symfony\Component\Console\Command\Command
    {
        try {
            $comandos = Artisan::all();
        } catch (Throwable) {
            return null;
        }

        return $comandos['whatsapp:simular'] ?? null;
    }
}
