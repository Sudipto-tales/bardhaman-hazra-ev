<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Store')->columns(2)->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('phone')->tel()->required()
                        ->regex('/^\+?[\d\s-]{10,15}$/')->unique(ignoreRecord: true),
                    TextInput::make('email')->email()->maxLength(255),
                    Select::make('store_type')->options(config('visits.store_types')),
                    TextInput::make('owner_name')->maxLength(255),
                    TextInput::make('gst_number')->label('GST number')->length(15),
                    FileUpload::make('photo_path')->label('Storefront photo')
                        ->image()->disk('public')->directory('customers'),
                    Toggle::make('is_active')->label('Active')->default(true)
                        ->helperText('Inactive stores are hidden from the app (old reports still upload).'),
                ]),
                Section::make('Address')->columns(2)->schema([
                    TextInput::make('address')->maxLength(255)->columnSpanFull(),
                    TextInput::make('city')->maxLength(100),
                    TextInput::make('area')->maxLength(100),
                    TextInput::make('pincode')->maxLength(10),
                ]),
                Section::make('Location')->columns(3)
                    ->description('Set from the first visit. Fix it here if the store pin is wrong.')
                    ->schema([
                        TextInput::make('lat')->numeric()->minValue(-90)->maxValue(90),
                        TextInput::make('lng')->numeric()->minValue(-180)->maxValue(180),
                        TextInput::make('radius_m')->label('Visit radius (m)')->numeric()->integer()
                            ->minValue(20)->maxValue(5000)->default(100)->required(),
                    ]),
            ]);
    }
}
