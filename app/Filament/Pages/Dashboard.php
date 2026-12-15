<?php

namespace App\Filament\Pages;

use App\Services\SalesAnalytics;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function getTitle(): string
    {
        return __('admin.dashboard.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.dashboard.title');
    }

    /**
     * @return int|array<string, int>
     */
    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 3];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    Select::make('preset')
                        ->label(__('admin.dashboard.period'))
                        ->options(collect(SalesAnalytics::PRESETS)
                            ->mapWithKeys(fn (string $preset): array => [$preset => __("admin.dashboard.presets.{$preset}")])
                            ->all())
                        ->default('30d')
                        ->selectablePlaceholder(false)
                        ->native(false),
                    DatePicker::make('from')
                        ->label(__('admin.dashboard.from'))
                        ->native(false)
                        ->maxDate(now())
                        ->visible(fn (Get $get): bool => $get('preset') === 'custom'),
                    DatePicker::make('until')
                        ->label(__('admin.dashboard.until'))
                        ->native(false)
                        ->maxDate(now())
                        ->visible(fn (Get $get): bool => $get('preset') === 'custom'),
                ])
                ->columnSpanFull(),
        ]);
    }
}
