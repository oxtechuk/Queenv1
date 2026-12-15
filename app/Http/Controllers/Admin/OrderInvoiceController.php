<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderInvoiceController extends Controller
{
    public function __invoke(Request $request, Order $order): View|RedirectResponse
    {
        $panel = Filament::getPanel('admin');
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest($panel->getLoginUrl());
        }

        abort_unless($user->canAccessPanel($panel), 403);

        return view('filament.admin.invoice', [
            'order' => $order->load('items'),
            'store' => Setting::getValue('store', []),
        ]);
    }
}
