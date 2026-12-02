<?php

namespace App\Support;

use App\Models\Sede;

/**
 * SC-002: sede en la que trabaja el usuario durante la sesión.
 * La elige al iniciar sesión y la valida el middleware EnsureSedeActiva en cada petición.
 */
class SedeActiva
{
    public const CLAVE = 'sede_id';

    public static function establecer(Sede $sede): void
    {
        session([self::CLAVE => $sede->id]);
        request()->attributes->set(self::CLAVE, $sede);
    }

    public static function get(): ?Sede
    {
        $sede = request()->attributes->get(self::CLAVE);
        if ($sede instanceof Sede) {
            return $sede;
        }
        $id = session(self::CLAVE);

        return $id ? Sede::find($id) : null;
    }

    public static function id(): ?int
    {
        return self::get()?->id;
    }
}
