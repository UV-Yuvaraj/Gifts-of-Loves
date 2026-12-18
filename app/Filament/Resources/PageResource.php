<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** About, Shipping, Refund, Privacy, Terms… */
class PageResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'content';

    protected static ?string $model = Page::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $activeNavigationIcon = 'heroicon-s-document-text';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                Forms\Components\Section::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation) {
                                if ($operation === 'create' || ($get('slug') ?? '') === Str::slug((string) $old)) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        Forms\Components\RichEditor::make('content')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('pages'),
                    ]),
                Forms\Components\Group::make()
                    ->columnSpan(['lg' => 1])
                    ->extraAttributes(['class' => 'gol-aside'])
                    ->schema([
                        Forms\Components\Section::make('Publishing')
                            ->schema([
                                Forms\Components\TextInput::make('slug')
                                    ->label('Web address')
                                    ->prefix('/page/')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->alphaDash(),
                                Forms\Components\Toggle::make('is_active')->label('Published')->default(true),
                            ]),
                        Forms\Components\Section::make('Search engines')
                            ->collapsed()
                            ->schema([
                                Forms\Components\TextInput::make('seo_title')->maxLength(70),
                                Forms\Components\Textarea::make('seo_description')->rows(3)->maxLength(160),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Page $record) => '/page/'.$record->slug)
                    ->searchable(),
                Tables\Columns\ToggleColumn::make('is_active')->label('Published'),
                Tables\Columns\TextColumn::make('updated_at')->label('Last edited')->since()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->defaultSort('title');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
