<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Filament\Resources\CustomerResource;
use App\Models\Setting;
use App\Models\User;
use App\Services\BirthdayWishService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

/**
 * @property User $record
 */
class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('birthdayWish')
                ->label('Send birthday wish')
                ->icon('heroicon-m-cake')
                ->color('gold')
                ->outlined()
                ->visible(fn () => $this->record->date_of_birth !== null)
                ->requiresConfirmation()
                ->modalIcon('heroicon-o-cake')
                ->modalHeading(fn () => 'Wish '.$this->record->name.' now?')
                ->modalDescription(fn () => 'Sends the birthday message from Settings → Birthdays by '
                    .match (Setting::get('birthday_channel')) { 'sms' => 'SMS', 'both' => 'email and SMS', default => 'email' }
                    .'. The automatic wish will not repeat this year.')
                ->action(function (BirthdayWishService $wishes) {
                    $wishes->send($this->record)
                        ? Notification::make()->title('Birthday wish sent 🎂')->success()->send()
                        : Notification::make()->title('Nothing was sent')->body('This customer has no email/phone for the chosen channel, or SMS is not set up.')->warning()->send();
                }),
            Actions\EditAction::make()->color('gray'),
            CustomerResource::blockAction(Actions\Action::make('toggleBlock')),
        ];
    }
}
