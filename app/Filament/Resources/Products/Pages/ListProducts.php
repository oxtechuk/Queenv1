<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    /**
     * Either "table" or "grid"; kept in the URL so the choice survives reloads.
     */
    #[Url(as: 'display')]
    public string $displayMode = 'table';

    public function mount(): void
    {
        if (! in_array($this->displayMode, ['table', 'grid'], true)) {
            $this->displayMode = 'table';
        }

        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        $isGrid = $this->displayMode === 'grid';

        return [
            Action::make('toggleView')
                ->label($isGrid ? __('admin.products.actions.table_view') : __('admin.products.actions.grid_view'))
                ->icon($isGrid ? Heroicon::OutlinedTableCells : Heroicon::OutlinedSquares2x2)
                ->color('gray')
                ->url(fn (): string => static::getUrl(['display' => $isGrid ? 'table' : 'grid'])),
            CreateAction::make()
                ->icon(Heroicon::OutlinedPlus),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = Product::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $tabs = [
            'all' => Tab::make(__('admin.common.all'))
                ->badge($counts->sum()),
        ];

        foreach (ProductForm::statusOptions() as $status => $label) {
            $tabs[$status] = Tab::make($label)
                ->badge($counts[$status] ?? 0)
                ->badgeColor(match ($status) {
                    'active' => 'success',
                    'archived' => 'warning',
                    default => 'gray',
                })
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));
        }

        return $tabs;
    }
}
