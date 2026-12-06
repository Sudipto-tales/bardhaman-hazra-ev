<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\Employee;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('phone')
                    ->tel()->required()
                    ->regex('/^\+?[\d\s-]{10,15}$/')  // 10–15 digits; model keeps the last 10
                    ->unique(ignoreRecord: true)
                    ->helperText('App login'),
                TextInput::make('employee_code')->maxLength(30)->unique(ignoreRecord: true),
                TextInput::make('email')->label('Email address')->email(),
                TextInput::make('password')
                    ->password()->revealable()
                    ->required()->minLength(8)
                    ->visibleOn('create')                       // edit: Reset password action
                    ->helperText('Temporary password. The employee changes it in the app at first login.'),
                TimePicker::make('duty_start')->seconds(false)->default('09:00')->required(),
                TimePicker::make('duty_end')->seconds(false)->default('19:00')->required(),
                FileUpload::make('photo_path')
                    ->label('Photo')
                    ->image()->avatar()
                    ->disk('public')->directory('employees')
                    ->imageResizeMode('cover')->imageResizeTargetWidth('256')->imageResizeTargetHeight('256'),
                Select::make('color')
                    ->label('Colour')
                    ->options(collect(Employee::COLORS)->mapWithKeys(fn (string $c) => [
                        $c => "<span style=\"display:inline-block;width:1em;height:1em;border-radius:50%;background:{$c};vertical-align:middle\"></span> {$c}",
                    ]))
                    ->allowHtml()
                    ->helperText('Assigned automatically if left empty.'),
                Toggle::make('is_active')->label('Active')->default(true),
            ]);
    }
}
