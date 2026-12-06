<?php

namespace App\Filament\Resources\Customers\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('visits')->withMax('visits', 'started_at'))
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('city')->searchable()->sortable()->placeholder('—'),
                TextColumn::make('store_type')->label('Type')->badge()
                    ->formatStateUsing(fn (?string $state) => config("visits.store_types.$state", $state)),
                TextColumn::make('visits_max_started_at')->label('Last visit')->since()->sortable()->placeholder('Never'),
                TextColumn::make('visits_count')->label('Visits')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('store_type')->label('Type')->options(config('visits.store_types')),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
        // No delete: visits reference the store (merge duplicates by hand later)
    }
}
