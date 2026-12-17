<?php

namespace App\Providers;

use App\Models\Admin;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Filament\Actions\MountableAction;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One per request: they remember the cart, offers and shipping rules while a page is built.
        $this->app->scoped(\App\Services\CartService::class);
        $this->app->scoped(\App\Services\PriceCalculator::class);
    }

    public function boot(): void
    {
        // Catch typos in attribute names while developing.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Admin tables: bigger pages to choose from. (Ticking the header box selects
        // the page; the "Select all N across every page" link then selects everything.)
        Table::configureUsing(fn (Table $table) => $table
            ->paginated([10, 25, 50, 100, 250])
            ->defaultPaginationPageOption(25));

        $this->configureFeedback();
        $this->configureShop();

        // Remember when each admin last signed in.
        Event::listen(Login::class, function (Login $event) {
            if (($event->guard === 'admin' && $event->user instanceof Admin)
                || ($event->guard === 'rider' && $event->user instanceof \App\Models\DeliveryPartner)) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });
    }

    /**
     * One look for every "it worked" and every "are you sure?" across both panels:
     * toasts drop in at the top centre (view: vendor/filament-notifications/notification),
     * and every confirmation dialog gets the gol-confirm design (theme.css).
     */
    private function configureFeedback(): void
    {
        Notifications::alignment(Alignment::Center);
        Notifications::verticalAlignment(VerticalAlignment::Start);

        MountableAction::configureUsing(fn (MountableAction $action) => $action->extraModalWindowAttributes(
            function (MountableAction $action): array {
                // requiresConfirmation() = centred dialog with an icon.
                if ($action->getModalAlignment() !== Alignment::Center || blank($action->getModalIcon())) {
                    return [];
                }

                $tone = $action->getModalIconColor() ?? $action->getColor();

                return ['class' => 'gol-confirm gol-confirm--'.(is_string($tone) ? $tone : 'primary')];
            },
            merge: true,
        ));

        $deleteCopy = 'It will be removed from the admin and the store. This can’t be undone.';
        \Filament\Actions\DeleteAction::configureUsing(fn ($action) => $action->modalDescription($deleteCopy), isImportant: true);
        \Filament\Tables\Actions\DeleteAction::configureUsing(fn ($action) => $action->modalDescription($deleteCopy), isImportant: true);
        \Filament\Tables\Actions\DeleteBulkAction::configureUsing(fn ($action) => $action->modalDescription(
            'Everything you ticked will be removed from the admin and the store. This can’t be undone.'
        ), isImportant: true);

        // Quick on/off switches in tables save instantly: say so.
        ToggleColumn::configureUsing(fn (ToggleColumn $column) => $column->afterStateUpdated(
            function ($record, $state) use ($column) {
                $name = $record?->name ?? $record?->title ?? $record?->code ?? null;

                Notification::make()
                    ->title('Updated successfully')
                    ->body(trim(strip_tags((string) $column->getLabel())).' turned '.($state ? 'on' : 'off').($name ? ' for '.$name : '').'.')
                    ->success()
                    ->send();
            }
        ));
    }

    /** Storefront: shared header/footer data, refreshed when the admin changes the menu or pages. */
    private function configureShop(): void
    {
        \Illuminate\Support\Facades\View::composer(['layouts.shop', 'shop.contact', 'shop.home'], \App\View\Composers\ShopComposer::class);

        foreach ([\App\Models\Category::class, \App\Models\Page::class, \App\Models\ProductCollection::class] as $model) {
            $model::saved(fn () => \Illuminate\Support\Facades\Cache::forget(\App\View\Composers\ShopComposer::CACHE_KEY));
            $model::deleted(fn () => \Illuminate\Support\Facades\Cache::forget(\App\View\Composers\ShopComposer::CACHE_KEY));
        }
    }
}
