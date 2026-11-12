<?php

namespace App\Support\Sprint6;

/** Resultado de un envío a WhatsApp Cloud API. */
final class ResultadoEnvio
{
    public function __construct(
        public readonly bool $exito,
        public readonly ?string $waMessageId = null,
        public readonly ?string $codigo = null,
        public readonly ?string $detalle = null,
    ) {
    }

    public static function ok(?string $waMessageId): self
    {
        return new self(true, $waMessageId);
    }

    public static function error(string $codigo, string $detalle): self
    {
        return new self(false, null, $codigo, $detalle);
    }
}
