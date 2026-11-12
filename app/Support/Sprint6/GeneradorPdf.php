<?php

namespace App\Support\Sprint6;

/**
 * Genera los PDF del Sprint 6 con barryvdh/laravel-dompdf.
 * Si el paquete no está instalado, muestra la versión imprimible en HTML
 * (Ctrl + P › Guardar como PDF), para que el sistema nunca quede sin reporte.
 */
final class GeneradorPdf
{
    public static function disponible(): bool
    {
        return class_exists(\Barryvdh\DomPDF\Facade\Pdf::class);
    }

    public static function descargar(string $vista, array $datos, string $archivo, string $orientacion = 'landscape')
    {
        $datos += self::datosComunes();

        if (self::disponible()) {
            $datos['modoImpresion'] = false;

            return \Barryvdh\DomPDF\Facade\Pdf::loadView($vista, $datos)
                ->setPaper('a4', $orientacion)
                ->download($archivo);
        }

        $datos['modoImpresion'] = true;
        $datos['orientacion'] = $orientacion;

        return response()->view($vista, $datos);
    }

    /** @return array<string, mixed> */
    public static function datosComunes(): array
    {
        $usuario = auth()->user();

        return [
            'logoPdf' => self::logo(),
            'usuarioReporte' => $usuario ? (string) ($usuario->name ?? '') : '',
            'generadoEn' => now()->format('d/m/Y H:i'),
        ];
    }

    /** Escudo institucional como data URI (dompdf no necesita acceso remoto). */
    public static function logo(): ?string
    {
        $ruta = config('sigedi.institucion.logo');
        if (! $ruta) {
            return null;
        }

        $archivo = public_path(ltrim((string) $ruta, '/\\'));
        if (! is_file($archivo) || filesize($archivo) > 2_000_000) {
            return null;
        }

        $tipo = match (strtolower(pathinfo($archivo, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'png' => 'image/png',
            default => null,
        };

        return $tipo ? 'data:'.$tipo.';base64,'.base64_encode((string) file_get_contents($archivo)) : null;
    }
}
