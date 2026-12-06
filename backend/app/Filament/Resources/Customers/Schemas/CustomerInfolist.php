<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Store')->columns(3)->schema([
                    TextEntry::make('name'),
                    TextEntry::make('phone'),
                    TextEntry::make('email')->placeholder('—'),
                    TextEntry::make('store_type')->formatStateUsing(fn (?string $state) => config("visits.store_types.$state", $state))->placeholder('—'),
                    TextEntry::make('owner_name')->placeholder('—'),
                    TextEntry::make('gst_number')->label('GST number')->placeholder('—'),
                    TextEntry::make('createdBy.name')->label('Added by')->placeholder('Admin'),
                    IconEntry::make('is_active')->label('Active')->boolean(),
                    ImageEntry::make('photo_path')->label('Storefront')->disk('public')->placeholder('No photo'),
                ]),
                Section::make('Address & location')->columns(3)->schema([
                    TextEntry::make('address')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('city')->placeholder('—'),
                    TextEntry::make('area')->placeholder('—'),
                    TextEntry::make('pincode')->placeholder('—'),
                    TextEntry::make('lat')->label('Map pin')
                        ->state(fn (Customer $record) => $record->lat === null ? null : "{$record->lat}, {$record->lng}")
                        ->url(fn (Customer $record) => $record->lat === null ? null
                            : "https://www.openstreetmap.org/?mlat={$record->lat}&mlon={$record->lng}#map=18/{$record->lat}/{$record->lng}", true)
                        ->placeholder('Not set yet (first visit sets it)'),
                    TextEntry::make('radius_m')->label('Visit radius')->suffix(' m'),
                ]),
            ]);
    }
}
