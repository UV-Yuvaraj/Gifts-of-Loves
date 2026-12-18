<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\RestrictedToArea;
use App\Models\Setting;
use App\Rules\SafeLink;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\HtmlString;

/** The thin strip at the very top of every shop page. */
class AnnouncementBar extends Page
{
    use RestrictedToArea;

    protected static string $area = 'content';

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $activeNavigationIcon = 'heroicon-s-megaphone';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Announcement bar';

    protected static string $view = 'filament.pages.form-page';

    protected ?string $subheading = 'The thin strip above every shop page. Perfect for offers and festive notes.';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'announcement_active' => Setting::bool('announcement_active'),
            'announcement_text' => Setting::get('announcement_text'),
            'announcement_link' => Setting::get('announcement_link'),
            'announcement_bg' => Setting::get('announcement_bg'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Section::make()
                    ->columns(2)
                    ->schema([
                        Forms\Components\Placeholder::make('preview')
                            ->label('Preview')
                            ->columnSpanFull()
                            ->content(fn (Get $get) => new HtmlString(
                                '<div class="rounded-xl px-4 py-2.5 text-center text-sm font-medium text-white shadow-inner transition '.($get('announcement_active') ? '' : 'opacity-40 grayscale').'" style="background:'.e($get('announcement_bg') ?: '#9f1239').'">'
                                .e($get('announcement_text') ?: 'Your announcement appears here')
                                .($get('announcement_link') ? ' <span class="underline underline-offset-2">Shop now →</span>' : '')
                                .'</div>'
                            )),
                        Forms\Components\Toggle::make('announcement_active')
                            ->label('Show the bar')
                            ->live()
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('announcement_text')
                            ->label('Message')
                            ->maxLength(140)
                            ->live(debounce: 400)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('announcement_link')
                            ->label('Link (optional)')
                            ->maxLength(255)
                            ->rule(new SafeLink)
                            ->placeholder('/collection/valentines-day-edition')
                            ->live(onBlur: true),
                        Forms\Components\ColorPicker::make('announcement_bg')
                            ->label('Background')
                            ->live(),
                    ]),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')->label('Save')->icon('heroicon-m-check')->submit('save')->keyBindings(['mod+s']),
        ];
    }

    public function save(): void
    {
        Setting::put($this->form->getState());

        Notification::make()->title('Announcement bar updated')->success()->send();
    }
}
