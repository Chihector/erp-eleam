<?php

namespace App\Filament\Resources\Vacacions\Tables;

use App\Models\Vacacion;
use App\Support\Buscador;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VacacionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('trabajador'))
            ->columns([
                TextColumn::make('trabajador.nombres')
                    ->label('Nombres')
                    ->searchable(query: Buscador::relacion('trabajador', 'nombres')),
                TextColumn::make('trabajador.apellidos')
                    ->label('Apellidos')
                    ->searchable(query: Buscador::relacion('trabajador', 'apellidos')),
                TextColumn::make('fecha_inicio')
                    ->label('Desde')
                    ->date('d/m/Y'),
                TextColumn::make('fecha_fin')
                    ->label('Hasta')
                    ->date('d/m/Y'),
                TextColumn::make('dias_habiles')
                    ->label('Días'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Pendiente' => 'warning',
                        'Aprobada' => 'success',
                        'Rechazada' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('aprobar')
                    ->label('Aprobar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Vacacion $record): bool => $record->estado === 'Pendiente'
                        && (auth()->user()?->can('update', $record) ?? false))
                    ->authorize(fn (Vacacion $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(fn (Vacacion $record) => $record->update(['estado' => 'Aprobada'])),

                Action::make('rechazar')
                    ->label('Rechazar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Vacacion $record): bool => $record->estado === 'Pendiente'
                        && (auth()->user()?->can('update', $record) ?? false))
                    ->authorize(fn (Vacacion $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(fn (Vacacion $record) => $record->update(['estado' => 'Rechazada'])),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
