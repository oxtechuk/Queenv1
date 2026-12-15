<?php

use App\Http\Controllers\Admin\OrderInvoiceController;
use App\Http\Controllers\Payments\SandboxPaymentController;
use App\Http\Middleware\SetAdminLocale;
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

    return response(file_get_contents($entry), 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
    ]);
})->where('any', '^(?!api|lunchlab|storage|up|livewire|storefront|images|payments).*');
