<?php

namespace App\Filament\Resources;

use App\Enums\AdminRole;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\AdminResource\Pages;
use App\Models\Admin;
use App\Support\AdminAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;

/** Staff & Roles: Super Admin only (ARCHITECTURE.md §3.3). */
class AdminResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'staff';

    protected static ?string $model = Admin::class;

    protected static ?string $modelLabel = 'team member';

    protected static ?string $navigationLabel = 'Staff & roles';

    protected static ?string $slug = 'staff';

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $activeNavigationIcon = 'heroicon-s-key';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 2;

    protected static function isSelf(?Admin $record): bool
    {
        return $record && $record->is(AdminAccess::admin());
    }

    public static function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(255),
                Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                Forms\Components\Radio::make('role')
                    ->options(AdminRole::class)
                    ->default(AdminRole::OrderStaff->value)
                    ->required()
                    ->disabled(fn (?Admin $record) => static::isSelf($record))
                    ->helperText(fn (?Admin $record) => static::isSelf($record) ? 'You can’t change your own role.' : null)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->rule('min:8')
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Leave empty to keep the current password.' : 'At least 8 characters.'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Can sign in')
                    ->default(true)
                    ->inline(false)
                    ->disabled(fn (?Admin $record) => static::isSelf($record)),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->size(40)
                    ->state(fn (Admin $record) => filament()->getUserAvatarUrl($record)),
                Tables\Columns\TextColumn::make('name')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Admin $record) => $record->email.(static::isSelf($record) ? ' · you' : ''))
                    ->searchable(['name', 'email']),
                Tables\Columns\TextColumn::make('role')
                    ->badge()
                    ->description(fn (Admin $record) => $record->role?->getDescription()),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('last_login_at')
                    ->label('Last sign-in')
                    ->since()
                    ->placeholder('Never'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()
                    ->iconButton()
                    ->hidden(fn (Admin $record) => static::isSelf($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAdmins::route('/'),
        ];
    }
}
