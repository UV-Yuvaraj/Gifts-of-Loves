<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\RestrictedToArea;
use App\Models\Setting;
use App\Services\RazorpayGateway;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\HtmlString;

/**
 * Store settings (Super Admin). Secret keys are read from .env and shown
 * here only as "set / not set": they are never stored in the database.
 */
class Settings extends Page
{
    use RestrictedToArea;

    protected static string $area = 'settings';

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $activeNavigationIcon = 'heroicon-s-cog-6-tooth';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.form-page';

    protected ?string $subheading = 'How the shop introduces itself, charges tax and handles orders.';

    public ?array $data = [];

    private const BOOLEANS = ['gst_inclusive', 'cod_enabled'];

    public function mount(): void
    {
        $values = collect(Setting::DEFAULTS)
            ->except(['announcement_active', 'announcement_text', 'announcement_link', 'announcement_bg'])
            ->map(fn ($default, $key) => Setting::get($key))
            ->all();

        foreach (self::BOOLEANS as $key) {
            $values[$key] = Setting::bool($key);
        }

        $this->form->fill($values);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Tabs::make('settings')
                    ->persistTabInQueryString()
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Store')
                            ->icon('heroicon-m-building-storefront')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('store_name')->required(),
                                Forms\Components\TextInput::make('store_tagline'),
                                Forms\Components\TextInput::make('store_email')->email()->label('Support email'),
                                Forms\Components\TextInput::make('store_phone')->tel()->label('Support phone'),
                                Forms\Components\TextInput::make('whatsapp_number')
                                    ->tel()
                                    ->label('WhatsApp number')
                                    ->helperText('Shown as the floating WhatsApp button. With country code, e.g. 919876543210.'),
                                Forms\Components\TextInput::make('instagram_url')->url()->label('Instagram'),
                                Forms\Components\Textarea::make('store_address')->label('Business address')->rows(3)->columnSpanFull(),
                            ]),

                        Forms\Components\Tabs\Tab::make('Tax & invoices')
                            ->icon('heroicon-m-receipt-percent')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('gst_number')
                                    ->label('GSTIN')
                                    ->maxLength(15)
                                    ->regex('/^[0-9A-Z]{15}$/')
                                    ->validationMessages(['regex' => 'A GSTIN has 15 letters and numbers.'])
                                    ->placeholder('Leave empty if not registered'),
                                Forms\Components\Select::make('default_gst_rate')
                                    ->label('Default GST rate')
                                    ->options(['0' => '0%', '5' => '5%', '12' => '12%', '18' => '18%'])
                                    ->selectablePlaceholder(false),
                                Forms\Components\Toggle::make('gst_inclusive')
                                    ->label('Prices already include GST')
                                    ->helperText('Recommended. Customers see one final price.')
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('invoice_prefix')->required()->helperText('Invoices are numbered PREFIX-YEAR-00001.'),
                                Forms\Components\Textarea::make('invoice_footer')->rows(2),
                            ]),

                        Forms\Components\Tabs\Tab::make('Orders & stock')
                            ->icon('heroicon-m-archive-box')
                            ->columns(2)
                            ->schema([
                                Forms\Components\Toggle::make('cod_enabled')
                                    ->label('Cash on Delivery available')
                                    ->helperText('Still off for personalized items, and only for products that allow it.')
                                    ->live()
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('cod_fee')
                                    ->label('COD fee')
                                    ->numeric()
                                    ->prefix('₹')
                                    ->visible(fn (Forms\Get $get) => (bool) $get('cod_enabled')),
                                Forms\Components\TextInput::make('low_stock_threshold')
                                    ->label('Warn when stock is at or below')
                                    ->numeric()
                                    ->minValue(0)
                                    ->required(),
                                Forms\Components\TextInput::make('default_production_days')
                                    ->label('Default “ready in” days for made-to-order')
                                    ->numeric()
                                    ->minValue(1),
                                Forms\Components\TextInput::make('order_alert_email')
                                    ->label('Send new-order alerts to')
                                    ->email(),
                            ]),

                        Forms\Components\Tabs\Tab::make('Emails')
                            ->icon('heroicon-m-envelope')
                            ->schema([
                                Forms\Components\TextInput::make('email_signoff')->label('Sign-off line'),
                                Forms\Components\Textarea::make('email_footer')->label('Footer text')->rows(2),
                            ]),

                        Forms\Components\Tabs\Tab::make('Payments')
                            ->icon('heroicon-m-credit-card')
                            ->schema([
                                Forms\Components\Placeholder::make('razorpay')
                                    ->label('Razorpay')
                                    ->content(fn () => $this->paymentStatus()),
                            ]),
                    ]),
            ]);
    }

    protected function paymentStatus(): HtmlString
    {
        $row = fn (string $label, bool $ok) => '<div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-white/5">'
            .'<span>'.$label.'</span>'
            .($ok
                ? '<span class="text-success-600 dark:text-success-400 font-semibold">✓ Set</span>'
                : '<span class="text-danger-600 dark:text-danger-400 font-semibold">✗ Not set</span>')
            .'</div>';

        $mode = RazorpayGateway::mode();

        return new HtmlString(
            '<div class="max-w-xl text-sm">'
            .'<p class="mb-3 text-gray-500 dark:text-gray-400">For safety, payment keys live only in the server’s <code>.env</code> file and are never saved in the database or shown here.</p>'
            .$row('Key ID (RAZORPAY_KEY_ID)', filled(config('services.razorpay.key_id')))
            .$row('Key secret (RAZORPAY_KEY_SECRET)', filled(config('services.razorpay.key_secret')))
            .$row('Webhook secret (RAZORPAY_WEBHOOK_SECRET)', filled(config('services.razorpay.webhook_secret')))
            .'<p class="mt-3">Mode: <b class="'.($mode === 'live' ? 'text-success-600' : 'text-warning-600').'">'.ucfirst($mode).'</b></p>'
            .'</div>'
        );
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save settings')
                ->icon('heroicon-m-check')
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }

    public function save(): void
    {
        Setting::put($this->form->getState());

        Notification::make()->title('Settings saved')->success()->send();
    }
}
