<?php

namespace App\Filament\Resources\Visits\Tables;

use App\Models\Visit;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class VisitsTable
{
    /** Outcome badge colours (status, not identity). */
    public const OUTCOME_COLORS = ['order' => 'success', 'follow_up' => 'info', 'not_interested' => 'gray', 'closed' => 'warning'];

    public static function configure(Table $table): Table
    {
        $money = fn ($state) => '₹'.number_format((float) $state, 2);
        $tz = config('app.display_timezone');

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['employee:id,name', 'customer:id,name,radius_m', 'review:id,review_token,rating']))
            ->defaultSort('started_at', 'desc')
            ->columns([
                TextColumn::make('started_at')->label('Date')->dateTime('d M Y, H:i')->sortable(),
                TextColumn::make('employee.name')->searchable(),
                TextColumn::make('customer.name')->label('Store')->searchable(),
                TextColumn::make('outcome')->badge()
                    ->formatStateUsing(fn (string $state) => config("visits.outcomes.$state", $state))
                    ->color(fn (string $state) => self::OUTCOME_COLORS[$state] ?? 'gray'),
                TextColumn::make('total_amount')->label('Total')->formatStateUsing($money)->alignEnd()->sortable(),
                TextColumn::make('paid_amount')->label('Paid')->formatStateUsing($money)->alignEnd(),
                TextColumn::make('pending')->label('Pending')->alignEnd()
                    ->state(fn (Visit $record) => $record->pendingAmount())->formatStateUsing($money),
                TextColumn::make('rating')->formatStateUsing(fn (?int $state) => $state ? str_repeat('★', $state).str_repeat('☆', 5 - $state) : null)
                    ->placeholder('—'),
                TextColumn::make('review.rating')->label('Store review')
                    ->formatStateUsing(fn (?int $state) => $state ? str_repeat('★', $state) : null)->placeholder('—'),
                TextColumn::make('flags')->badge()->color('danger')
                    ->state(fn (Visit $record) => array_map(fn ($f) => Visit::FLAGS[$f], $record->flags())),
            ])
            ->filters([
                Filter::make('dates')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    // local dates → UTC range (DB stores UTC)
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->where('started_at', '>=', Carbon::parse($d, $tz)->startOfDay()->utc()))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->where('started_at', '<=', Carbon::parse($d, $tz)->endOfDay()->utc())))
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['from'] ?? null) ? 'From '.$data['from'] : null,
                        ($data['until'] ?? null) ? 'Until '.$data['until'] : null,
                    ])),
                SelectFilter::make('employee')->relationship('employee', 'name')->searchable()->preload(),
                SelectFilter::make('outcome')->options(config('visits.outcomes')),
                Filter::make('flagged')->toggle()->query(fn (Builder $query) => $query->flagged()),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
