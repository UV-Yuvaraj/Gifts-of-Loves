<?php

namespace App\Filament\Resources;

use App\Enums\ReviewStatus;
use App\Filament\Concerns\RestrictedToArea;
use App\Filament\Resources\ReviewResource\Pages;
use App\Models\Review;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;

class ReviewResource extends Resource
{
    use RestrictedToArea;

    protected static string $area = 'reviews';

    protected static ?string $model = Review::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $activeNavigationIcon = 'heroicon-s-star';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        // once(): Filament asks for the badge several times while building the menu.
        $count = once(fn () => Review::where('status', ReviewStatus::Pending)->count());

        return $count ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['product', 'user']))
            ->columns([
                Tables\Columns\TextColumn::make('rating')
                    ->label('Rating')
                    ->formatStateUsing(fn (int $state) => new HtmlString(
                        '<span class="text-gold-500 tracking-widest">'.str_repeat('★', $state).'</span>'
                        .'<span class="text-gray-300 dark:text-gray-600 tracking-widest">'.str_repeat('★', 5 - $state).'</span>'
                    ))
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Review $record) => str($record->body)->limit(110))
                    ->wrap()
                    ->searchable(['title', 'body']),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Product')
                    ->color('primary')
                    ->url(fn (Review $record) => $record->product ? ProductResource::getUrl('edit', ['record' => $record->product]) : null),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('By')
                    ->description(fn (Review $record) => $record->order_item_id ? '✓ Verified buyer' : null),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('created_at')->since()->sortable()->label('Posted'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(ReviewStatus::class),
                Tables\Filters\SelectFilter::make('rating')->options([5 => '5 ★', 4 => '4 ★', 3 => '3 ★', 2 => '2 ★', 1 => '1 ★']),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->icon('heroicon-m-check')
                    ->color('success')
                    ->iconButton()
                    ->tooltip('Approve')
                    ->visible(fn (Review $record) => $record->status !== ReviewStatus::Approved)
                    ->action(fn (Review $record) => $record->update(['status' => ReviewStatus::Approved])),
                Tables\Actions\Action::make('hide')
                    ->icon('heroicon-m-eye-slash')
                    ->color('gray')
                    ->iconButton()
                    ->tooltip('Hide')
                    ->visible(fn (Review $record) => $record->status !== ReviewStatus::Hidden)
                    ->action(fn (Review $record) => $record->update(['status' => ReviewStatus::Hidden])),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('approve')
                    ->icon('heroicon-m-check')
                    ->color('success')
                    ->action(fn (Collection $records) => $records->each->update(['status' => ReviewStatus::Approved]))
                    ->deselectRecordsAfterCompletion(),
                Tables\Actions\BulkAction::make('hide')
                    ->icon('heroicon-m-eye-slash')
                    ->action(fn (Collection $records) => $records->each->update(['status' => ReviewStatus::Hidden]))
                    ->deselectRecordsAfterCompletion(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateIcon('heroicon-o-star')
            ->emptyStateHeading('No reviews yet')
            ->emptyStateDescription('Delivered customers are invited to review. Their words show up here for approval.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageReviews::route('/'),
        ];
    }
}
