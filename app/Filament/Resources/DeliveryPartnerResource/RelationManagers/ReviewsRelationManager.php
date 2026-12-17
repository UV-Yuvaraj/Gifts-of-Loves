<?php

namespace App\Filament\Resources\DeliveryPartnerResource\RelationManagers;

use App\Filament\Resources\OrderResource;
use App\Models\DeliveryReview;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    protected static ?string $title = 'Reviews';

    protected static ?string $icon = 'heroicon-m-star';

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function ratingField(): Forms\Components\ToggleButtons
    {
        return Forms\Components\ToggleButtons::make('rating')
            ->label('Rating')
            ->options([1 => '★', 2 => '★★', 3 => '★★★', 4 => '★★★★', 5 => '★★★★★'])
            ->colors([1 => 'danger', 2 => 'warning', 3 => 'gray', 4 => 'gold', 5 => 'success'])
            ->default(5)
            ->inline()
            ->required();
    }

    public function form(Form $form): Form
    {
        return $form->columns(1)->schema([
            Forms\Components\Select::make('order_id')
                ->label('Order')
                ->required()
                ->searchable()
                ->options(fn (?DeliveryReview $record) => $this->getOwnerRecord()->orders()
                    ->where(fn ($query) => $query->whereDoesntHave('deliveryReview')->when($record, fn ($query) => $query->orWhere('id', $record->order_id)))
                    ->latest('placed_at')
                    ->get()
                    ->mapWithKeys(fn (Order $order) => [$order->id => "{$order->order_number} · {$order->customer_name}"]))
                ->disabledOn('edit'),
            static::ratingField(),
            Forms\Components\Textarea::make('comment')->label('What the customer said')->rows(3),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('order'))
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('rating')
                    ->formatStateUsing(fn (int $state) => new HtmlString(
                        '<span class="tracking-widest text-gold-500">'.str_repeat('★', $state).'</span>'
                        .'<span class="tracking-widest text-gray-300 dark:text-gray-600">'.str_repeat('★', 5 - $state).'</span>'
                    ))
                    ->sortable(),
                Tables\Columns\TextColumn::make('comment')->wrap()->limit(120)->placeholder('No comment'),
                Tables\Columns\TextColumn::make('order.order_number')
                    ->label('Order')
                    ->url(fn (DeliveryReview $record) => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null)
                    ->description(fn (DeliveryReview $record) => $record->order?->customer_name),
                Tables\Columns\TextColumn::make('created_at')->label('When')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('rating')->options([5 => '5 ★', 4 => '4 ★', 3 => '3 ★', 2 => '2 ★', 1 => '1 ★']),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Add feedback')
                    ->modalHeading('Record customer feedback')
                    ->mutateFormDataUsing(function (array $data) {
                        $data['user_id'] = Order::find($data['order_id'])?->user_id;

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->emptyStateHeading('No reviews yet')
            ->emptyStateDescription('Customers rate the delivery after it arrives. You can also add feedback they gave on the phone.');
    }
}
