<?php

namespace App\Services\Sprint6;

use App\Support\Sprint6\Catalogo;
use App\Support\Sprint6\Formato;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consultas de los reportes del Sprint 6 (HU08).
 *
 * Los filtros aceptan los mismos parámetros de URL que el listado de
 * dispositivos del Sprint 4 (q/buscar, tipo, ubicacion/ubicacion_id, estado),
 * de modo que «la exportación respeta los filtros aplicados».
 */
class ConsultaReportes
{
    // ------------------------------------------------------------------
    // Inventario de dispositivos
    // ------------------------------------------------------------------

    /** @return array{q:string, tipo:string, ubicacion:string, estado:string} */
    public function filtrosInventario(Request $request): array
    {
        $texto = '';
        foreach (['q', 'buscar', 'busqueda', 'texto', 'codigo', 'search'] as $clave) {
            $valor = $request->query($clave);
            if (is_string($valor) && trim($valor) !== '') {
                $texto = trim($valor);
                break;
            }
        }

        $ubicacion = $request->query('ubicacion_id', $request->query('ubicacion', ''));

        return [
            'q' => mb_substr($texto, 0, 100),
            'tipo' => trim((string) (is_string($request->query('tipo')) ? $request->query('tipo') : '')),
            'ubicacion' => trim(is_string($ubicacion) ? $ubicacion : ''),
            'estado' => trim((string) (is_string($request->query('estado')) ? $request->query('estado') : '')),
        ];
    }

    public function inventario(array $filtros): Collection
    {
        $codigo = EsquemaSigedi::codigoDispositivo('d');

        $q = DB::table('dispositivos as d')
            ->leftJoin('ubicaciones as u', 'u.id', '=', 'd.ubicacion_id')
            ->leftJoin('users as r', 'r.id', '=', 'd.responsable_id')
            ->select('d.*', DB::raw($codigo.' as codigo_mostrar'), 'u.nombre as ubicacion_nombre', 'r.name as responsable_nombre');

        $this->filtrarTexto($q, $filtros['q'] ?? '');

        if (($filtros['tipo'] ?? '') !== '') {
            $q->whereRaw('LOWER(d.tipo) = ?', [mb_strtolower($filtros['tipo'])]);
        }

        $ubicacion = $filtros['ubicacion'] ?? '';
        if ($ubicacion !== '') {
            ctype_digit($ubicacion)
                ? $q->where('d.ubicacion_id', (int) $ubicacion)
                : $q->whereRaw('LOWER(u.nombre) = ?', [mb_strtolower($ubicacion)]);
        }

        if (($filtros['estado'] ?? '') !== '') {
            $q->where('d.estado', $filtros['estado']);
        }

        return $q->orderBy('d.id')->get();
    }

    /** Coincidencia parcial de código interno, patrimonial, serie, tipo, marca o modelo; acepta «dis 46». */
    protected function filtrarTexto(Builder $q, string $texto): void
    {
        if ($texto === '') {
            return;
        }

        $tieneCodigo = EsquemaSigedi::columna('dispositivos', 'codigo');

        if ($tieneCodigo && preg_match('/^\s*dis[\s\-_]*0*(\d{1,6})\s*$/i', $texto, $m)) {
            $q->where('d.codigo', 'DIS-'.str_pad($m[1], 4, '0', STR_PAD_LEFT));

            return;
        }

        $patron = '%'.strtr($texto, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $columnas = array_values(array_filter(
            ['codigo', 'codigo_patrimonial', 'serie', 'tipo', 'marca', 'modelo'],
            fn ($c) => EsquemaSigedi::columna('dispositivos', $c)
        ));

        $q->where(function (Builder $w) use ($columnas, $patron) {
            foreach ($columnas as $c) {
                $w->orWhereRaw('d.'.$c." LIKE ? ESCAPE '!'", [$patron]);
            }
        });
    }

    public function describirFiltrosInventario(array $f): string
    {
        $partes = [];
        if (($f['q'] ?? '') !== '') {
            $partes[] = 'Búsqueda: «'.$f['q'].'»';
        }
        if (($f['tipo'] ?? '') !== '') {
            $partes[] = 'Tipo: '.$f['tipo'];
        }
        if (($f['ubicacion'] ?? '') !== '') {
            $nombre = ctype_digit($f['ubicacion'])
                ? DB::table('ubicaciones')->where('id', (int) $f['ubicacion'])->value('nombre')
                : $f['ubicacion'];
            $partes[] = 'Ubicación: '.($nombre ?? $f['ubicacion']);
        }
        if (($f['estado'] ?? '') !== '') {
            $partes[] = 'Estado: '.Catalogo::etiquetaEstadoDispositivo($f['estado']);
        }

        return $partes ? implode(' · ', $partes) : 'Sin filtros (inventario completo)';
    }

    /** @return array{tipos: list<string>, ubicaciones: Collection, estados: list<array{valor:string, etiqueta:string}>} */
    public function opcionesInventario(): array
    {
        $estados = DB::table('dispositivos')->whereNotNull('estado')->distinct()->orderBy('estado')->pluck('estado')
            ->map(fn ($e) => ['valor' => (string) $e, 'etiqueta' => Catalogo::etiquetaEstadoDispositivo($e), 'orden' => Catalogo::FASES_DISPOSITIVO[Catalogo::faseDispositivo($e)]['orden'] ?? 99])
            ->sortBy('orden')->values()->all();

        return [
            'tipos' => DB::table('dispositivos')->whereNotNull('tipo')->distinct()->orderBy('tipo')->pluck('tipo')->map(fn ($t) => (string) $t)->all(),
            'ubicaciones' => DB::table('ubicaciones')->orderBy('nombre')->get(['id', 'nombre']),
            'estados' => $estados,
        ];
    }

    /** Lista corta para el selector de la ficha. */
    public function listaDispositivos(): Collection
    {
        $codigo = EsquemaSigedi::codigoDispositivo('d');

        return DB::table('dispositivos as d')
            ->orderBy('d.id')
            ->get(['d.id', DB::raw($codigo.' as codigo_mostrar'), 'd.tipo', 'd.marca', 'd.modelo']);
    }

    // ------------------------------------------------------------------
    // Incidencias
    // ------------------------------------------------------------------

    public function filtrosIncidencias(Request $request): array
    {
        $fecha = function (mixed $v): string {
            return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        };
        $texto = fn (mixed $v): string => is_string($v) ? trim($v) : '';

        return [
            'desde' => $fecha($request->query('desde')),
            'hasta' => $fecha($request->query('hasta')),
            'estado' => $texto($request->query('estado')),
            'prioridad' => $texto($request->query('prioridad')),
            'categoria' => $texto($request->query('categoria')),
            'canal' => $texto($request->query('canal')),
            'tecnico_id' => ctype_digit((string) $request->query('tecnico_id', '')) ? (string) $request->query('tecnico_id') : '',
        ];
    }

    public function incidencias(array $f): Collection
    {
        $codigo = EsquemaSigedi::codigoDispositivo('d');

        return DB::table('incidencias as i')
            ->leftJoin('dispositivos as d', 'd.id', '=', 'i.dispositivo_id')
            ->leftJoin('users as s', 's.id', '=', 'i.solicitante_id')
            ->leftJoin('users as t', 't.id', '=', 'i.tecnico_id')
            ->select('i.*', DB::raw($codigo.' as dispositivo_codigo'), 'd.tipo as dispositivo_tipo', 's.name as solicitante_nombre', 't.name as tecnico_nombre')
            ->when($f['desde'] ?? '', fn ($q, $v) => $q->where('i.created_at', '>=', Carbon::parse($v)->startOfDay()))
            ->when($f['hasta'] ?? '', fn ($q, $v) => $q->where('i.created_at', '<=', Carbon::parse($v)->endOfDay()))
            ->when($f['estado'] ?? '', fn ($q, $v) => $q->where('i.estado', $v))
            ->when($f['prioridad'] ?? '', fn ($q, $v) => $q->where('i.prioridad', $v))
            ->when($f['categoria'] ?? '', fn ($q, $v) => $q->where('i.categoria', $v))
            ->when($f['canal'] ?? '', fn ($q, $v) => $q->where('i.canal', $v))
            ->when($f['tecnico_id'] ?? '', fn ($q, $v) => $q->where('i.tecnico_id', (int) $v))
            ->orderByDesc('i.created_at')
            ->orderByDesc('i.id')
            ->get();
    }

    public function describirFiltrosIncidencias(array $f): string
    {
        $partes = [];
        if ($f['desde'] || $f['hasta']) {
            $partes[] = 'Registradas '.($f['desde'] ? 'desde '.Formato::fecha($f['desde'], 'd/m/Y') : '').($f['desde'] && $f['hasta'] ? ' ' : '').($f['hasta'] ? 'hasta '.Formato::fecha($f['hasta'], 'd/m/Y') : '');
        }
        if ($f['estado']) {
            $partes[] = 'Estado: '.Catalogo::etiquetaEstadoIncidencia($f['estado']);
        }
        if ($f['prioridad']) {
            $partes[] = 'Prioridad: '.Catalogo::etiquetaPrioridad($f['prioridad']);
        }
        if ($f['categoria']) {
            $partes[] = 'Categoría: '.Catalogo::humanizar($f['categoria']);
        }
        if ($f['canal']) {
            $partes[] = 'Canal: '.Catalogo::etiquetaCanal($f['canal']);
        }
        if ($f['tecnico_id']) {
            $partes[] = 'Técnico: '.(DB::table('users')->where('id', (int) $f['tecnico_id'])->value('name') ?? $f['tecnico_id']);
        }

        return $partes ? implode(' · ', $partes) : 'Sin filtros (todas las incidencias)';
    }

    public function opcionesIncidencias(): array
    {
        $distintos = fn (string $col) => DB::table('incidencias')->whereNotNull($col)->distinct()->orderBy($col)->pluck($col)->map(fn ($v) => (string) $v);

        return [
            'estados' => $distintos('estado')->map(fn ($v) => ['valor' => $v, 'etiqueta' => Catalogo::etiquetaEstadoIncidencia($v), 'orden' => Catalogo::FASES_INCIDENCIA[Catalogo::faseIncidencia($v)]['orden'] ?? 99])->sortBy('orden')->values()->all(),
            'prioridades' => $distintos('prioridad')->map(fn ($v) => ['valor' => $v, 'etiqueta' => Catalogo::etiquetaPrioridad($v), 'orden' => Catalogo::NIVELES_PRIORIDAD[Catalogo::nivelPrioridad($v)]['orden'] ?? 99])->sortBy('orden')->values()->all(),
            'categorias' => $distintos('categoria')->map(fn ($v) => ['valor' => $v, 'etiqueta' => Catalogo::humanizar($v)])->all(),
            'canales' => $distintos('canal')->map(fn ($v) => ['valor' => $v, 'etiqueta' => Catalogo::etiquetaCanal($v)])->all(),
            'tecnicos' => DB::table('users as u')
                ->join('incidencias as i', 'i.tecnico_id', '=', 'u.id')
                ->select('u.id', 'u.name')->distinct()->orderBy('u.name')->get(),
        ];
    }

    // ------------------------------------------------------------------
    // Ficha del dispositivo (HU15 → impresión solicitada en la Sprint Review del Sprint 4)
    // ------------------------------------------------------------------

    public function ficha(int $id): ?array
    {
        $codigo = EsquemaSigedi::codigoDispositivo('d');

        $d = DB::table('dispositivos as d')
            ->leftJoin('ubicaciones as u', 'u.id', '=', 'd.ubicacion_id')
            ->leftJoin('users as r', 'r.id', '=', 'd.responsable_id')
            ->where('d.id', $id)
            ->select('d.*', DB::raw($codigo.' as codigo_mostrar'), 'u.nombre as ubicacion_nombre', 'r.name as responsable_nombre')
            ->first();

        if (! $d) {
            return null;
        }

        $incidencias = DB::table('incidencias as i')
            ->leftJoin('users as t', 't.id', '=', 'i.tecnico_id')
            ->where('i.dispositivo_id', $id)
            ->orderByDesc('i.created_at')
            ->orderByDesc('i.id')
            ->get(['i.*', 't.name as tecnico_nombre']);

        $fecha = EsquemaSigedi::fechaBitacora('b');
        $bitacora = EsquemaSigedi::tabla('bitacoras')
            ? DB::table('bitacoras as b')
                ->leftJoin('users as u', 'u.id', '=', 'b.user_id')
                ->leftJoin('incidencias as i', 'i.id', '=', 'b.incidencia_id')
                ->where('b.dispositivo_id', $id)
                ->select('b.*', DB::raw($fecha.' as fecha_actividad'), 'u.name as usuario_nombre', 'i.codigo as incidencia_codigo')
                ->orderByDesc(DB::raw($fecha))
                ->orderByDesc('b.id')
                ->limit(300)
                ->get()
            : collect();

        return [
            'dispositivo' => $d,
            'incidencias' => $incidencias,
            'bitacora' => $bitacora,
            'resumen' => [
                'incidencias' => $incidencias->count(),
                'abiertas' => $incidencias->filter(fn ($i) => Catalogo::incidenciaAbierta($i->estado ?? null))->count(),
                'mantenimientos' => $bitacora->filter(fn ($b) => str_contains(Catalogo::clave($b->tipo ?? ''), 'manual'))->count(),
                'ultima_actividad' => $bitacora->first()->fecha_actividad ?? null,
            ],
        ];
    }
}
