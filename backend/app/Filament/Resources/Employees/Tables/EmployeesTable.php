<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Models\Employee;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('public')->circular(),
                ColorColumn::make('color')->label(''),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('employee_code')->label('Code')->searchable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('duty_start')->label('Duty')
                    ->formatStateUsing(fn (Employee $record) => substr($record->duty_start, 0, 5).' – '.substr($record->duty_end, 0, 5)),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('last_seen_at')->label('Last seen')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active')->default(true),
            ])
            ->recordActions([
                EditAction::make(),
                // ->authorize() hides the button AND re-checks on submit (hidden-only actions can still be called via Livewire)
                Action::make('resetPassword')
                    ->icon('heroicon-o-key')
                    ->schema([TextInput::make('password')->password()->revealable()->required()->minLength(8)])
                    ->action(function (Employee $record, array $data) {
                        $record->update([
                            'password' => $data['password'],
                            'must_change_password' => true,   // employee changes it in the app
                        ]);                                   // password change → tokens revoked (Step 4 hook) → app logs out
                        Notification::make()->title('Password reset')->success()->send();
                    })
                    ->authorize(fn (Employee $record) => auth()->user()->can('update', $record)),
                Action::make('forceLogout')
                    ->icon('heroicon-o-arrow-right-start-on-rectangle')
                    ->requiresConfirmation()
                    ->action(fn (Employee $record) => $record->tokens()->delete())
                    ->authorize(fn (Employee $record) => auth()->user()->can('update', $record)),
            ]);
        // No delete: deactivate instead (keeps tracking history)
    }
}
