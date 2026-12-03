<?php

namespace App\Support;

use App\Models\Sede;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FiltrosVentas
{
    /** SC-002: valor del filtro de sede que solo el administrador puede usar para ver todas las sedes. */
    public const TODAS_LAS_SEDES = 'todas';

    public static function validar(Request $request): array
    {
        $filtros = $request->validate([
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => array_filter(['nullable', 'date_format:Y-m-d', $request->filled('fecha_desde') ? 'after_or_equal:fecha_desde' : null]),
            'usuario_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'sede_id' => self::reglaSede(),
            // SC-13: búsqueda por número de factura (completo o parcial, p. ej. FACT-000123 o 123)
            'numero_factura' => ['nullable', 'string', 'max:20'],
        ]);

        return self::conSede($filtros);
    }

    /** SC-002: id de una sede existente o "todas". */
    public static function reglaSede(): array
    {
        return ['nullable', 'string', function (string $attribute, $value, \Closure $fail) {
            if ($value !== self::TODAS_LAS_SEDES && ! (ctype_digit((string) $value) && Sede::whereKey((int) $value)->exists())) {
                $fail('La sede seleccionada no existe.');
            }
        }];
    }

    /**
     * SC-002: por defecto las consultas se limitan a la sede activa.
     * Solo el administrador puede elegir otra sede o "todas"; al vendedor siempre se le aplica su sede activa.
     */
    public static function conSede(array $filtros): array
    {
        $pedida = $filtros['sede_id'] ?? null;
        $filtros['sede_id'] = auth()->user()->isAdmin() && $pedida !== null && $pedida !== ''
            ? ($pedida === self::TODAS_LAS_SEDES ? self::TODAS_LAS_SEDES : (int) $pedida)
            : SedeActiva::id();

        return $filtros;
    }

    public static function aplicar($query, array $filtros, string $prefix = '')
    {
        $sede = $filtros['sede_id'] ?? null;

        return $query->when($filtros['fecha_desde'] ?? null, fn ($q, $v) => $q->whereDate($prefix.'fecha_hora', '>=', $v))
            ->when($filtros['fecha_hasta'] ?? null, fn ($q, $v) => $q->whereDate($prefix.'fecha_hora', '<=', $v))
            ->when($filtros['usuario_id'] ?? null, fn ($q, $v) => $q->where($prefix.'usuario_id', $v))
            ->when($sede && $sede !== self::TODAS_LAS_SEDES, fn ($q) => $q->where($prefix.'sede_id', $sede))
            ->when(trim($filtros['numero_factura'] ?? ''), fn ($q, $v) => $q->whereExists(
                // whereExists sirve tanto para Eloquent (historial) como para el query builder de reportes.
                fn ($sub) => $sub->select(DB::raw(1))
                    ->from('facturas')
                    ->whereColumn('facturas.venta_id', 'ventas.id')
                    ->where('facturas.numero_factura', 'like', '%'.$v.'%')
            ));
    }
}
