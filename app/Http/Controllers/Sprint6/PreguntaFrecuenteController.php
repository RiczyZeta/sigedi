<?php

namespace App\Http\Controllers\Sprint6;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sprint6\PreguntaFrecuenteRequest;
use App\Models\PreguntaFrecuente;
use App\Services\Sprint6\BaseConocimiento;
use App\Support\Sprint6\RolSigedi;
use Illuminate\Http\Request;

/**
 * HU21 · Base de conocimiento administrada en el sistema.
 */
class PreguntaFrecuenteController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->query('q', ''));
        $categoria = trim((string) $request->query('categoria', ''));

        $preguntas = PreguntaFrecuente::query()
            ->when($buscar !== '', function ($q) use ($buscar) {
                $patron = '%'.strtr($buscar, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $q->where(function ($w) use ($patron) {
                    $w->whereRaw("pregunta LIKE ? ESCAPE '!'", [$patron])
                        ->orWhereRaw("palabras_clave LIKE ? ESCAPE '!'", [$patron])
                        ->orWhereRaw("respuesta LIKE ? ESCAPE '!'", [$patron]);
                });
            })
            ->when($categoria !== '', fn ($q) => $q->where('categoria', $categoria))
            ->orderByDesc('activo')
            ->orderBy('categoria')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('sprint6.faq.index', [
            'preguntas' => $preguntas,
            'categorias' => $this->categorias(),
            'buscar' => $buscar,
            'categoria' => $categoria,
            'totales' => [
                'activas' => PreguntaFrecuente::query()->where('activo', true)->count(),
                'inactivas' => PreguntaFrecuente::query()->where('activo', false)->count(),
                'consultas' => (int) PreguntaFrecuente::query()->sum('consultas'),
            ],
            'esAdministrador' => RolSigedi::esAdministrador($request->user()),
        ]);
    }

    public function create()
    {
        return view('sprint6.faq.form', [
            'pregunta' => new PreguntaFrecuente(['activo' => true]),
            'categorias' => $this->categorias(),
        ]);
    }

    public function store(PreguntaFrecuenteRequest $request)
    {
        $pregunta = PreguntaFrecuente::create($request->datos() + [
            'creado_por' => $request->user()?->getAuthIdentifier(),
            'actualizado_por' => $request->user()?->getAuthIdentifier(),
        ]);

        return redirect()->route('faq.index')
            ->with('sprint6_ok', 'Pregunta frecuente n.° '.$pregunta->id.' registrada. El asistente ya puede usarla.');
    }

    public function edit(PreguntaFrecuente $pregunta)
    {
        return view('sprint6.faq.form', [
            'pregunta' => $pregunta,
            'categorias' => $this->categorias(),
        ]);
    }

    public function update(PreguntaFrecuenteRequest $request, PreguntaFrecuente $pregunta)
    {
        $pregunta->update($request->datos() + ['actualizado_por' => $request->user()?->getAuthIdentifier()]);

        return redirect()->route('faq.index')
            ->with('sprint6_ok', 'Pregunta frecuente n.° '.$pregunta->id.' actualizada.');
    }

    public function cambiarEstado(Request $request, PreguntaFrecuente $pregunta)
    {
        $pregunta->update([
            'activo' => ! $pregunta->activo,
            'actualizado_por' => $request->user()?->getAuthIdentifier(),
        ]);

        return back()->with('sprint6_ok', $pregunta->activo
            ? 'La pregunta n.° '.$pregunta->id.' está activa: el asistente la usará.'
            : 'La pregunta n.° '.$pregunta->id.' quedó inactiva: el asistente ya no la usará.');
    }

    public function destroy(Request $request, PreguntaFrecuente $pregunta)
    {
        abort_unless(RolSigedi::esAdministrador($request->user()), 403, 'Solo el administrador puede eliminar preguntas frecuentes.');

        $id = $pregunta->id;
        $pregunta->delete();

        return redirect()->route('faq.index')->with('sprint6_ok', 'Pregunta frecuente n.° '.$id.' eliminada.');
    }

    /** Prueba la respuesta del asistente sin usar WhatsApp. */
    public function probar(Request $request, BaseConocimiento $base)
    {
        $datos = $request->validate(
            ['consulta' => ['required', 'string', 'max:500']],
            ['consulta.required' => 'Escriba un mensaje de prueba.']
        );

        $resultado = $base->intentarResponder($datos['consulta'], false);

        return back()->withInput()->with('sprint6_prueba', [
            'consulta' => $datos['consulta'],
            'respuesta' => $resultado['texto'] ?? null,
            'pregunta_id' => $resultado['pregunta']->id ?? null,
            'candidatas' => $base->buscar($datos['consulta'], 3)->map(fn ($c) => [
                'id' => $c['pregunta']->id,
                'pregunta' => $c['pregunta']->pregunta,
                'puntaje' => $c['puntaje'],
                'aceptable' => $c['aceptable'],
            ])->all(),
        ]);
    }

    /** Ayuda para todos los usuarios: la misma base de conocimiento en la web. */
    public function ayuda(Request $request, BaseConocimiento $base)
    {
        $buscar = trim((string) $request->query('q', ''));

        if ($buscar !== '') {
            $coincidencias = $base->buscar($buscar, 6)->filter(fn ($c) => $c['aceptable'])->pluck('pregunta');
            $grupos = $coincidencias->isEmpty() ? collect() : collect(['Resultados de la búsqueda' => $coincidencias]);
        } else {
            $grupos = PreguntaFrecuente::query()->activas()->orderBy('categoria')->orderBy('id')->get()
                ->groupBy(fn ($p) => $p->categoria ?: 'General');
        }

        return view('sprint6.faq.ayuda', ['grupos' => $grupos, 'buscar' => $buscar]);
    }

    /** @return list<string> */
    protected function categorias(): array
    {
        $existentes = PreguntaFrecuente::query()->whereNotNull('categoria')->distinct()->pluck('categoria')->all();
        $base = ['Impresoras', 'Red e internet', 'Proyectores', 'Computadoras', 'Audio', 'Periféricos', 'Accesos', 'Uso del asistente', 'Atención', 'Seguridad'];

        $todas = array_values(array_unique(array_merge($base, $existentes)));
        sort($todas, SORT_NATURAL | SORT_FLAG_CASE);

        return $todas;
    }
}
