<x-filament-widgets::widget>
    <div class="qs-welcome">
        <div class="qs-welcome__intro">
            <span class="qs-welcome__date">{{ $date }}</span>
            <h2 class="qs-welcome__title">{{ $greeting }}{{ app()->getLocale() === 'ar' ? '،' : ',' }} {{ $name }}</h2>
            <p class="qs-welcome__subtitle">{{ __('admin.dashboard.summary') }}</p>
        </div>

        <div class="qs-welcome__stats">
            @foreach ($stats as $stat)
                <div class="qs-welcome__stat">
                    <span class="qs-welcome__stat-value">{{ $stat['value'] }}</span>
                    <span class="qs-welcome__stat-label">{{ $stat['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
