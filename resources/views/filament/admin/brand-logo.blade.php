@php
    $settings = \App\Services\StoreSettings::get();
    $isAuthRoute = request()->routeIs('filament.admin.auth.*');
    $rawLogo = $isAuthRoute
        ? ($settings['logoAdminLogin'] ?? $settings['logo'] ?? null)
        : ($settings['logoAdminSidebar'] ?? $settings['logo'] ?? null);
    $logo = \App\Models\Banner::resolveUrl($rawLogo);
    $nameEn = $settings['nameEn'] ?? 'QUEEN SOUHAILA';
    $tagline = $settings['tagline'] ?? 'ABAYA';
@endphp

<span class="qs-brand">
    @if ($logo)
        <img src="{{ $logo }}" alt="{{ $nameEn }}" class="qs-brand__img" />
    @else
        <span class="qs-brand__mark" aria-hidden="true">
            <svg viewBox="0 0 80 92" xmlns="http://www.w3.org/2000/svg">
                <text x="40" y="52" text-anchor="middle" font-family="'Cormorant Garamond', serif" font-size="58" font-weight="600" fill="currentColor">S</text>
                <text x="40" y="74" text-anchor="middle" font-family="'Cormorant Garamond', serif" font-size="46" font-weight="500" fill="none" stroke="currentColor" stroke-width="2">Q</text>
            </svg>
        </span>
        <span class="qs-brand__text">
            <span class="qs-brand__name">{{ $nameEn }}</span>
            <span class="qs-brand__sub">{{ $tagline }}</span>
        </span>
    @endif
</span>
