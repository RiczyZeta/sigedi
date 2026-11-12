<?php

namespace App\Http\Requests\Sprint6;

use App\Support\Sprint6\RolSigedi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validación de la base de conocimiento (HU21), con mensajes en español. */
class PreguntaFrecuenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RolSigedi::tiene($this->user(), RolSigedi::ADMINISTRADOR, RolSigedi::TECNICO);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'pregunta' => trim((string) $this->input('pregunta')),
            'respuesta' => trim((string) $this->input('respuesta')),
            'palabras_clave' => trim((string) $this->input('palabras_clave')) ?: null,
            'categoria' => trim((string) $this->input('categoria')) ?: null,
            'activo' => $this->boolean('activo'),
        ]);
    }

    public function rules(): array
    {
        $pregunta = $this->route('pregunta');

        return [
            'pregunta' => [
                'required', 'string', 'min:8', 'max:200',
                Rule::unique('preguntas_frecuentes', 'pregunta')->ignore(is_object($pregunta) ? $pregunta->getKey() : $pregunta),
            ],
            'respuesta' => ['required', 'string', 'min:10', 'max:1500'],
            'palabras_clave' => ['nullable', 'string', 'max:300'],
            'categoria' => ['nullable', 'string', 'max:40'],
            'activo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pregunta.required' => 'Escriba la pregunta tal como la haría un docente.',
            'pregunta.min' => 'La pregunta debe tener al menos :min caracteres.',
            'pregunta.max' => 'La pregunta no debe superar los :max caracteres.',
            'pregunta.unique' => 'Ya existe una pregunta frecuente con ese texto.',
            'respuesta.required' => 'Escriba la respuesta que enviará el asistente.',
            'respuesta.min' => 'La respuesta debe tener al menos :min caracteres.',
            'respuesta.max' => 'La respuesta no debe superar los :max caracteres (mensaje de WhatsApp).',
            'palabras_clave.max' => 'Las palabras clave no deben superar los :max caracteres.',
            'categoria.max' => 'La categoría no debe superar los :max caracteres.',
        ];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        return $this->only(['pregunta', 'respuesta', 'palabras_clave', 'categoria', 'activo']);
    }
}
