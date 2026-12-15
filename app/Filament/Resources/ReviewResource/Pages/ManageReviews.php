<?php

namespace App\Filament\Resources\ReviewResource\Pages;

use App\Enums\ReviewStatus;
use App\Filament\Resources\ReviewResource;
use App\Models\Review;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Builder;

class ManageReviews extends ManageRecords
{
    protected static string $resource = ReviewResource::class;

    protected ?string $subheading = 'Kind words from customers. Approve to show them in the shop.';

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Waiting')
                ->icon('heroicon-m-clock')
                ->badge(Review::where('status', ReviewStatus::Pending)->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ReviewStatus::Pending)),
            'approved' => Tab::make('Approved')
                ->icon('heroicon-m-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ReviewStatus::Approved)),
            'hidden' => Tab::make('Hidden')
                ->icon('heroicon-m-eye-slash')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ReviewStatus::Hidden)),
            'all' => Tab::make('All'),
        ];
    }
}
