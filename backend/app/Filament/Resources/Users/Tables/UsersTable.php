<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->label('Email address')->searchable(),
                TextColumn::make('roles.name')->badge(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('last_login_at')->label('Last login')->since()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                // Prefer deactivating over deleting
                DeleteAction::make()->hidden(fn (User $record) => $record->is(auth()->user())),
            ]);
    }
}
