<?php

namespace App\Filament\Resources\Vacacions\Pages;

use App\Filament\Resources\Vacacions\VacacionResource;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateVacacion extends CreateRecord
{
    protected static string $resource = VacacionResource::class;

    /**
     * Avisa a los jefes y administradores que entró una solicitud pendiente.
     */
    protected function afterCreate(): void
    {
        $vacacion = $this->record;
        $trabajador = $vacacion->trabajador;

        $jefes = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['jefe de turno', 'administrador']))
            ->get();

        Notification::make()
            ->title('Nueva solicitud de vacaciones')
            ->body(
                trim(($trabajador?->nombres ?? '').' '.($trabajador?->apellidos ?? ''))
                ." solicitó {$vacacion->dias_habiles} día(s) desde el {$vacacion->fecha_inicio->format('d/m/Y')}."
            )
            ->warning()
            ->sendToDatabase($jefes);
    }
}
