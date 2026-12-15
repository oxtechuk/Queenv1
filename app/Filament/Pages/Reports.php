<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Orders\OrderLabels;
use App\Filament\Support\Localized;
use App\Services\SalesAnalytics;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @property-read Schema $filtersForm
 */
class Reports extends Page
{
    /**
     * Report sections in display order; each can be exported as CSV.
     *
     * @var list<string>
     */
    public const SECTIONS = ['daily', 'products', 'categories', 'cities', 'payments', 'customers', 'coupons', 'promotions'];

    protected string $view = 'filament.pages.reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = -1;

    /**
     * @var array{preset?: ?string, from?: ?string, until?: ?string}|null
     */
    public ?array $filters = ['preset' => '30d'];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('reports.view');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.reports.title');
    }

    public function getTitle(): string
    {
        return __('admin.reports.title');
    }

    public function getSubheading(): string
    {
        return __('admin.reports.subtitle');
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('filters')
            ->columns(['default' => 1, 'md' => 3])
            ->live()
            ->components([
                Select::make('preset')
                    ->label(__('admin.dashboard.period'))
                    ->options(collect(SalesAnalytics::PRESETS)
                        ->mapWithKeys(fn (string $preset): array => [$preset => __("admin.dashboard.presets.{$preset}")])
                        ->all())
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
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('admin.reports.export'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->schema([
                    Select::make('section')
                        ->label(__('admin.reports.export_report'))
                        ->options(collect(self::SECTIONS)
                            ->mapWithKeys(fn (string $section): array => [$section => __("admin.reports.sections.{$section}")])
                            ->all())
                        ->default('daily')
                        ->required()
                        ->native(false),
                ])
                ->action(fn (array $data): StreamedResponse => $this->export($data['section'])),
        ];
    }

    public function analytics(): SalesAnalytics
    {
        return SalesAnalytics::fromFilters($this->filters ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $analytics = $this->analytics();
        $summary = $analytics->summary();
        $tables = collect(self::SECTIONS)->mapWithKeys(fn (string $section): array => [$section => $this->table($section, $analytics)])->all();

        return [
            'rangeLabel' => $analytics->from->toDateString().' — '.$analytics->until->toDateString(),
            'kpis' => [
                'revenue' => OrderLabels::money($summary['revenue']),
                'orders' => number_format($summary['orders']),
                'average_order' => OrderLabels::money($summary['average_order']),
                'items_sold' => number_format($summary['items_sold']),
                'discounts' => OrderLabels::money($summary['discounts']),
                'shipping' => OrderLabels::money($summary['shipping']),
                'cancelled' => number_format($summary['cancelled']),
                'returned' => number_format($summary['returned']),
            ],
            'inventory' => SalesAnalytics::inventory(),
            'tables' => $tables,
            'productImages' => $analytics->topProducts(20)
                ->mapWithKeys(fn (array $row): array => [$row['code'] => $row['product']?->primaryImage ? url($row['product']->primaryImage->url) : null])
                ->all(),
        ];
    }

    /**
     * Headers and display rows for one report section; the last numeric column is used for share bars.
     *
     * @return array{headers: list<string>, rows: list<list<string|int|float>>, raw: list<list<string|int|float>>}
     */
    public function table(string $section, ?SalesAnalytics $analytics = null): array
    {
        $analytics ??= $this->analytics();
        $column = fn (string $key): string => __("admin.reports.columns.{$key}");

        [$headers, $raw] = match ($section) {
            'daily' => [
                [$column('date'), $column('orders'), $column('revenue')],
                $analytics->daily()->reverse()->map(fn (array $day, string $date): array => [$date, $day['orders'], $day['revenue']])->values()->all(),
            ],
            'products' => [
                [$column('product'), __('admin.products.fields.code'), $column('quantity'), $column('revenue')],
                $analytics->topProducts(20)->map(fn (array $row): array => [
                    $row['product'] ? Localized::pick($row['product']->name_ar, $row['product']->name_en) : $row['name'],
                    $row['code'],
                    $row['quantity'],
                    $row['revenue'],
                ])->all(),
            ],
            'categories' => [
                [$column('category'), $column('quantity'), $column('revenue')],
                $analytics->salesByCategory()->map(fn (array $row): array => [Localized::pick($row['name_ar'], $row['name_en']), $row['quantity'], $row['revenue']])->all(),
            ],
            'cities' => [
                [$column('city'), $column('orders'), $column('revenue')],
                $analytics->salesByCity(30)->map(fn (array $row): array => [$row['city'], $row['orders'], $row['revenue']])->all(),
            ],
            'payments' => [
                [$column('method'), $column('orders'), $column('revenue')],
                $analytics->paymentMethods()->map(fn (array $row): array => [OrderLabels::paymentMethod($row['method']), $row['orders'], $row['revenue']])->all(),
            ],
            'customers' => [
                [$column('customer'), $column('phone'), $column('orders'), $column('revenue')],
                $analytics->topCustomers(20)->map(fn (array $row): array => [$row['name'], $row['phone'], $row['orders'], $row['revenue']])->all(),
            ],
            'coupons' => [
                [$column('code'), $column('uses'), $column('discount'), $column('revenue')],
                $analytics->couponPerformance()->map(fn (array $row): array => [$row['code'], $row['uses'], $row['discount'], $row['revenue']])->all(),
            ],
            'promotions' => [
                [$column('promotion'), $column('orders'), $column('discount'), $column('revenue')],
                $analytics->promotionPerformance()->map(fn (array $row): array => [Localized::pick($row['name_ar'], $row['name_en']), $row['orders'], $row['discount'], $row['revenue']])->all(),
            ],
            default => [[], []],
        };

        $moneyColumns = [$column('revenue'), $column('discount')];

        $rows = array_map(
            fn (array $row): array => array_map(
                fn (string|int|float $value, int $index): string|int|float => in_array($headers[$index] ?? '', $moneyColumns, true) ? OrderLabels::money($value) : $value,
                $row,
                array_keys($row),
            ),
            $raw,
        );

        return ['headers' => $headers, 'rows' => $rows, 'raw' => $raw];
    }

    /**
     * CSV with a UTF-8 BOM so Excel shows Arabic correctly; cells are guarded against formula injection.
     */
    public function export(string $section): StreamedResponse
    {
        abort_unless(in_array($section, self::SECTIONS, true), 404);

        $table = $this->table($section);
        $analytics = $this->analytics();
        $filename = "report-{$section}-{$analytics->from->toDateString()}-{$analytics->until->toDateString()}.csv";

        return response()->streamDownload(function () use ($table): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $table['headers']);

            foreach ($table['raw'] as $row) {
                fputcsv($handle, array_map(
                    fn (string|int|float $value): string|int|float => is_string($value) && in_array($value[0] ?? '', ['=', '+', '-', '@'], true) ? "'".$value : $value,
                    $row,
                ));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
