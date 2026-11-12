<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pregunta frecuente de la base de conocimiento del asistente (HU21).
 *
 * @property int $id
 * @property string $pregunta
 * @property string $respuesta
 * @property string|null $palabras_clave
 * @property string|null $categoria
 * @property bool $activo
 * @property int $consultas
 */
class PreguntaFrecuente extends Model
{
    protected $table = 'preguntas_frecuentes';

    protected $fillable = [
        'pregunta',
        'respuesta',
        'palabras_clave',
        'categoria',
        'activo',
        'creado_por',
        'actualizado_por',
    ];

    protected $attributes = [
        'activo' => true,
        'consultas' => 0,
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'consultas' => 'integer',
            'ultima_consulta_at' => 'datetime',
        ];
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /** @return list<string> */
    public function listaPalabrasClave(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', (string) $this->palabras_clave) ?: [])));
    }
}
