<?php

namespace App\Filament\Resources\Reviews\Pages;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Review;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListReviews extends ListRecords
{
    protected static string $resource = ReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = Review::query()
            ->selectRaw('is_approved, COUNT(*) as aggregate')
            ->groupBy('is_approved')
            ->pluck('aggregate', 'is_approved');

        return [
            'pending' => Tab::make(__('admin.reviews.tabs.pending'))
                ->badge($counts[0] ?? 0)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_approved', false)),
            'approved' => Tab::make(__('admin.reviews.tabs.approved'))
                ->badge($counts[1] ?? 0)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_approved', true)),
            'all' => Tab::make(__('admin.common.all'))
                ->badge($counts->sum()),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }
}
