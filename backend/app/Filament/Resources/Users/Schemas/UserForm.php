<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->label('Email address')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('phone')->tel()->maxLength(15),
                TextInput::make('password')
                    ->password()->revealable()
                    ->minLength(12)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText('Temporary password. The user must change it at first login.'),
                Select::make('roles')
                    ->relationship('roles', 'name', fn ($query) => auth()->user()->hasRole('super_admin')
                        ? $query
                        : $query->where('name', '!=', 'super_admin'))
                    ->multiple()->preload()->required()
                    ->disabled(fn (?User $record) => $record?->is(auth()->user())),   // can't change own role
                Toggle::make('is_active')->default(true)
                    ->disabled(fn (?User $record) => $record?->is(auth()->user())),   // can't deactivate self
            ]);
    }
}
