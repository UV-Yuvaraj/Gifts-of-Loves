<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return $this->getRecord()->status->getLabel().' · '.$this->getRecord()->stockLabel();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('storefront')
                ->label('View in shop')
                ->icon('heroicon-m-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => url('/product/'.$this->getRecord()->slug))
                ->openUrlInNewTab(),
            Actions\ActionGroup::make([
                Actions\Action::make('duplicate')
                    ->icon('heroicon-m-document-duplicate')
                    ->requiresConfirmation()
                    ->action(function () {
                        $copy = ProductResource::duplicate($this->getRecord());
                        Notification::make()->title('Draft copy created')->success()->send();
                        $this->redirect(ProductResource::getUrl('edit', ['record' => $copy]), navigate: true);
                    }),
                Actions\DeleteAction::make(),
            ]),
        ];
    }
}
