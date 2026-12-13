<?php

namespace App\Support;

class ApplicationMojamiento
{
    public static function real(float $maquinadas, float $volume, float $surface): ?float
    {
        return $surface > 0 ? round($maquinadas * $volume / $surface) : null;
    }
}
