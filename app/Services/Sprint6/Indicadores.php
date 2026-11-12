<?php

namespace App\Services\Sprint6;

use App\Support\Sprint6\Catalogo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * HU23 · Panel de indicadores calculado desde la base de datos.
 *
 * Criterio de aceptación: «El panel muestra dispositivos por estado,
 * incidencias por estado y categoría, y tiempo promedio de atención,
 * calculados desde la base de datos».
 *
 * Los cálculos se hacen en PHP sobre los registros del periodo, de modo que
 * funcionan igual en MySQL (Laragon) y en SQLite (php artisan test).
 */
class Indicadores
{
    /**
     * @return array<string, mixed>
     */
    public function calcular(?Carbon $desde = null, ?Carbon $hasta = null, bool $conTecnicos = true): array
    {
        $dispositivos = $this->dispositivos();
        $todas = $this->incidencias();
        $periodo = ($desde || $hasta) ? $this->incidencias($desde, $hasta) : $todas;
        $tiempos = $this->tiempos($periodo);

        return [
            'resumen' => $this->resumen($dispositivos, $todas, $periodo, $tiempos),
            'dispositivos_estado' => $this->dispositivosPorEstado($dispositivos),
            'incidencias_estado' => $this->porEstado($periodo),
            'incidencias_categoria' => $this->porCategoria($periodo),
            'incidencias_prioridad' => $this->porPrioridad($periodo),
            'incidencias_canal' => $this->porCanal($periodo),
            'tiempos' => $tiempos,
            'tendencia' => $this->tendencia($todas, $desde, $hasta),
            'top_dispositivos' => $this->topDispositivos($periodo),
            'carga_tecnicos' => $conTecnicos ? $this->cargaTecnicos($todas, $periodo) : [],
            'objetivos' => $this->objetivos($dispositivos, $periodo, $tiempos, $desde, $hasta),
        ];
    }

    /** Resumen breve para el panel principal de SIGEDI (parcial opcional). */
    public function resumenRapido(): array
    {
        $todas = $this->incidencias();
        $tiempos = $this->tiempos($todas);

        return [
            'abiertas' => $todas->filter(fn ($i) => Catalogo::incidenciaAbierta($i->estado))->count(),
            'criticas_abiertas' => $todas->filter(fn ($i) => Catalogo::incidenciaAbierta($i->estado) && Catalogo::nivelPrioridad($i->prioridad) === 'critica')->count(),
            'tiempo_atencion_h' => $tiempos['atencion']['promedio'],
        ];
    }

    // ------------------------------------------------------------------
    // Datos base
    // ------------------------------------------------------------------

    protected function dispositivos(): Collection
    {
        $columnas = ['id', 'estado', 'tipo', 'marca', 'modelo', 'ubicacion_id'];
        foreach (['codigo', 'codigo_patrimonial', 'serie'] as $c) {
            if (EsquemaSigedi::columna('dispositivos', $c)) {
                $columnas[] = $c;
            }
        }

        return DB::table('dispositivos')->get($columnas);
    }

    protected function incidencias(?Carbon $desde = null, ?Carbon $hasta = null): Collection
    {
        $columnas = ['id', 'codigo', 'estado', 'prioridad', 'categoria', 'canal', 'tecnico_id', 'dispositivo_id', 'created_at', 'fecha_asignacion', 'fecha_cierre'];
        $columnas = array_values(array_filter($columnas, fn ($c) => EsquemaSigedi::columna('incidencias', $c)));

        return DB::table('incidencias')
            ->when($desde, fn ($q) => $q->where('created_at', '>=', $desde->copy()->startOfDay()))
            ->when($hasta, fn ($q) => $q->where('created_at', '<=', $hasta->copy()->endOfDay()))
            ->get($columnas);
    }

    public static function horasEntre(mixed $inicio, mixed $fin): ?float
    {
        if (! $inicio || ! $fin) {
            return null;
        }
        try {
            $segundos = Carbon::parse($fin)->getTimestamp() - Carbon::parse($inicio)->getTimestamp();
        } catch (Throwable) {
            return null;
        }

        return $segundos >= 0 ? $segundos / 3600 : null;
    }

    // ------------------------------------------------------------------
    // Agrupaciones
    // ------------------------------------------------------------------

    protected function dispositivosPorEstado(Collection $dispositivos): array
    {
        $conteo = [];
        foreach ($dispositivos as $d) {
            $f = Catalogo::faseDispositivo($d->estado ?? null);
            $conteo[$f] = ($conteo[$f] ?? 0) + 1;
        }

        $resultado = [];
        foreach (Catalogo::FASES_DISPOSITIVO as $clave => $info) {
            $resultado[] = [
                'clave' => $clave,
                'etiqueta' => $info['etiqueta'],
                'total' => $conteo[$clave] ?? 0,
                'color' => $info['color'],
                'texto' => $info['texto'],
                'icono' => $info['icono'],
                'badge' => $info['badge'],
            ];
        }
        if (! empty($conteo['otro'])) {
            $resultado[] = ['clave' => 'otro', 'etiqueta' => 'Otro estado', 'total' => $conteo['otro'], 'color' => '#adb5bd', 'texto' => '#0b0b0b', 'icono' => 'bi-question-circle', 'badge' => 'text-bg-light'];
        }

        return $resultado;
    }

    protected function porEstado(Collection $incidencias): array
    {
        $conteo = [];
        foreach ($incidencias as $i) {
            $f = Catalogo::faseIncidencia($i->estado ?? null);
            $conteo[$f] = ($conteo[$f] ?? 0) + 1;
        }

        $resultado = [];
        foreach (Catalogo::FASES_INCIDENCIA as $clave => $info) {
            $resultado[] = ['clave' => $clave, 'etiqueta' => $info['etiqueta'], 'total' => $conteo[$clave] ?? 0, 'badge' => $info['badge']];
        }
        if (! empty($conteo['otro'])) {
            $resultado[] = ['clave' => 'otro', 'etiqueta' => 'Otro estado', 'total' => $conteo['otro'], 'badge' => 'text-bg-light'];
        }

        return $resultado;
    }

    protected function porCategoria(Collection $incidencias): array
    {
        $grupos = [];
        foreach ($incidencias as $i) {
            $k = Catalogo::clave($i->categoria ?? '') ?: 'sin categoria';
            $grupos[$k] ??= ['etiqueta' => Catalogo::humanizar($i->categoria ?? 'Sin categoría'), 'total' => 0];
            $grupos[$k]['total']++;
        }

        $resultado = array_values($grupos);
        usort($resultado, fn ($a, $b) => [$b['total'], $a['etiqueta']] <=> [$a['total'], $b['etiqueta']]);

        return $resultado;
    }

    protected function porPrioridad(Collection $incidencias): array
    {
        $conteo = [];
        foreach ($incidencias as $i) {
            $n = Catalogo::nivelPrioridad($i->prioridad ?? null);
            $conteo[$n] = ($conteo[$n] ?? 0) + 1;
        }

        $resultado = [];
        foreach (Catalogo::NIVELES_PRIORIDAD as $clave => $info) {
            $resultado[] = ['clave' => $clave, 'etiqueta' => $info['etiqueta'], 'total' => $conteo[$clave] ?? 0, 'badge' => $info['badge']];
        }
        if (! empty($conteo['otro'])) {
            $resultado[] = ['clave' => 'otro', 'etiqueta' => 'Sin prioridad', 'total' => $conteo['otro'], 'badge' => 'text-bg-light'];
        }

        return $resultado;
    }

    protected function porCanal(Collection $incidencias): array
    {
        $grupos = [];
        foreach ($incidencias as $i) {
            $e = Catalogo::etiquetaCanal($i->canal ?? null);
            $grupos[$e] = ($grupos[$e] ?? 0) + 1;
        }
        arsort($grupos);

        return array_map(fn ($etiqueta, $total) => ['etiqueta' => $etiqueta, 'total' => $total], array_keys($grupos), array_values($grupos));
    }

    /** Tiempos de atención (registro → cierre) y de asignación (registro → técnico asignado). */
    protected function tiempos(Collection $incidencias): array
    {
        $atencion = [];
        $asignacion = [];
        $porPrioridad = [];

        foreach ($incidencias as $i) {
            $h = self::horasEntre($i->created_at ?? null, $i->fecha_cierre ?? null);
            if ($h !== null) {
                $atencion[] = $h;
                $porPrioridad[Catalogo::nivelPrioridad($i->prioridad ?? null)][] = $h;
            }
            $ha = self::horasEntre($i->created_at ?? null, $i->fecha_asignacion ?? null);
            if ($ha !== null) {
                $asignacion[] = $ha;
            }
        }

        $prioridades = [];
        foreach (Catalogo::NIVELES_PRIORIDAD as $clave => $info) {
            $valores = $porPrioridad[$clave] ?? [];
            $prioridades[] = [
                'clave' => $clave,
                'etiqueta' => $info['etiqueta'],
                'badge' => $info['badge'],
                'cantidad' => count($valores),
                'promedio' => $valores ? array_sum($valores) / count($valores) : null,
            ];
        }

        return [
            'atencion' => self::estadistica($atencion),
            'asignacion' => self::estadistica($asignacion),
            'por_prioridad' => $prioridades,
        ];
    }

    /** @param list<float> $valores */
    public static function estadistica(array $valores): array
    {
        if ($valores === []) {
            return ['cantidad' => 0, 'promedio' => null, 'mediana' => null, 'minimo' => null, 'maximo' => null];
        }
        sort($valores);
        $n = count($valores);
        $mediana = $n % 2 ? $valores[intdiv($n, 2)] : ($valores[$n / 2 - 1] + $valores[$n / 2]) / 2;

        return [
            'cantidad' => $n,
            'promedio' => array_sum($valores) / $n,
            'mediana' => $mediana,
            'minimo' => $valores[0],
            'maximo' => $valores[$n - 1],
        ];
    }

    /** Incidencias registradas y cerradas por mes (últimos 6 meses o el periodo elegido, hasta 12). */
    protected function tendencia(Collection $todas, ?Carbon $desde, ?Carbon $hasta): array
    {
        $fin = ($hasta ? $hasta->copy() : Carbon::now())->startOfMonth();
        $inicio = $desde ? $desde->copy()->startOfMonth() : $fin->copy()->subMonths(5);
        if ($inicio->greaterThan($fin)) {
            $inicio = $fin->copy();
        }
        if ($inicio->diffInMonths($fin, true) > 11) {
            $inicio = $fin->copy()->subMonths(11);
        }

        $meses = [];
        for ($m = $inicio->copy(); $m->lessThanOrEqualTo($fin); $m->addMonth()) {
            $meses[$m->format('Y-m')] = [
                'mes' => $m->format('Y-m'),
                'etiqueta' => ucfirst($m->copy()->locale('es')->isoFormat('MMM YYYY')),
                'registradas' => 0,
                'cerradas' => 0,
            ];
        }

        foreach ($todas as $i) {
            try {
                $k = Carbon::parse($i->created_at)->format('Y-m');
                if (isset($meses[$k])) {
                    $meses[$k]['registradas']++;
                }
                if (! empty($i->fecha_cierre)) {
                    $kc = Carbon::parse($i->fecha_cierre)->format('Y-m');
                    if (isset($meses[$kc])) {
                        $meses[$kc]['cerradas']++;
                    }
                }
            } catch (Throwable) {
                continue;
            }
        }

        return array_values($meses);
    }

    protected function topDispositivos(Collection $incidencias, int $limite = 5): array
    {
        $conteo = [];
        foreach ($incidencias as $i) {
            if (! empty($i->dispositivo_id)) {
                $conteo[$i->dispositivo_id] = ($conteo[$i->dispositivo_id] ?? 0) + 1;
            }
        }
        arsort($conteo);
        $conteo = array_slice($conteo, 0, $limite, true);
        if ($conteo === []) {
            return [];
        }

        $codigo = EsquemaSigedi::codigoDispositivo('d');
        $info = DB::table('dispositivos as d')
            ->leftJoin('ubicaciones as u', 'u.id', '=', 'd.ubicacion_id')
            ->whereIn('d.id', array_keys($conteo))
            ->get(['d.id', $codigo.' as codigo', 'd.tipo', 'd.marca', 'd.modelo', 'd.estado', 'u.nombre as ubicacion'])
            ->keyBy('id');

        $resultado = [];
        foreach ($conteo as $id => $total) {
            $d = $info->get($id);
            $resultado[] = [
                'id' => $id,
                'codigo' => $d->codigo ?? ('#'.$id),
                'descripcion' => trim(($d->tipo ?? '').' '.($d->marca ?? '').' '.($d->modelo ?? '')),
                'ubicacion' => $d->ubicacion ?? '—',
                'estado' => Catalogo::etiquetaEstadoDispositivo($d->estado ?? null),
                'badge' => Catalogo::badgeEstadoDispositivo($d->estado ?? null),
                'total' => $total,
            ];
        }

        return $resultado;
    }

    protected function cargaTecnicos(Collection $todas, Collection $periodo): array
    {
        $filas = [];
        foreach ($todas as $i) {
            if (empty($i->tecnico_id) || ! Catalogo::incidenciaAbierta($i->estado ?? null)) {
                continue;
            }
            $filas[$i->tecnico_id]['abiertas'] = ($filas[$i->tecnico_id]['abiertas'] ?? 0) + 1;
        }
        foreach ($periodo as $i) {
            if (empty($i->tecnico_id)) {
                continue;
            }
            $h = self::horasEntre($i->created_at ?? null, $i->fecha_cierre ?? null);
            if ($h !== null) {
                $filas[$i->tecnico_id]['tiempos'][] = $h;
            }
        }
        if ($filas === []) {
            return [];
        }

        $nombres = DB::table('users')->whereIn('id', array_keys($filas))->pluck('name', 'id');

        $resultado = [];
        foreach ($filas as $id => $f) {
            $tiempos = $f['tiempos'] ?? [];
            $resultado[] = [
                'nombre' => $nombres[$id] ?? ('Usuario #'.$id),
                'abiertas' => $f['abiertas'] ?? 0,
                'cerradas' => count($tiempos),
                'promedio' => $tiempos ? array_sum($tiempos) / count($tiempos) : null,
            ];
        }
        usort($resultado, fn ($a, $b) => [$b['abiertas'], $b['cerradas']] <=> [$a['abiertas'], $a['cerradas']]);

        return $resultado;
    }

    protected function resumen(Collection $dispositivos, Collection $todas, Collection $periodo, array $tiempos): array
    {
        $fases = $dispositivos->map(fn ($d) => Catalogo::faseDispositivo($d->estado ?? null));
        $enUso = $fases->filter(fn ($f) => $f !== 'baja')->count();
        $operativos = $fases->filter(fn ($f) => $f === 'operativo')->count();

        $abiertas = $todas->filter(fn ($i) => Catalogo::incidenciaAbierta($i->estado ?? null));
        $whatsapp = $periodo->filter(fn ($i) => Catalogo::esWhatsApp($i->canal ?? null))->count();

        return [
            'dispositivos_total' => $dispositivos->count(),
            'dispositivos_en_uso' => $enUso,
            'dispositivos_operativos' => $operativos,
            'dispositivos_operativos_pct' => $enUso ? $operativos * 100 / $enUso : null,
            'dispositivos_inoperativos' => $fases->filter(fn ($f) => $f === 'inoperativo')->count(),
            'dispositivos_mantenimiento' => $fases->filter(fn ($f) => $f === 'mantenimiento')->count(),
            'abiertas' => $abiertas->count(),
            'criticas_abiertas' => $abiertas->filter(fn ($i) => Catalogo::nivelPrioridad($i->prioridad ?? null) === 'critica')->count(),
            'resueltas_sin_cerrar' => $todas->filter(fn ($i) => Catalogo::faseIncidencia($i->estado ?? null) === 'resuelta')->count(),
            'registradas_periodo' => $periodo->count(),
            'cerradas_periodo' => $periodo->filter(fn ($i) => Catalogo::faseIncidencia($i->estado ?? null) === 'cerrada')->count(),
            'whatsapp_periodo' => $whatsapp,
            'whatsapp_pct' => $periodo->count() ? $whatsapp * 100 / $periodo->count() : null,
            'tiempo_atencion_h' => $tiempos['atencion']['promedio'],
            'tiempo_atencion_n' => $tiempos['atencion']['cantidad'],
            'tiempo_asignacion_h' => $tiempos['asignacion']['promedio'],
        ];
    }

    /** Indicadores de los objetivos específicos (Tabla 15 del informe). */
    protected function objetivos(Collection $dispositivos, Collection $periodo, array $tiempos, ?Carbon $desde, ?Carbon $hasta): array
    {
        $enUso = $dispositivos->filter(fn ($d) => Catalogo::faseDispositivo($d->estado ?? null) !== 'baja');
        $completos = $enUso->filter(fn ($d) => filled($d->tipo ?? null) && filled($d->marca ?? null) && filled($d->modelo ?? null)
            && ! empty($d->ubicacion_id) && filled($d->estado ?? null))->count();

        $bitacora = ['total' => 0, 'manuales' => 0, 'automaticas' => 0];
        if (EsquemaSigedi::tabla('bitacoras')) {
            $filas = DB::table('bitacoras')
                ->when($desde, fn ($q) => $q->where('created_at', '>=', $desde->copy()->startOfDay()))
                ->when($hasta, fn ($q) => $q->where('created_at', '<=', $hasta->copy()->endOfDay()))
                ->select('tipo', DB::raw('COUNT(*) as total'))
                ->groupBy('tipo')
                ->get();
            foreach ($filas as $f) {
                $bitacora['total'] += (int) $f->total;
                if (str_contains(Catalogo::clave($f->tipo), 'manual')) {
                    $bitacora['manuales'] += (int) $f->total;
                } else {
                    $bitacora['automaticas'] += (int) $f->total;
                }
            }
        }

        $consultasFaq = EsquemaSigedi::tabla('preguntas_frecuentes')
            ? (int) DB::table('preguntas_frecuentes')->sum('consultas')
            : 0;

        $notificaciones = ['total' => 0, 'enviadas' => 0];
        if (EsquemaSigedi::tabla('whatsapp_notificaciones')) {
            $q = DB::table('whatsapp_notificaciones')
                ->when($desde, fn ($q) => $q->where('created_at', '>=', $desde->copy()->startOfDay()))
                ->when($hasta, fn ($q) => $q->where('created_at', '<=', $hasta->copy()->endOfDay()));
            $notificaciones['total'] = (clone $q)->count();
            $notificaciones['enviadas'] = (clone $q)->where('estado_envio', 'enviada')->count();
        }

        return [
            'oe2' => [
                'completos' => $completos,
                'en_uso' => $enUso->count(),
                'porcentaje' => $enUso->count() ? $completos * 100 / $enUso->count() : null,
            ],
            'oe3' => $tiempos['atencion'],
            'oe5' => [
                'reportes_whatsapp' => $periodo->filter(fn ($i) => Catalogo::esWhatsApp($i->canal ?? null))->count(),
                'consultas_faq' => $consultasFaq,
                'notificaciones' => $notificaciones,
            ],
            'oe6' => $bitacora,
        ];
    }
}
