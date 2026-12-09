<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;

class Vacacion extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use SoftDeletes;

    protected $table = 'vacaciones';

    protected $fillable = [
        'trabajador_id',
        'fecha_inicio',
        'fecha_fin',
        'dias_habiles',
        'estado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'dias_habiles' => 'integer',
        ];
    }

    public function trabajador()
    {
        return $this->belongsTo(Trabajador::class);
    }

    /**
     * Días de aviso entre hoy y la fecha de inicio (negativo si ya pasó).
     */
    public static function diasDeAviso(?string $fechaInicio): ?int
    {
        if (blank($fechaInicio)) {
            return null;
        }

        try {
            $inicio = Carbon::parse($fechaInicio)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($inicio, false);
    }

    /**
     * ¿La solicitud se hizo con menos de un mes de anticipación?
     *
     * Se permite enviarla igual (el jefe decide), pero conviene avisar porque
     * dificulta reorganizar los turnos.
     */
    public static function avisoInsuficiente(?string $fechaInicio): bool
    {
        $dias = self::diasDeAviso($fechaInicio);

        return $dias !== null && $dias >= 0 && $dias < 30;
    }
}
