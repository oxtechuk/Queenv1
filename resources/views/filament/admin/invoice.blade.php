@php
    use App\Filament\Resources\Orders\OrderLabels;
    $isArabic = app()->getLocale() === 'ar';
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.orders.invoice.title') }} {{ $order->number }}</title>
    {{ \Illuminate\Support\Facades\Vite::fonts(['alexandria', 'cormorant-garamond']) }}
    <style>
        {!! \App\Services\AdminAppearance::cssVariables() !!}
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--qs-surface); color: #2b2620; font-family: 'Alexandria', system-ui, sans-serif; font-size: 14px; }
        .sheet { max-width: 820px; margin: 32px auto; background: #fff; padding: 48px; border-radius: 16px; border-top: 4px solid var(--qs-accent); box-shadow: 0 20px 50px -30px rgb(0 0 0 / .35); }
        header { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; padding-bottom: 24px; border-bottom: 1px solid var(--qs-sand); }
        .brand { font-family: 'Cormorant Garamond', serif; color: var(--qs-primary); direction: ltr; }
        .brand strong { display: block; font-size: 30px; letter-spacing: .04em; }
        .brand span { font-size: 11px; letter-spacing: .55em; color: var(--qs-accent); }
        .meta { text-align: end; }
        .meta h1 { margin: 0 0 6px; font-size: 22px; color: var(--qs-primary); }
        .meta div { color: #6f665a; line-height: 1.8; }
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin: 28px 0; }
        .label { font-size: 11px; color: var(--qs-accent); text-transform: uppercase; letter-spacing: .08em; margin-bottom: 6px; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: start; font-size: 12px; color: #6f665a; font-weight: 600; padding: 10px 8px; border-bottom: 1px solid var(--qs-sand); }
        td { padding: 12px 8px; border-bottom: 1px solid #efe8dd; vertical-align: top; }
        td small { color: #8a8073; }
        .num { text-align: end; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .totals { margin-top: 20px; margin-inline-start: auto; width: 300px; }
        .totals div { display: flex; justify-content: space-between; padding: 6px 0; }
        .totals .grand { border-top: 1px solid var(--qs-sand); margin-top: 6px; padding-top: 12px; font-size: 18px; font-weight: 700; color: var(--qs-primary); }
        footer { margin-top: 40px; text-align: center; color: #8a8073; font-family: 'Cormorant Garamond', serif; font-size: 18px; }
        .print { position: fixed; inset-inline-end: 24px; bottom: 24px; background: var(--qs-primary); color: #fff; border: 0; border-radius: 10px; padding: 12px 22px; font: inherit; cursor: pointer; }
        @media print { body { background: #fff; } .sheet { margin: 0; box-shadow: none; border-radius: 0; padding: 24px; } .print { display: none; } }
    </style>
</head>
<body>
    <div class="sheet">
        <header>
            <div class="brand">
                <strong>Queen Souhaila</strong>
                <span>ABAYA</span>
            </div>
            <div class="meta">
                <h1>{{ __('admin.orders.invoice.title') }}</h1>
                <div>{{ __('admin.orders.fields.number') }}: <strong>{{ $order->number }}</strong></div>
                <div>{{ __('admin.orders.invoice.date') }}: {{ $order->created_at?->format('Y-m-d') }}</div>
                <div>{{ __('admin.orders.fields.payment_method') }}: {{ OrderLabels::paymentMethod($order->payment_method) }}</div>
            </div>
        </header>

        <section class="parties">
            <div>
                <div class="label">{{ __('admin.orders.invoice.bill_to') }}</div>
                <div><strong>{{ $order->customer_name }}</strong></div>
                <div>{{ $order->phone }}</div>
                @if ($order->email)
                    <div>{{ $order->email }}</div>
                @endif
            </div>
            <div>
                <div class="label">{{ __('admin.orders.sections.shipping') }}</div>
                <div>{{ $order->city_name }}</div>
                <div>{{ $order->address }}</div>
                @if ($order->tracking_number)
                    <div>{{ __('admin.orders.fields.tracking_number') }}: {{ $order->tracking_number }}</div>
                @endif
            </div>
        </section>

        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.orders.invoice.product') }}</th>
                    <th>{{ __('admin.orders.invoice.variant') }}</th>
                    <th class="num">{{ __('admin.orders.fields.qty') }}</th>
                    <th class="num">{{ __('admin.orders.fields.unit_price') }}</th>
                    <th class="num">{{ __('admin.orders.fields.line_total') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->name }}<br><small>{{ $item->code }}</small></td>
                        <td>
                            {{ $item->color_name }} / {{ $item->size }}
                            @if ($item->custom_details)
                                <br><small style="white-space: pre-line">{{ $item->custom_details }}</small>
                            @endif
                        </td>
                        <td class="num">{{ $item->qty }}</td>
                        <td class="num">{{ OrderLabels::money($item->unit_price) }}</td>
                        <td class="num">{{ OrderLabels::money($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div><span>{{ __('admin.orders.fields.subtotal') }}</span><span class="num">{{ OrderLabels::money($order->subtotal) }}</span></div>
            @if ($order->discount > 0)
                <div><span>{{ __('admin.orders.fields.discount') }} @if ($order->coupon_code)({{ $order->coupon_code }})@endif</span><span class="num">- {{ OrderLabels::money($order->discount) }}</span></div>
            @endif
            <div><span>{{ __('admin.orders.fields.shipping') }}</span><span class="num">{{ $order->shipping > 0 ? OrderLabels::money($order->shipping) : __('admin.orders.fields.free') }}</span></div>
            <div class="grand"><span>{{ __('admin.orders.fields.total') }}</span><span class="num">{{ OrderLabels::money($order->total) }}</span></div>
        </div>

        <footer>{{ __('admin.orders.invoice.thanks') }}</footer>
    </div>

    <button type="button" class="print" onclick="window.print()">{{ __('admin.orders.invoice.print') }}</button>
</body>
</html>
