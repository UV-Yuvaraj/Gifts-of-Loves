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
        $this->app->scoped(\App\Services\Catalog::class);
    }

    public function boot(): void
    {
        // Catch typos in attribute names while developing.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // N+1 guard (CLAUDE.md rule 1): reading a relation that wasn't eager-loaded, on a model that came
        // from a list, fails the tests; while developing it is logged instead of breaking the page.
        Model::preventLazyLoading(! $this->app->isProduction());

        if (! $this->app->runningUnitTests()) {
            Model::handleLazyLoadingViolationUsing(fn (Model $model, string $relation) => logger()->warning(
                'N+1 query: '.$model::class.'::'.$relation.' was lazy-loaded. Add it to with() / load().'
            ));
        }

        // Admin tables: bigger pages to choose from. (Ticking the header box selects
        // the page; the "Select all N across every page" link then selects everything.)
        Table::configureUsing(fn (Table $table) => $table
            ->paginated([10, 25, 50, 100, 250])
            ->defaultPaginationPageOption(25));

        // Table thumbnails load as they scroll into view (CLAUDE.md rule 4).
        // Columns that add their own attributes must pass merge: true to keep these.
        \Filament\Tables\Columns\ImageColumn::configureUsing(fn (\Filament\Tables\Columns\ImageColumn $column) => $column
            ->extraImgAttributes(['loading' => 'lazy', 'decoding' => 'async'], merge: true));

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

    /** Storefront: shared header/footer data and other cached shop data, refreshed when the admin changes it. */
    private function configureShop(): void
    {
        \Illuminate\Support\Facades\View::composer(['layouts.shop', 'shop.contact', 'shop.home'], \App\View\Composers\ShopComposer::class);

        // Clear the shop caches when the admin changes their source data (CLAUDE.md rule 3).
        \App\Support\ShopCache::watch();
    }
}
