<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Exceptions\SendcloudOperationException;
use App\Filament\Resources\Orders\OrderResource;
use App\Http\Controllers\SendcloudController;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadInvoice')
                ->label('Download invoice')
                ->icon('lucide-file-down')
                ->visible(fn (): bool => $this->record->payment_status === 'paid')
                ->url(fn (): string => route('admin.orders.invoice', $this->record))
                ->openUrlInNewTab(),

            Action::make('sendcloudSync')
                ->label('Sync with Sendcloud')
                ->icon('lucide-refresh-cw')
                ->visible(fn (): bool => $this->record->payment_status === 'paid'
                    && $this->record->status !== 'archived'
                    && is_array($this->record->shipping_parcel)
                    && ! $this->record->sendcloud_order_id)
                ->action(function (): void {
                    try {
                        app(SendcloudController::class)->syncPaidOrder($this->record, throwOnFailure: true);
                        $this->record->refresh();
                        Notification::make()->title('Order synced with Sendcloud')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Sendcloud sync failed')
                            ->body(SendcloudOperationException::forOperator($e))->danger()->persistent()->send();
                    }
                }),

            Action::make('sendcloudLabel')
                ->label('Create shipping label')
                ->icon('lucide-printer')
                ->color('primary')
                ->visible(fn (): bool => $this->record->payment_status === 'paid'
                    && $this->record->status !== 'archived'
                    && is_array($this->record->shipping_parcel)
                    && ! $this->record->tracking_number)
                ->requiresConfirmation()
                ->modalDescription(fn (): string => SendcloudController::requiresManualCustoms($this->record)
                    ? SendcloudOperationException::CUSTOMS
                    : 'This purchases a shipping label from Sendcloud. Shipping charges may apply.')
                ->action(function (): void {
                    try {
                        app(SendcloudController::class)->createLabel($this->record);
                        $this->record->refresh();
                        if (! Storage::disk('local')->exists('sendcloud-labels/'.$this->record->id.'.pdf')) {
                            Notification::make()->title('Label created, but PDF unavailable')
                                ->body('Open or print the existing label in Sendcloud. Do not buy another label.')
                                ->warning()->persistent()->send();

                            return;
                        }
                        Notification::make()->title('Label created · tracking '.$this->record->tracking_number)
                            ->success()->send();
                    } catch (Throwable $e) {
                        Log::warning('Admin Sendcloud label creation failed.', [
                            'order_id' => $this->record->id, 'message' => $e->getMessage(),
                        ]);
                        Notification::make()->title('Shipping label could not be created')
                            ->body(SendcloudOperationException::forOperator($e))->danger()->persistent()->send();
                    }
                }),

            Action::make('downloadSendcloudLabel')
                ->label('Download shipping label')
                ->icon('lucide-download')
                ->visible(fn (): bool => (bool) $this->record->tracking_number
                    && Storage::disk('local')->exists('sendcloud-labels/'.$this->record->id.'.pdf'))
                ->url(fn (): string => route('sendcloud.label', $this->record))
                ->openUrlInNewTab(),
        ];
    }
}
