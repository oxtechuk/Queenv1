<x-filament-panels::page>
    <x-filament::section>
        {{ $this->filtersForm }}
        <p class="qs-report-note" style="margin-top: .75rem">{{ $rangeLabel }} · {{ __('admin.reports.revenue_note') }}</p>
    </x-filament::section>

    <x-filament::section :heading="__('admin.reports.sections.summary')" icon="heroicon-o-chart-pie">
        <div class="qs-report-kpis">
            @foreach ($kpis as $key => $value)
                <div class="qs-report-kpi">
                    <span class="qs-report-kpi__label">{{ __("admin.dashboard.stats.{$key}") }}</span>
                    <span class="qs-report-kpi__value">{{ $value }}</span>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <div class="qs-report-grid">
        @foreach ($tables as $section => $table)
            @php
                $revenueIndex = array_search(__('admin.reports.columns.revenue'), $table['headers'], true);
                $maxRevenue = $revenueIndex === false ? 0 : max(1, (float) collect($table['raw'])->max(fn ($row) => $row[$revenueIndex]));
                $numeric = array_map(fn ($value) => is_int($value) || is_float($value), $table['raw'][0] ?? []);
            @endphp

            <x-filament::section :heading="__('admin.reports.sections.' . $section)" collapsible>
                @if (empty($table['rows']))
                    <p class="qs-empty">{{ __('admin.dashboard.no_data') }}</p>
                @else
                    <div style="overflow-x: auto; max-height: 26rem; overflow-y: auto">
                        <table class="qs-report-table">
                            <thead>
                                <tr>
                                    @foreach ($table['headers'] as $index => $header)
                                        <th @class(['num' => $numeric[$index] ?? false])>{{ $header }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($table['rows'] as $rowIndex => $row)
                                    <tr>
                                        @foreach ($row as $index => $cell)
                                            @if ($index === 0 && $section === 'products')
                                                <td>
                                                    <span class="qs-report-table__product">
                                                        <img src="{{ $productImages[$row[1]] ?? asset('images/admin/product-placeholder.svg') }}" alt="" loading="lazy">
                                                        {{ $cell }}
                                                    </span>
                                                </td>
                                            @elseif ($index === $revenueIndex)
                                                <td class="num">
                                                    <span class="qs-report-share"><span style="width: {{ round(((float) $table['raw'][$rowIndex][$index]) / $maxRevenue * 100) }}%"></span></span>
                                                    {{ $cell }}
                                                </td>
                                            @else
                                                <td @class(['num' => $numeric[$index] ?? false])>{{ $cell }}</td>
                                            @endif
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section :heading="__('admin.reports.sections.inventory')" icon="heroicon-o-archive-box">
        <div class="qs-report-kpis">
            <div class="qs-report-kpi">
                <span class="qs-report-kpi__label">{{ __('admin.reports.inventory.units') }}</span>
                <span class="qs-report-kpi__value">{{ number_format($inventory['units']) }}</span>
            </div>
            <div class="qs-report-kpi">
                <span class="qs-report-kpi__label">{{ __('admin.reports.inventory.value') }}</span>
                <span class="qs-report-kpi__value">{{ \App\Filament\Resources\Orders\OrderLabels::money($inventory['value']) }}</span>
            </div>
            <div class="qs-report-kpi">
                <span class="qs-report-kpi__label">{{ __('admin.reports.inventory.out_of_stock') }}</span>
                <span class="qs-report-kpi__value">{{ number_format($inventory['out_of_stock']) }}</span>
            </div>
            <div class="qs-report-kpi">
                <span class="qs-report-kpi__label">{{ __('admin.reports.inventory.low_stock') }}</span>
                <span class="qs-report-kpi__value">{{ number_format($inventory['low_stock']) }}</span>
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
