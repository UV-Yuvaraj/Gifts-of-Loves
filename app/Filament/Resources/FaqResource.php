<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\FaqResource\Pages;
use App\Models\Faq;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;

class FaqResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'content';

    protected static ?string $model = Faq::class;

    protected static ?string $modelLabel = 'FAQ';

    protected static ?string $pluralModelLabel = 'FAQs';

    protected static ?string $navigationLabel = 'FAQ';

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $activeNavigationIcon = 'heroicon-s-question-mark-circle';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                Forms\Components\TextInput::make('question')->required()->maxLength(255),
                Forms\Components\Textarea::make('answer')->required()->rows(5),
                Forms\Components\Toggle::make('is_active')->label('Show on the shop')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('question')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Faq $record) => str($record->answer)->limit(120))
                    ->wrap()
                    ->searchable(['question', 'answer']),
                Tables\Columns\ToggleColumn::make('is_active')->label('Show'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageFaqs::route('/'),
        ];
    }
}
