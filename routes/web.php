<?php

use App\Http\Controllers\Admin\OrderInvoiceController;
use App\Http\Controllers\Payments\SandboxPaymentController;
use App\Http\Middleware\SetAdminLocale;
use App\Models\Order;
use App\Services\StorefrontBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/lunchlab/locale/{locale}', function (Request $request, string $locale): RedirectResponse {
    abort_unless(in_array($locale, SetAdminLocale::SUPPORTED_LOCALES, true), 404);

    $request->session()->put(SetAdminLocale::SESSION_KEY, $locale);

    return redirect()->back(fallback: '/lunchlab');
})->name('admin.locale.switch');

Route::get('/lunchlab/orders/{order}/invoice', OrderInvoiceController::class)
    ->middleware(SetAdminLocale::class)
    ->name('admin.orders.invoice');

Route::get('/lunchlab/orders-ping', function (Request $request): JsonResponse {
    $user = $request->user();
    abort_unless($user && $user->can('orders.view'), 403);

    $latest = Order::query()->latest('id')->first(['id', 'number', 'customer_name', 'total']);

    return response()->json([
        'latestOrderId' => $latest?->id ?? 0,
        'latestOrderNumber' => $latest?->number,
        'customerName' => $latest?->customer_name,
        'unreadCount' => $user->unreadNotifications()->count(),
    ]);
})->middleware('auth')->name('admin.orders.ping');

Route::prefix('payments/sandbox')->middleware('signed')->group(function (): void {
    Route::get('/{gateway}/{order}', [SandboxPaymentController::class, 'show'])->name('payments.sandbox.show');
    Route::post('/{gateway}/{order}/complete', [SandboxPaymentController::class, 'complete'])->name('payments.sandbox.complete');
});

// Serve decoupled SPA storefront from public/storefront/index.html
// To swap the frontend (React/Vue/Next/etc.), replace the frontend/ folder and rebuild into public/storefront.
Route::get('/{any?}', function () {
    $entry = public_path('storefront/index.html');

    if (! file_exists($entry)) {
        return response('Storefront build not found. Run: cd frontend && npm run build', 404);
    }

    $html = file_get_contents($entry);

    try {
        $bootstrap = StorefrontBootstrap::get();
        $preloadTags = '';
        $firstBanner = $bootstrap['banners'][0] ?? null;
        if (! empty($firstBanner['image'])) {
            $preloadTags .= '<link rel="preload" as="image" fetchpriority="high" href="'.e($firstBanner['image']).'" />';
        } elseif (! empty($bootstrap['categories'][0]['image'])) {
            $preloadTags .= '<link rel="preload" as="image" fetchpriority="high" href="'.e($bootstrap['categories'][0]['image']).'" />';
        }
        $json = json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($json !== false) {
            $inject = $preloadTags.'<script>window.__BOOTSTRAP__='.$json.';</script>';
            $html = str_replace('</head>', $inject.'</head>', $html);
        }
    } catch (Throwable) {
        // Fallback cleanly to client-side fetching if bootstrap cannot be built.
    }

    return response($html, 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
    ]);
})->where('any', '^(?!api|lunchlab|storage|up|livewire|storefront|images|payments|\.well-known).*');
