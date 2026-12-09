<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Filament\Resources\CoursePurchases\CoursePurchaseResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\CoursePurchase;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'purchases';

    protected static ?string $title = 'Paid students';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->where('status', 'paid')
                ->where('granted_manually', false)
                ->where('amount_cents', '>', 0)
                ->with('user'))
            ->columns([
                TextColumn::make('user.name')
                    ->label('Student')
                    ->icon('lucide-user-round')
                    ->weight('medium')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('email')
                    ->label('E-mail')
                    ->state(fn (CoursePurchase $record): ?string => $record->email ?: $record->user?->email)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(
                        fn (Builder $query): Builder => $query
                            ->where('email', 'like', "%{$search}%")
                            ->orWhereHas('user', fn (Builder $user): Builder => $user->where('email', 'like', "%{$search}%")),
                    ))
                    ->icon('lucide-mail')
                    ->copyable()
                    ->placeholder('—'),

                TextColumn::make('paid_at')
                    ->label('Paid on')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('amount_cents')
                    ->label('Paid amount')
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2, ',', ' ').' €')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('contact')
                    ->label('E-mail')
                    ->icon('lucide-mail')
                    ->visible(fn (CoursePurchase $record): bool => filled($record->email ?: $record->user?->email))
                    ->url(fn (CoursePurchase $record): string => 'mailto:'.($record->email ?: $record->user?->email)),

                Action::make('customer')
                    ->label('Profile')
                    ->icon('lucide-user-round')
                    ->visible(fn (CoursePurchase $record): bool => $record->user !== null)
                    ->url(fn (CoursePurchase $record): ?string => $record->user
                        ? CustomerResource::getUrl('edit', ['record' => $record->user])
                        : null),

                Action::make('purchase')
                    ->label('Purchase')
                    ->icon('lucide-receipt')
                    ->url(fn (CoursePurchase $record): string => CoursePurchaseResource::getUrl('edit', ['record' => $record])),
            ])
            ->defaultSort('paid_at', 'desc')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('No paid students yet')
            ->emptyStateIcon('lucide-graduation-cap');
    }
}
