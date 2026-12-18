<?php

namespace App\Filament\Resources;

use App\Enums\BannerPosition;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use App\Rules\SafeLink;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;

class BannerResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'content';

    protected static ?string $model = Banner::class;

    protected static ?string $navigationLabel = 'Home banners';

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $activeNavigationIcon = 'heroicon-s-photo';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\FileUpload::make('image')
                    ->label('Desktop image (wide, ~1920×700)')
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatios(['16:6', '16:9'])
                    ->maxSize(4096)
                    ->disk('public')
                    ->directory('banners')
                    ->visibility('public')
                    ->required(),
                Forms\Components\FileUpload::make('mobile_image')
                    ->label('Mobile image (tall, ~800×1000)')
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatios(['4:5', '1:1'])
                    ->maxSize(4096)
                    ->disk('public')
                    ->directory('banners')
                    ->visibility('public'),
                Forms\Components\TextInput::make('title')->required()->maxLength(255)->placeholder('e.g. Love, framed'),
                Forms\Components\TextInput::make('subtitle')->maxLength(255)->placeholder('e.g. Valentine’s Day Edition is here'),
                Forms\Components\TextInput::make('button_text')->placeholder('Shop now')->maxLength(40),
                Forms\Components\TextInput::make('link')->maxLength(255)->rule(new SafeLink)->placeholder('/collection/valentines-day-edition'),
                Forms\Components\Select::make('position')
                    ->options(BannerPosition::class)
                    ->default(BannerPosition::HomeHero->value)
                    ->selectablePlaceholder(false)
                    ->required(),
                Forms\Components\Toggle::make('is_active')->label('Show')->default(true)->inline(false),
                Forms\Components\DateTimePicker::make('starts_at')->label('Show from')->native(false)->seconds(false),
                Forms\Components\DateTimePicker::make('ends_at')->label('Hide after')->native(false)->seconds(false)->after('starts_at'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('')
                    ->disk('public')
                    ->width(180)
                    ->height(68)
                    ->extraImgAttributes(['class' => 'rounded-xl object-cover shadow-sm'], merge: true),
                Tables\Columns\TextColumn::make('title')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Banner $record) => $record->subtitle)
                    ->searchable(),
                Tables\Columns\TextColumn::make('position')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('state')
                    ->label('Status')
                    ->state(fn (Banner $record) => ucfirst($record->state))
                    ->badge()
                    ->color(fn (Banner $record) => match ($record->state) {
                        'active' => 'success',
                        'scheduled' => 'info',
                        default => 'gray',
                    })
                    ->description(fn (Banner $record) => $record->ends_at ? 'until '.$record->ends_at->format('j M') : null),
                Tables\Columns\ToggleColumn::make('is_active')->label('Show'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('position')->options(BannerPosition::class),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton()->modalWidth('3xl'),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->emptyStateIcon('heroicon-o-photo')
            ->emptyStateHeading('No banners yet')
            ->emptyStateDescription('The home page slider is the shop window. Add a beautiful first banner.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBanners::route('/'),
        ];
    }
}
