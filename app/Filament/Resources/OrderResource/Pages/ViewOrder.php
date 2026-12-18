<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\DeliveryEvent;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\DeliveryPartnerResource\RelationManagers\ReviewsRelationManager;
use App\Filament\Resources\OrderResource;
use App\Models\DeliveryPartner;
use App\Models\DeliveryReview;
use App\Models\Order;
use App\Models\Setting;
use App\Services\DeliveryAssignmentService;
use App\Services\DeliveryDateService;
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

        return $order->load(['user', 'items.personalizations', 'statusHistory.changedBy', 'payments', 'refunds', 'shipments.events', 'invoice', 'deliveryPartner', 'deliveryLogs.admin', 'deliveryLogs.partner', 'deliveryReview']);
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->updateStatusAction(),
            $this->addTrackingAction(),
            Actions\ActionGroup::make([
                $this->assignRiderAction(),
                $this->deliveryStepAction(),
                $this->deliveryDateAction(),
                $this->openBoxAction(),
                $this->deliveryFeedbackAction(),
            ])
                ->label('Delivery')
                ->icon('heroicon-m-map-pin')
                ->button()
                ->color('sky'),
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
                    ->maxLength(80)
                    ->required(),
                Forms\Components\TextInput::make('awb_number')
                    ->label('Tracking / AWB number')
                    ->maxLength(60)
                    ->required(),
                Forms\Components\TextInput::make('tracking_url')
                    ->label('Tracking link')
                    ->url()
                    ->maxLength(500)
                    ->placeholder('https://…'),
                Forms\Components\DatePicker::make('expected_delivery_at')
                    ->label('Expected delivery')
                    ->native(false)
                    ->minDate(today())
                    ->default(fn () => $this->record->deliver_by?->isFuture() ? $this->record->deliver_by : now()->addDays(2)),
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
                    ->maxLength(255)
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

    protected function assignRiderAction(): Actions\Action
    {
        return Actions\Action::make('assignRider')
            ->label(fn () => $this->record->delivery_partner_id ? 'Change rider' : 'Assign rider')
            ->icon('heroicon-m-user-plus')
            ->modalHeading('Who delivers this order?')
            ->modalDescription(fn () => 'Ships to pincode '.($this->record->shipping_pincode ?? '—')
                .(($auto = DeliveryPartner::forPincode($this->record->shipping_pincode)) ? " · usually {$auto->name}" : ' · nobody covers it yet'))
            ->fillForm(fn () => ['delivery_partner_id' => $this->record->delivery_partner_id])
            ->form([
                Forms\Components\Select::make('delivery_partner_id')
                    ->label('Rider')
                    ->placeholder('No rider')
                    ->options(fn () => DeliveryPartner::active()
                        ->withCount('openOrders')
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (DeliveryPartner $rider) => [$rider->id => "{$rider->name} · {$rider->open_orders_count} on hand".($rider->rating_count ? ' · ★ '.number_format((float) $rider->rating_avg, 1) : '')]))
                    ->searchable(),
                Forms\Components\TextInput::make('note')->label('Note (optional)'),
            ])
            ->action(function (array $data, DeliveryAssignmentService $delivery) {
                $rider = filled($data['delivery_partner_id']) ? DeliveryPartner::find($data['delivery_partner_id']) : null;
                $delivery->assign($this->record, $rider, $data['note'] ?? null, AdminAccess::admin());
                $this->refreshRecord();
                Notification::make()->title($rider ? "Given to {$rider->name}" : 'Rider removed')->success()->send();
            });
    }

    protected function deliveryStepAction(): Actions\Action
    {
        return Actions\Action::make('deliveryStep')
            ->label('Log a delivery step')
            ->icon('heroicon-m-clipboard-document-check')
            ->modalHeading('What happened on the road?')
            ->modalDescription('“Out for delivery” and “Delivered” also update the order status and email the customer.')
            ->form([
                Forms\Components\Radio::make('event')
                    ->hiddenLabel()
                    ->options(collect(DeliveryEvent::manual())
                        ->reject(fn (DeliveryEvent $event) => ! $this->record->open_box_delivery && in_array($event, [DeliveryEvent::OpenBoxAccepted, DeliveryEvent::OpenBoxRejected], true))
                        ->mapWithKeys(fn (DeliveryEvent $event) => [$event->value => $event->getLabel()]))
                    ->required()
                    ->columns(2),
                Forms\Components\Textarea::make('note')
                    ->label('Note')
                    ->rows(2)
                    ->placeholder('e.g. Customer not home, will retry tomorrow 11 AM'),
            ])
            ->action(function (array $data, DeliveryAssignmentService $delivery) {
                $event = DeliveryEvent::from($data['event']);
                $delivery->record($this->record, $event, $data['note'] ?? null, AdminAccess::admin());
                $this->refreshRecord();
                Notification::make()->title($event->getLabel())->body('Saved in the delivery log.')->success()->send();
            });
    }

    protected function deliveryDateAction(): Actions\Action
    {
        return Actions\Action::make('deliveryDate')
            ->label('Change “deliver by” date')
            ->icon('heroicon-m-calendar-days')
            ->visible(fn () => $this->record->delivered_at === null)
            ->modalHeading('When should this reach the customer?')
            ->modalDescription(fn () => 'Worked out from the items: '.app(DeliveryDateService::class)->estimate($this->record)->format('l, j M').'. The rider sees this date.')
            ->fillForm(fn () => ['expected_delivery_at' => $this->record->deliver_by])
            ->form([
                Forms\Components\DatePicker::make('expected_delivery_at')
                    ->label('Deliver by')
                    ->native(false)
                    ->displayFormat('D, j M Y')
                    ->required(),
                Forms\Components\TextInput::make('note')->label('Reason (optional)')->placeholder('e.g. Customer asked for Saturday'),
            ])
            ->action(function (array $data, DeliveryAssignmentService $delivery) {
                $date = \Illuminate\Support\Carbon::parse($data['expected_delivery_at']);
                $this->record->update(['expected_delivery_at' => $date]);
                $delivery->log($this->record, DeliveryEvent::Note, 'Deliver-by date set to '.$date->format('D, j M').(filled($data['note'] ?? null) ? ' · '.$data['note'] : ''), AdminAccess::admin());
                $this->refreshRecord();
                Notification::make()->title('Deliver by '.$date->format('l, j M'))->success()->send();
            });
    }

    protected function openBoxAction(): Actions\Action
    {
        return Actions\Action::make('openBox')
            ->label(fn () => $this->record->open_box_delivery ? 'Open-box: turn off' : 'Open-box: turn on')
            ->icon('heroicon-m-cube-transparent')
            // Turning it on needs every gift in the parcel to allow it (set on each product).
            ->disabled(fn () => ! $this->record->open_box_delivery && ! $this->record->openBoxAvailable())
            ->tooltip(fn () => $this->record->open_box_delivery || $this->record->openBoxAvailable() ? null : (
                Setting::get('open_box_enabled') == '1'
                    ? 'Not for this order: '.$this->record->openBoxBlockers()->implode(', ').' can’t be opened at the door (see the product’s Open-box setting).'
                    : 'Open-box is switched off in Settings › Delivery.'
            ))
            ->modalHeading('Open-box delivery')
            ->modalDescription('The rider opens the parcel in front of the customer, who checks it before accepting. Changing the fee here does not change what was already paid: collect any difference at the door.')
            ->fillForm(fn () => [
                'open_box_delivery' => ! $this->record->open_box_delivery,
                'open_box_fee' => $this->record->open_box_delivery ? $this->record->open_box_fee : $this->record->openBoxDefaultFee(),
            ])
            ->form([
                Forms\Components\Toggle::make('open_box_delivery')->label('Open-box delivery for this order')->live(),
                Forms\Components\TextInput::make('open_box_fee')
                    ->label('Fee')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('₹')
                    ->helperText('Suggested from the gifts in this order. 0 = free.')
                    ->visible(fn (Forms\Get $get) => (bool) $get('open_box_delivery')),
            ])
            ->action(function (array $data, DeliveryAssignmentService $delivery) {
                $on = (bool) $data['open_box_delivery'];
                $this->record->update([
                    'open_box_delivery' => $on,
                    'open_box_fee' => $on ? (float) ($data['open_box_fee'] ?? 0) : 0,
                    'open_box_result' => $on ? $this->record->open_box_result : null,
                ]);
                $delivery->log($this->record, DeliveryEvent::Note, $on
                    ? 'Open-box delivery turned on'.((float) ($data['open_box_fee'] ?? 0) > 0 ? ' · fee '.inr($data['open_box_fee']) : ' · free')
                    : 'Open-box delivery turned off', AdminAccess::admin());
                $this->refreshRecord();
                Notification::make()->title($on ? 'Open-box delivery on' : 'Open-box delivery off')->success()->send();
            });
    }

    protected function deliveryFeedbackAction(): Actions\Action
    {
        return Actions\Action::make('deliveryFeedback')
            ->label('Customer’s delivery rating')
            ->icon('heroicon-m-star')
            ->visible(fn () => $this->record->delivery_partner_id !== null)
            ->modalHeading(fn () => 'How was the delivery by '.$this->record->deliveryPartner?->name.'?')
            ->fillForm(fn () => [
                'rating' => $this->record->deliveryReview?->rating ?? 5,
                'comment' => $this->record->deliveryReview?->comment,
            ])
            ->form([
                ReviewsRelationManager::ratingField(),
                Forms\Components\Textarea::make('comment')->label('What the customer said')->rows(3),
            ])
            ->action(function (array $data) {
                DeliveryReview::updateOrCreate(
                    ['order_id' => $this->record->id],
                    [
                        'delivery_partner_id' => $this->record->delivery_partner_id,
                        'user_id' => $this->record->user_id,
                        'rating' => (int) $data['rating'],
                        'comment' => $data['comment'] ?? null,
                    ],
                );
                $this->refreshRecord();
                Notification::make()->title('Delivery rating saved')->success()->send();
            });
    }

    protected function refreshRecord(): void
    {
        $this->record = $this->resolveRecord($this->record->getKey());
    }
}
