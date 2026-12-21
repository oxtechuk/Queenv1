<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <title>طلب جديد #{{ $order->number }}</title>
</head>
<body style="margin:0;padding:24px;background:#f6f1e9;font-family:Tahoma,Arial,sans-serif;color:#1b1a17;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;margin:0 auto;background:#ffffff;border:1px solid #e5dccd;border-radius:14px;overflow:hidden;">
        <tr>
            <td style="background:#173d35;padding:20px 24px;color:#f6f1e9;">
                <div style="font-size:12px;color:#d6b97c;letter-spacing:1px;">QUEEN SOUHAILA ABAYA</div>
                <h1 style="margin:6px 0 0;font-size:20px;">طلب جديد #{{ $order->number }}</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:20px 24px;">
                <p style="margin:0 0 14px;font-size:14px;">تم استلام طلب جديد من المتجر بالتفاصيل التالية:</p>

                <table width="100%" cellspacing="0" cellpadding="6" style="background:#fbf8f2;border:1px solid #ece4d6;border-radius:10px;font-size:13px;margin-bottom:16px;">
                    <tr><td style="color:#666;width:35%;">العميلة:</td><td><strong>{{ $order->customer_name }}</strong></td></tr>
                    <tr><td style="color:#666;">الجوال:</td><td dir="ltr" style="text-align:right;"><strong>{{ $order->phone }}</strong></td></tr>
                    @if ($order->email)
                        <tr><td style="color:#666;">البريد:</td><td>{{ $order->email }}</td></tr>
                    @endif
                    <tr><td style="color:#666;">المدينة / المنطقة:</td><td>{{ $order->city_name }}</td></tr>
                    <tr><td style="color:#666;">العنوان:</td><td>{{ $order->address }}</td></tr>
                    <tr><td style="color:#666;">طريقة الدفع:</td><td>{{ \App\Filament\Resources\Orders\OrderLabels::paymentMethod($order->payment_method) }} ({{ \App\Filament\Resources\Orders\OrderLabels::paymentStatus($order->payment_status) }})</td></tr>
                    @if ($order->notes)
                        <tr><td style="color:#666;">ملاحظات:</td><td>{{ $order->notes }}</td></tr>
                    @endif
                </table>

                <table width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse;font-size:13px;margin-bottom:16px;">
                    <thead>
                        <tr style="background:#f3ede3;text-align:right;">
                            <th style="border-bottom:1px solid #ddd;">المنتج</th>
                            <th style="border-bottom:1px solid #ddd;">المقاس / اللون</th>
                            <th style="border-bottom:1px solid #ddd;">الكمية</th>
                            <th style="border-bottom:1px solid #ddd;">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td style="border-bottom:1px solid #eee;">
                                    <strong>{{ $item->name }}</strong>
                                    @if ($item->code)<div style="color:#777;font-size:11px;">{{ $item->code }}</div>@endif
                                </td>
                                <td style="border-bottom:1px solid #eee;">
                                    {{ $item->color_name }} / {{ $item->size }}
                                    @if ($item->custom_details)
                                        <div style="color:#641316;font-size:11px;">{{ $item->custom_details }}</div>
                                    @endif
                                </td>
                                <td style="border-bottom:1px solid #eee;">{{ $item->qty }}</td>
                                <td style="border-bottom:1px solid #eee;">{{ number_format((float) $item->line_total, 2) }} د.إ</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <table width="100%" cellspacing="0" cellpadding="4" style="font-size:13px;margin-bottom:20px;">
                    <tr><td style="color:#666;">المجموع الفرعي:</td><td style="text-align:left;">{{ number_format((float) $order->subtotal, 2) }} د.إ</td></tr>
                    @if ($order->discount > 0)
                        <tr><td style="color:#666;">الخصم:</td><td style="text-align:left;">-{{ number_format((float) $order->discount, 2) }} د.إ</td></tr>
                    @endif
                    <tr><td style="color:#666;">الشحن:</td><td style="text-align:left;">{{ number_format((float) $order->shipping, 2) }} د.إ</td></tr>
                    <tr><td style="font-size:15px;"><strong>الإجمالي الكلي:</strong></td><td style="text-align:left;font-size:16px;color:#641316;"><strong>{{ number_format((float) $order->total, 2) }} د.إ</strong></td></tr>
                </table>

                <div style="text-align:center;">
                    <a href="{{ $adminOrderUrl }}" style="display:inline-block;background:#641316;color:#ffffff;text-decoration:none;padding:10px 22px;border-radius:999px;font-size:14px;font-weight:bold;">
                        عرض الطلب في لوحة التحكم
                    </a>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
