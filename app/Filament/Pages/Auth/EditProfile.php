<?php

namespace App\Filament\Pages\Auth;

use App\Models\Admin;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Auth\EditProfile as BaseEditProfile;
use Illuminate\Support\HtmlString;

/**
 * "My profile" for staff: photo, name, email, phone, and a password change
 * that asks for the current password first.
 */
class EditProfile extends BaseEditProfile
{
    public function getTitle(): string
    {
        return 'My profile';
    }

    public function getSubheading(): ?string
    {
        return 'How you appear to the team, and how you sign in.';
    }

    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->operation('edit')
                    ->model($this->getUser())
                    ->statePath('data'),
            ),
        ];
    }

    public function form(Form $form): Form
    {
        return $form
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                Forms\Components\Section::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Forms\Components\FileUpload::make('avatar')
                            ->hiddenLabel()
                            ->image()
                            ->avatar()
                            ->imageEditor()
                            ->circleCropper()
                            ->disk('public')
                            ->directory('staff')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->alignCenter(),
                        Forms\Components\Placeholder::make('role')
                            ->hiddenLabel()
                            ->content(function () {
                                /** @var Admin $admin */
                                $admin = $this->getUser();

                                return new HtmlString(
                                    '<div class="text-center">'
                                    .'<p class="gol-display text-xl font-semibold text-gray-950 dark:text-white">'.e($admin->name).'</p>'
                                    .'<p class="mt-1 text-sm font-semibold text-primary-600 dark:text-primary-400">'.e($admin->role?->getLabel()).'</p>'
                                    .'<p class="mt-1 text-xs text-gray-500 dark:text-gray-400">'.e($admin->role?->getDescription()).'</p>'
                                    .($admin->last_login_at ? '<p class="mt-3 text-xs text-gray-400">Last sign-in '.e($admin->last_login_at->diffForHumans()).'</p>' : '')
                                    .'</div>'
                                );
                            }),
                    ]),

                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Forms\Components\Section::make('Your details')
                            ->icon('heroicon-o-user')
                            ->columns(2)
                            ->schema([
                                $this->getNameFormComponent(),
                                $this->getEmailFormComponent(),
                                Forms\Components\TextInput::make('phone')
                                    ->label('Mobile')
                                    ->tel()
                                    ->maxLength(20)
                                    ->prefix('+91'),
                            ]),

                        Forms\Components\Section::make('Change password')
                            ->icon('heroicon-o-lock-closed')
                            ->description('Leave empty to keep your current password.')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('current_password')
                                    ->label('Current password')
                                    ->password()
                                    ->revealable()
                                    ->required(fn (Forms\Get $get) => filled($get('password')))
                                    ->rule('current_password:admin', fn (Forms\Get $get) => filled($get('password')))
                                    ->dehydrated(false)
                                    ->autocomplete('current-password')
                                    ->columnSpanFull(),
                                $this->getPasswordFormComponent(),
                                $this->getPasswordConfirmationFormComponent(),
                            ]),
                    ]),
            ]);
    }
}
