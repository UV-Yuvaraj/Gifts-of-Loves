<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Services\InvoiceService;
use App\Services\OrderStatusService;
use App\Services\PhotoArchiveService;
use App\Services\RazorpayGateway;
use App\Services\ShippingService;
use App\Support\AdminAccess;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;
use Throwable;

/**
 * @property Order $record
 */
class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Order '.$this->record->order_number;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->record->status->emoji().' '.$this->record->status->getLabel()
            .' · placed '.$this->record->placed_at?->format('j M Y, g:i A')
            .' · '.inr($this->record->grand_total);
    }

    protected function resolveRecord(int|string $key): Order
    {
        /** @var Order $order */
        $order = parent::resolveRecord($key);

        return $order->load(['user', 'items.personalizations', 'statusHistory.changedBy', 'payments', 'refunds', 'shipments.events', 'invoice']);
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->updateStatusAction(),
            $this->addTrackingAction(),
            Actions\ActionGroup::make([
                $this->downloadPhotosAction(),
                Actions\Action::make('invoice')
                    ->label('Invoice (PDF)')
                    ->icon('heroicon-m-document-text')
                    ->action(function (InvoiceService $invoices) {
                        $pdf = $invoices->invoicePdf($this->record);

                        return response()->streamDownload(fn () => print($pdf), $this->record->invoice->invoice_number.'.pdf');
                    }),
                Actions\Action::make('packingSlip')
                    ->label('Packing slip (PDF)')
                    ->icon('heroicon-m-clipboard-document-list')
                    ->action(function (InvoiceService $invoices) {
                        $pdf = $invoices->packingSlipPdf($this->record);

                        return response()->streamDownload(fn () => print($pdf), $this->record->order_number.'-packing-slip.pdf');
                    }),
                $this->noteAction(),
                $this->refundAction(),
                $this->cancelAction(),
            ])
                ->label('More')
                ->icon('heroicon-m-ellipsis-vertical')
                ->button()
                ->color('gray'),
        ];
    }

    protected function updateStatusAction(): Actions\Action
    {
        return Actions\Action::make('updateStatus')
            ->label('Update status')
            ->icon('heroicon-m-arrow-path')
            ->modalIcon('heroicon-o-arrow-path')
            ->modalDescription(fn () => 'Currently: '.$this->record->status->getLabel())
            ->visible(fn () => $this->record->status->allowedTransitions() !== [])
            ->form([
                Forms\Components\ToggleButtons::make('status')
                    ->label('Move to')
                    ->options(fn () => collect($this->record->status->allowedTransitions())
                        ->reject(fn (OrderStatus $s) => $s === OrderStatus::Shipped) // shipping needs tracking → own action
                        ->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->getLabel()])
                        ->all())
                    ->icons(collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getIcon()])->all())
                    ->colors(collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getColor()])->all())
                    ->inline()
                    ->required(),
                Forms\Components\Textarea::make('note')
                    ->label('Note')
                    ->placeholder('Optional. Included in the customer email.')
                    ->rows(2),
                Forms\Components\Toggle::make('notify')
                    ->label('Email the customer')
                    ->default(true),
            ])
            ->action(function (array $data, OrderStatusService $statuses) {
                try {
                    $statuses->transition($this->record, OrderStatus::from($data['status']), $data['note'] ?? null, (bool) $data['notify'], AdminAccess::admin());
                    $this->refreshRecord();
                    Notification::make()->title('Status updated to “'.$this->record->status->getLabel().'”')->success()->send();
                } catch (Throwable $e) {
                    Notification::make()->title('Could not update the status')->body($e->getMessage())->danger()->send();
                }
            });
    }

    protected function addTrackingAction(): Actions\Action
    {
        return Actions\Action::make('addTracking')
            ->label('Ship it')
            ->icon('heroicon-m-truck')
            ->color('violet')
            ->modalHeading('Hand it to the courier')
            ->modalDescription('Add the courier and tracking number. The order moves to “Shipped” and the customer gets the tracking link.')
            ->modalIcon('heroicon-o-truck')
            ->modalSubmitActionLabel('Mark as shipped')
            ->visible(fn () => in_array($this->record->status, [OrderStatus::BeingMade, OrderStatus::ReadyToShip], true))
            ->form([
                Forms\Components\TextInput::make('courier_name')
                    ->label('Courier')
                    ->datalist(array_keys(ShippingService::COURIERS))
                    ->required(),
                Forms\Components\TextInput::make('awb_number')
                    ->label('Tracking / AWB number')
                    ->required(),
                Forms\Components\TextInput::make('tracking_url')
                    ->label('Tracking link')
                    ->url()
                    ->placeholder('https://…'),
                Forms\Components\DatePicker::make('expected_delivery_at')
                    ->label('Expected delivery')
                    ->native(false)
                    ->minDate(today())
                    ->default(now()->addDays(4)),
                Forms\Components\Toggle::make('notify')
                    ->label('Email the customer')
                    ->default(true),
            ])
            ->action(function (array $data, ShippingService $shipping) {
                try {
                    $shipping->addManualTracking($this->record, $data);
                    $this->refreshRecord();
                    Notification::make()->title('Shipped! 🚚')->body('Tracking saved and the order is on its way.')->success()->send();
                } catch (Throwable $e) {
                    Notification::make()->title('Could not save tracking')->body($e->getMessage())->danger()->send();
                }
            });
    }

    protected function downloadPhotosAction(): Actions\Action
    {
        return Actions\Action::make('downloadPhotos')
            ->label('Download all photos (ZIP)')
            ->icon('heroicon-m-photo')
            ->visible(fn () => $this->record->hasPhotos())
            ->action(function (PhotoArchiveService $archive) {
                try {
                    $path = $archive->build($this->record);
                } catch (Throwable $e) {
                    Notification::make()->title('No photos to download')->body($e->getMessage())->warning()->send();

                    return null;
                }

                return response()->download($path, $this->record->order_number.'-photos.zip')->deleteFileAfterSend();
            });
    }

    protected function noteAction(): Actions\Action
    {
        return Actions\Action::make('note')
            ->label('Edit team note')
            ->icon('heroicon-m-pencil')
            ->fillForm(fn () => ['admin_note' => $this->record->admin_note])
            ->form([
                Forms\Components\MarkdownEditor::make('admin_note')
                    ->label('Team note')
                    ->toolbarButtons(['bold', 'italic', 'bulletList', 'link']),
            ])
            ->action(function (array $data) {
                $this->record->update(['admin_note' => $data['admin_note']]);
                Notification::make()->title('Note saved')->success()->send();
            });
    }

    protected function refundAction(): Actions\Action
    {
        return Actions\Action::make('refund')
            ->label('Refund')
            ->icon('heroicon-m-arrow-uturn-left')
            ->color('warning')
            ->modalIcon('heroicon-o-arrow-uturn-left')
            ->modalDescription(fn () => 'Up to '.inr($this->record->refundableAmount()).' can be refunded.')
            ->visible(fn () => AdminAccess::allows('reports')
                && in_array($this->record->payment_status, [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded], true))
            ->fillForm(fn () => [
                'amount' => $this->record->refundableAmount(),
                'manual' => ! RazorpayGateway::isConfigured(),
            ])
            ->form([
                Forms\Components\TextInput::make('amount')
                    ->numeric()
                    ->prefix('₹')
                    ->required()
                    ->minValue(1)
                    ->maxValue(fn () => $this->record->refundableAmount()),
                Forms\Components\TextInput::make('reason')
                    ->placeholder('e.g. Damaged in transit')
                    ->required(),
                Forms\Components\Toggle::make('manual')
                    ->label('Record a manual refund')
                    ->helperText(RazorpayGateway::isConfigured()
                        ? 'Turn on if you already refunded outside Razorpay (UPI, bank transfer).'
                        : 'Razorpay keys are not set in .env, so the refund is only recorded here.'),
            ])
            ->requiresConfirmation()
            ->action(function (array $data, RazorpayGateway $gateway) {
                try {
                    $gateway->refund($this->record, (float) $data['amount'], $data['reason'], (bool) $data['manual'], AdminAccess::admin());
                    $this->refreshRecord();
                    Notification::make()->title('Refund of '.inr($data['amount']).' recorded')->success()->send();
                } catch (Throwable $e) {
                    Notification::make()->title('Refund failed')->body($e->getMessage())->danger()->persistent()->send();
                }
            });
    }

    protected function cancelAction(): Actions\Action
    {
        return Actions\Action::make('cancel')
            ->label('Cancel order')
            ->icon('heroicon-m-x-circle')
            ->color('danger')
            ->visible(fn () => $this->record->status->canTransitionTo(OrderStatus::Cancelled))
            ->requiresConfirmation()
            ->modalHeading('Cancel this order?')
            ->modalDescription('Stock goes back on the shelf and the customer is told. Refund separately if they paid.')
            ->form([
                Forms\Components\TextInput::make('reason')->label('Reason')->required(),
            ])
            ->action(function (array $data, OrderStatusService $statuses) {
                $statuses->transition($this->record, OrderStatus::Cancelled, $data['reason'], true, AdminAccess::admin());
                $this->refreshRecord();
                Notification::make()->title('Order cancelled')->success()->send();
            });
    }

    protected function refreshRecord(): void
    {
        $this->record = $this->resolveRecord($this->record->getKey());
    }
}
