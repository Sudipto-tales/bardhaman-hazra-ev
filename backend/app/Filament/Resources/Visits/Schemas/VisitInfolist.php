<?php

namespace App\Filament\Resources\Visits\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Visits\Tables\VisitsTable;
use App\Models\Visit;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class VisitInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $money = fn ($state) => '₹'.number_format((float) $state, 2);
        $stars = fn (?int $state) => $state ? str_repeat('★', $state).str_repeat('☆', 5 - $state) : null;
        $map = fn ($lat, $lng) => $lat === null ? null
            : "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=18/{$lat}/{$lng}";
        $point = fn ($lat, $lng) => $lat === null ? null : round((float) $lat, 6).', '.round((float) $lng, 6);

        return $schema
            ->columns(1)
            ->components([
                Section::make('Visit')->columns(4)->schema([
                    TextEntry::make('employee.name'),
                    TextEntry::make('started_at')->label('Started')->dateTime('d M Y, H:i'),
                    TextEntry::make('submitted_at')->label('Submitted')->dateTime('d M Y, H:i'),
                    TextEntry::make('created_at')->label('Uploaded')->dateTime('d M Y, H:i'),
                    TextEntry::make('flags')->badge()->color('danger')->columnSpanFull()
                        ->state(fn (Visit $record) => array_map(fn ($f) => Visit::FLAGS[$f], $record->flags()))
                        ->placeholder('No flags'),
                ]),

                Section::make('1 · Store')->columns(3)->schema([
                    TextEntry::make('customer.name')->label('Store')
                        ->url(fn (Visit $record) => CustomerResource::getUrl('view', ['record' => $record->customer_id])),
                    TextEntry::make('customer.phone')->label('Phone'),
                    TextEntry::make('customer.address')->label('Address')->placeholder('—'),
                    TextEntry::make('store_remarks')->label('Remarks about store')->placeholder('—')->columnSpanFull(),
                ]),

                Section::make('2 · Deal')->columns(3)->schema([
                    TextEntry::make('outcome')->badge()
                        ->formatStateUsing(fn (string $state) => config("visits.outcomes.$state", $state))
                        ->color(fn (string $state) => VisitsTable::OUTCOME_COLORS[$state] ?? 'gray'),
                    TextEntry::make('not_interested_reason')->label('Reason')
                        ->formatStateUsing(fn (?string $state) => config("visits.not_interested_reasons.$state", $state))
                        ->visible(fn (Visit $record) => $record->outcome === 'not_interested'),
                    TextEntry::make('follow_up_on')->label('Follow-up on')->date('d M Y')
                        ->visible(fn (Visit $record) => $record->outcome === 'follow_up'),
                    TextEntry::make('contact.name')->label('Contact person')
                        ->formatStateUsing(fn (Visit $record) => collect([
                            $record->contact?->name,
                            $record->contact?->phone,
                            config('visits.designations.'.$record->contact?->designation),
                        ])->filter()->implode(' · '))
                        ->placeholder('—'),
                    TextEntry::make('payment_mode')->formatStateUsing(fn (?string $state) => config("visits.payment_modes.$state", $state))
                        ->placeholder('—')->visible(fn (Visit $record) => $record->outcome === 'order'),
                    RepeatableEntry::make('items')->label(fn (Visit $record) => $record->outcome === 'order' ? 'Deal lines' : 'Products of interest')
                        ->columnSpanFull()->columns(5)
                        ->visible(fn (Visit $record) => $record->items->isNotEmpty())
                        ->schema([
                            TextEntry::make('product_name')->label('Product')->columnSpan(2),
                            TextEntry::make('quantity')->formatStateUsing(fn ($state) => $state === null ? null : rtrim(rtrim((string) $state, '0'), '.'))->placeholder('—'),
                            TextEntry::make('deal_amount')->label('Deal')->formatStateUsing($money)->placeholder('—'),
                            TextEntry::make('paid_amount')->label('Paid')->formatStateUsing($money),
                        ]),
                    TextEntry::make('total_amount')->label('Total')->formatStateUsing($money)
                        ->visible(fn (Visit $record) => $record->outcome === 'order'),
                    TextEntry::make('paid_amount')->label('Paid')->formatStateUsing($money)
                        ->visible(fn (Visit $record) => $record->outcome === 'order'),
                    TextEntry::make('pending')->label('Pending')->state(fn (Visit $record) => $record->pendingAmount())
                        ->formatStateUsing($money)->visible(fn (Visit $record) => $record->outcome === 'order'),
                ]),

                Section::make('3 · Proof')->columns(2)->schema([
                    TextEntry::make('rating')->formatStateUsing($stars)->placeholder('—'),
                    TextEntry::make('notes')->placeholder('—'),
                    RepeatableEntry::make('photos')->columnSpanFull()->grid(3)
                        ->schema([
                            ImageEntry::make('path')->hiddenLabel()->disk('public')->imageHeight(200)
                                ->url(fn ($record) => Storage::disk('public')->url($record->path), true),
                            TextEntry::make('source')->hiddenLabel()->badge()
                                ->color(fn (string $state) => $state === 'camera' ? 'success' : 'warning'),
                            TextEntry::make('taken_at')->hiddenLabel()->dateTime('d M Y, H:i')->placeholder('Time unknown'),
                            TextEntry::make('lat')->hiddenLabel()
                                ->state(fn ($record) => $point($record->lat, $record->lng))
                                ->url(fn ($record) => $map($record->lat, $record->lng), true)
                                ->placeholder('No GPS'),
                        ]),
                ]),

                Section::make('Location')->columns(3)
                    ->description('Opens OpenStreetMap.')
                    ->schema([
                        TextEntry::make('store_pin')->label('Store pin')
                            ->state(fn (Visit $record) => $point($record->customer->lat, $record->customer->lng))
                            ->url(fn (Visit $record) => $map($record->customer->lat, $record->customer->lng), true)
                            ->placeholder('Not set'),
                        TextEntry::make('start_point')->label('Start point')
                            ->state(fn (Visit $record) => $point($record->start_lat, $record->start_lng))
                            ->url(fn (Visit $record) => $map($record->start_lat, $record->start_lng), true)
                            ->helperText(fn (Visit $record) => $record->start_accuracy ? '±'.round($record->start_accuracy).' m' : null)
                            ->placeholder('—'),
                        TextEntry::make('submit_point')->label('Submit point')
                            ->state(fn (Visit $record) => $point($record->lat, $record->lng))
                            ->url(fn (Visit $record) => $map($record->lat, $record->lng), true)
                            ->helperText(fn (Visit $record) => collect([
                                $record->accuracy ? '±'.round($record->accuracy).' m' : null,
                                $record->distance_from_store_m !== null ? $record->distance_from_store_m.' m from store' : null,
                            ])->filter()->implode(' · ') ?: null),
                    ]),

                Section::make('Store review')->columns(3)
                    ->visible(fn (Visit $record) => $record->review !== null)
                    ->schema([
                        TextEntry::make('review.rating')->label('Rating')->formatStateUsing($stars),
                        TextEntry::make('review.reviewer_name')->label('By')->placeholder('—'),
                        TextEntry::make('review.comment')->label('Comment')->placeholder('—'),
                    ]),
            ]);
    }
}
