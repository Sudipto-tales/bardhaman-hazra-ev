<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Visits\Tables\VisitsTable;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\Visit;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

/** Read-only: same columns as the Visits page, store column hidden. */
class VisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'visits';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return VisitsTable::configure($table)
            ->recordTitleAttribute('started_at')
            ->recordActions([
                ViewAction::make()->url(fn (Visit $record) => VisitResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
