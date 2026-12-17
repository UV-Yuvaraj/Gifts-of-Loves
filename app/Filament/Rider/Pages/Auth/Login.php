<?php

namespace App\Filament\Rider\Pages\Auth;

use App\Models\DeliveryPartner;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/** Riders sign in with their mobile number and the password the team gave them. */
class Login extends BaseLogin
{
    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        $this->getPhoneFormComponent(),
                        $this->getPasswordFormComponent(),
                        $this->getRememberFormComponent()->default(true),
                    ])
                    ->statePath('data'),
            ),
        ];
    }

    protected function getPhoneFormComponent(): Component
    {
        return TextInput::make('phone')
            ->label('Mobile number')
            ->tel()
            ->prefix('+91')
            ->required()
            ->autocomplete('tel')
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1, 'inputmode' => 'numeric']);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'phone' => DeliveryPartner::normalisePhone($data['phone']),
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.phone' => 'That number and password don’t match, or your app access is off. Ask the studio team.',
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Rider sign in · Gifts of Loves';
    }

    public function getHeading(): string|Htmlable
    {
        return new HtmlString('<span class="gol-login-heading">Ready to ride<span class="gol-heart">♥</span></span>');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Sign in to see today’s deliveries.';
    }
}
