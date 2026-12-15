<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.dashboard.widgets.coupons')" icon="heroicon-o-ticket">
        @if (empty($coupons))
            <p class="qs-empty">{{ __('admin.dashboard.no_data') }}</p>
        @else
            <ul class="qs-coupons">
                @foreach ($coupons as $coupon)
                    <li class="qs-coupons__item">
                        <span class="qs-coupons__code">{{ $coupon['code'] }}</span>
                        <span class="qs-coupons__uses">{{ number_format($coupon['uses']) }} {{ __('admin.dashboard.uses') }}</span>
                        <span class="qs-coupons__money">
                            <strong>{{ $coupon['revenue'] }}</strong>
                            <small>- {{ $coupon['discount'] }}</small>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
