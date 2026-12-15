@php
    $open = array_values(array_filter($items, fn (array $item): bool => $item['count'] > 0));
@endphp

<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.dashboard.widgets.attention')" icon="heroicon-o-bell-alert">
        @if (empty($open))
            <div class="qs-all-clear">
                <x-filament::icon icon="heroicon-o-check-badge" class="qs-all-clear__icon" />
                <span>{{ __('admin.dashboard.attention.all_clear') }}</span>
            </div>
        @else
            <ul class="qs-attention">
                @foreach ($open as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="qs-attention__item qs-attention__item--{{ $item['tone'] }}">
                            <x-filament::icon :icon="$item['icon']" class="qs-attention__icon" />
                            <span class="qs-attention__label">{{ $item['label'] }}</span>
                            <span class="qs-attention__count">{{ number_format($item['count']) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
