<?php

namespace App\Filament\Resources\EventBookings;

use App\Models\EventBooking;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EventBookingResource extends Resource
{
    protected static ?string $model = EventBooking::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-calendar-check';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return 'General';
    }

    public static function getModelLabel(): string
    {
        return 'Calendar booking';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Calendar bookings';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('event'))
            ->columns([
                TextColumn::make('paid_at')->label('Paid')->dateTime('d M Y, H:i')->placeholder('—')->sortable(),
                TextColumn::make('event_name')
                    ->label('Date')
                    ->state(fn (EventBooking $record): string => ($record->event?->getTranslation('name', 'fr', false) ?: '—').($record->event?->starts_at ? ' · '.$record->event->starts_at->format('d/m/Y') : ''))
                    ->weight('medium'),
                TextColumn::make('name')->label('Customer')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->placeholder('—'),
                TextColumn::make('kind')->label('Payment')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'deposit' ? 'Deposit 30 %' : 'Full')
                    ->color(fn (string $state): string => $state === 'deposit' ? 'warning' : 'success'),
                TextColumn::make('amount_cents')->label('Paid amount')
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2, ',', ' ').' €'),
                TextColumn::make('balance')->label('Balance due')
                    ->state(fn (EventBooking $record): string => $record->kind === 'deposit' ? number_format($record->balanceCents() / 100, 2, ',', ' ').' €' : '—'),
                TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        default => 'danger',
                    }),
                IconColumn::make('telegram_sent_at')->label('Telegram sent')->boolean()
                    ->getStateUsing(fn (EventBooking $record): bool => $record->telegram_sent_at !== null),
            ])
            ->filters([
                SelectFilter::make('status')->options(['paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'expired' => 'Expired', 'refunded' => 'Refunded']),
                SelectFilter::make('event_id')->label('Date')->relationship('event', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => ($record->getTranslation('name', 'fr', false) ?: '—').($record->starts_at ? ' · '.$record->starts_at->format('d/m/Y') : '')),
            ])
            ->recordActions([
                Action::make('markPaidBalance')
                    ->label('Mark balance received')
                    ->icon('lucide-check')
                    ->visible(fn (EventBooking $record): bool => $record->status === 'paid' && $record->kind === 'deposit')
                    ->requiresConfirmation()
                    ->action(fn (EventBooking $record) => $record->update(['kind' => 'full', 'amount_cents' => $record->total_cents])),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEventBookings::route('/'),
        ];
    }
}
