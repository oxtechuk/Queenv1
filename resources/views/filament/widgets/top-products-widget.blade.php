<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.dashboard.widgets.top_products')" icon="heroicon-o-trophy">
        @if (empty($products))
            <p class="qs-empty">{{ __('admin.dashboard.no_data') }}</p>
        @else
            <ul class="qs-rank">
                @foreach ($products as $index => $product)
                    <li class="qs-rank__item">
                        <span class="qs-rank__position">{{ $index + 1 }}</span>
                        <img class="qs-rank__image" src="{{ $product['image'] }}" alt="{{ $product['name'] }}" loading="lazy">
                        <div class="qs-rank__body">
                            <div class="qs-rank__title">
                                @if ($product['url'])
                                    <a href="{{ $product['url'] }}">{{ $product['name'] }}</a>
                                @else
                                    {{ $product['name'] }}
                                @endif
                                <span class="qs-rank__code">{{ $product['code'] }}</span>
                            </div>
                            <div class="qs-rank__bar"><span style="width: {{ $product['share'] }}%"></span></div>
                        </div>
                        <div class="qs-rank__figures">
                            <strong>{{ number_format($product['quantity']) }} {{ __('admin.dashboard.sold') }}</strong>
                            <span>{{ $product['revenue'] }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
