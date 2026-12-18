<?php

namespace App\Filament\Rider\Pages;

use App\Enums\DeliveryEvent;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DeliveryPartner;
use App\Models\Order;
use App\Services\DeliveryAssignmentService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Throwable;

/**
 * The rider's home screen (phone-first): their orders as cards, with one big
 * button for the next step. A rider only ever sees and changes their own orders.
 */
class MyDeliveries extends Dashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'My deliveries';

    protected static string $view = 'filament.rider.my-deliveries';

    #[Url]
    public string $tab = 'today';

    public const TABS = [
        'today' => 'To deliver',
        'upcoming' => 'Coming up',
        'done' => 'Done',
    ];

    public const ATTEMPT_REASONS = [
        'Customer not at home',
        'Phone not reachable',
        'Address not found',
        'Customer asked to come later',
        'Customer refused the parcel',
    ];

    public function getTitle(): string|Htmlable
    {
        return 'Hi, '.str($this->rider()->name)->before(' ').' 👋';
    }

    public function getSubheading(): ?string
    {
        return now()->format('l, j F');
    }

    public function getWidgets(): array
    {
        return [];
    }

    public function rider(): DeliveryPartner
    {
        /** @var DeliveryPartner $rider */
        $rider = Filament::auth()->user();

        return $rider;
    }

    protected function mine(): Builder
    {
        return Order::query()->where('delivery_partner_id', $this->rider()->id);
    }

    /** @return array<OrderStatus> */
    protected static function statusesFor(string $tab): array
    {
        return match ($tab) {
            'upcoming' => [OrderStatus::Confirmed, OrderStatus::WaitingForPhotos, OrderStatus::BeingMade],
            'done' => [OrderStatus::Delivered],
            default => [OrderStatus::ReadyToShip, OrderStatus::Shipped, OrderStatus::OutForDelivery],
        };
    }

    public function getOrdersProperty(): Collection
    {
        return $this->mine()
            ->whereIn('status', collect(static::statusesFor($this->tab))->map->value)
            ->when($this->tab === 'done', fn (Builder $query) => $query->where('delivered_at', '>=', now()->subDays(14)))
            ->with(['items.product', 'deliveryLogs', 'user', 'latestShipment'])
            ->get()
            // Done: newest first. Otherwise: earliest promised date first, then what's furthest along.
            ->sortBy($this->tab === 'done'
                ? [fn (Order $a, Order $b) => $b->delivered_at <=> $a->delivered_at]
                : [
                    fn (Order $a, Order $b) => $a->deliver_by <=> $b->deliver_by,
                    fn (Order $a, Order $b) => static::stage($a) <=> static::stage($b),
                ])
            ->values();
    }

    protected static function stage(Order $order): int
    {
        return match ($order->status) {
            OrderStatus::OutForDelivery => 0,
            OrderStatus::Shipped => 1,
            OrderStatus::ReadyToShip => 2,
            default => 3,
        };
    }

    /** @return array<string, int> */
    public function getCountsProperty(): array
    {
        return collect(self::TABS)->keys()->mapWithKeys(fn (string $tab) => [
            $tab => $this->mine()
                ->whereIn('status', collect(static::statusesFor($tab))->map->value)
                ->when($tab === 'done', fn (Builder $query) => $query->where('delivered_at', '>=', now()->subDays(14)))
                ->count(),
        ])->all();
    }

    /** @return array{pickup: int, road: int, today: int, cash: float} */
    public function getSummaryProperty(): array
    {
        $open = $this->mine()->whereIn('status', collect(static::statusesFor('today'))->map->value)->get();

        return [
            'pickup' => $open->where('status', OrderStatus::ReadyToShip)->count(),
            'road' => $open->whereIn('status', [OrderStatus::Shipped, OrderStatus::OutForDelivery])->count(),
            'today' => $this->mine()->where('status', OrderStatus::Delivered)->whereDate('delivered_at', today())->count(),
            'cash' => (float) $open->filter(fn (Order $order) => static::cashToCollect($order) > 0)->sum(fn (Order $order) => static::cashToCollect($order)),
        ];
    }

    public static function cashToCollect(Order $order): float
    {
        if ($order->payment_method !== 'cod' || $order->payment_status === PaymentStatus::Paid) {
            return 0;
        }

        return (float) $order->grand_total + ($order->open_box_delivery ? (float) $order->open_box_fee : 0);
    }

    public function setTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'today';
    }

    // ── Actions (each gets the order id; the order must be the rider's own) ──

    /** @var array<int, Order> orders already loaded in this request (modal title, form and action all ask) */
    protected array $loadedOrders = [];

    protected function order(array $arguments): Order
    {
        $id = (int) ($arguments['order'] ?? 0);

        return $this->loadedOrders[$id] ??= $this->mine()->with('deliveryPartner')->findOrFail($id);
    }

    protected function step(Order $order, DeliveryEvent $event, ?string $note = null): void
    {
        try {
            app(DeliveryAssignmentService::class)->record($order, $event, $note, rider: $this->rider());

            Notification::make()->title($event->getLabel())->body($order->order_number)->success()->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->title('Could not save')->body($e->getMessage())->danger()->send();
        }
    }

    public function pickedUpAction(): Action
    {
        return Action::make('pickedUp')
            ->label('Picked up')
            ->icon('heroicon-m-archive-box-arrow-down')
            ->color('violet')
            ->size('lg')
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-archive-box-arrow-down')
            ->modalHeading(fn (array $arguments) => 'Picked up '.$this->order($arguments)->order_number.'?')
            ->modalDescription('Check the parcel is sealed and the label matches.')
            ->modalSubmitActionLabel('Yes, I have it')
            ->action(fn (array $arguments) => $this->step($this->order($arguments), DeliveryEvent::PickedUp));
    }

    public function onTheWayAction(): Action
    {
        return Action::make('onTheWay')
            ->label('Start delivery')
            ->icon('heroicon-m-truck')
            ->color('sky')
            ->size('lg')
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-truck')
            ->modalHeading('Heading to the customer now?')
            ->modalDescription('The customer gets an “arriving today” message.')
            ->modalSubmitActionLabel('Start')
            ->action(fn (array $arguments) => $this->step($this->order($arguments), DeliveryEvent::OutForDelivery));
    }

    public function deliveredAction(): Action
    {
        return Action::make('delivered')
            ->label('Delivered')
            ->icon('heroicon-m-check-badge')
            ->color('success')
            ->size('lg')
            ->modalIcon('heroicon-o-home')
            ->modalHeading(fn (array $arguments) => 'Delivered '.$this->order($arguments)->order_number.'?')
            ->modalSubmitActionLabel('Mark delivered')
            ->form(fn (array $arguments) => array_filter([
                ($order = $this->order($arguments))->open_box_delivery && ! $order->open_box_result
                    ? Forms\Components\Checkbox::make('open_box_ok')
                        ->label('Opened the box with the customer and they accepted it')
                        ->accepted()
                        ->validationMessages(['accepted' => 'Open-box order: open it with the customer first. If they refuse it, use “Customer rejected it”.'])
                    : null,
                ($cash = static::cashToCollect($order)) > 0
                    ? Forms\Components\Checkbox::make('cash_ok')
                        ->label('I collected '.inr($cash).' cash')
                        ->accepted()
                    : null,
                Forms\Components\TextInput::make('note')
                    ->label('Note (optional)')
                    ->placeholder('e.g. Handed to the neighbour, Flat 4B'),
            ]))
            ->action(function (array $arguments, array $data) {
                $order = $this->order($arguments);
                $delivery = app(DeliveryAssignmentService::class);

                if ($order->open_box_delivery && ! $order->open_box_result) {
                    $delivery->record($order, DeliveryEvent::OpenBoxAccepted, rider: $this->rider());
                }

                if (($cash = static::cashToCollect($order)) > 0) {
                    $order->forceFill(['payment_status' => PaymentStatus::Paid])->save();
                    $delivery->log($order, DeliveryEvent::Note, 'Cash collected: '.inr($cash), partner: $this->rider(), source: 'rider');
                }

                $this->step($order->fresh(), DeliveryEvent::Delivered, $data['note'] ?? null);
            });
    }

    public function notDeliveredAction(): Action
    {
        return Action::make('notDelivered')
            ->label('Couldn’t deliver')
            ->icon('heroicon-m-phone-x-mark')
            ->color('warning')
            ->outlined()
            ->modalHeading('What happened?')
            ->modalSubmitActionLabel('Save')
            ->form([
                Forms\Components\Radio::make('reason')
                    ->hiddenLabel()
                    ->options(array_combine(self::ATTEMPT_REASONS, self::ATTEMPT_REASONS))
                    ->required(),
                Forms\Components\TextInput::make('note')->label('More details (optional)'),
            ])
            ->action(fn (array $arguments, array $data) => $this->step(
                $this->order($arguments),
                DeliveryEvent::Attempted,
                trim($data['reason'].(filled($data['note'] ?? null) ? ' · '.$data['note'] : '')),
            ));
    }

    public function openBoxRejectedAction(): Action
    {
        return Action::make('openBoxRejected')
            ->label('Customer rejected it')
            ->icon('heroicon-m-hand-thumb-down')
            ->color('danger')
            ->outlined()
            ->modalHeading('Customer rejected the gift at the door')
            ->modalDescription('Bring the parcel back to the studio. The team is told right away.')
            ->form([
                Forms\Components\Textarea::make('note')
                    ->label('Why?')
                    ->required()
                    ->rows(2)
                    ->placeholder('e.g. Photo print is blurry, name spelled wrong'),
            ])
            ->action(fn (array $arguments, array $data) => $this->step($this->order($arguments), DeliveryEvent::OpenBoxRejected, $data['note']));
    }

    public function returnedAction(): Action
    {
        return Action::make('returned')
            ->label('Brought back to studio')
            ->icon('heroicon-m-arrow-uturn-left')
            ->color('gray')
            ->outlined()
            ->requiresConfirmation()
            ->modalHeading('Parcel back at the studio?')
            ->form([
                Forms\Components\TextInput::make('note')->label('Note (optional)'),
            ])
            ->action(fn (array $arguments, array $data) => $this->step($this->order($arguments), DeliveryEvent::Returned, $data['note'] ?? null));
    }

    public function noteAction(): Action
    {
        return Action::make('note')
            ->label('Add note')
            ->icon('heroicon-m-chat-bubble-left-ellipsis')
            ->color('gray')
            ->link()
            ->modalHeading('Note for the team')
            ->form([
                Forms\Components\Textarea::make('note')->hiddenLabel()->required()->rows(3),
            ])
            ->action(fn (array $arguments, array $data) => $this->step($this->order($arguments), DeliveryEvent::Note, $data['note']));
    }
}
