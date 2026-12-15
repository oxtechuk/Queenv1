<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>بوابة الدفع التجريبية — {{ strtoupper($gateway) }}</title>
    <style>
        :root {
            --bg: #f6f1e9;
            --card: #fffdf8;
            --ink: #1f2623;
            --muted: #6f6a60;
            --line: #e5dccd;
            --primary: {{ $gateway === 'tabby' ? '#0f5c4d' : ($gateway === 'tamara' ? '#5e2b79' : '#173d35') }};
            --accent: {{ $gateway === 'tabby' ? '#3bff9c' : ($gateway === 'tamara' ? '#f7c6e0' : '#dcc69c') }};
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: var(--bg); color: var(--ink); min-height: 100vh;
            display: grid; place-items: center; padding: 20px;
        }
        .box {
            width: 100%; max-width: 480px; background: var(--card); border: 1px solid var(--line);
            border-radius: 18px; overflow: hidden; box-shadow: 0 18px 40px -20px rgba(23, 61, 53, .3);
        }
        .head {
            background: var(--primary); color: #fff; padding: 20px 24px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .badge {
            background: var(--accent); color: #141414; font-weight: 700; font-size: 12px;
            padding: 4px 10px; border-radius: 999px;
        }
        .body { padding: 22px 24px; display: grid; gap: 16px; }
        .row { display: flex; justify-content: space-between; align-items: center; gap: 12px; font-size: 14px; }
        .row.total { font-size: 18px; font-weight: 800; color: var(--primary); border-top: 1px solid var(--line); padding-top: 12px; }
        .installments {
            background: var(--bg); border: 1px solid var(--line); border-radius: 12px; padding: 12px 14px;
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; text-align: center;
        }
        .inst { background: #fff; border-radius: 8px; padding: 8px 4px; font-size: 12px; border: 1px solid var(--line); }
        .inst b { display: block; color: var(--primary); margin-top: 2px; font-size: 13px; }
        .actions { display: grid; gap: 10px; margin-top: 6px; }
        button {
            cursor: pointer; border: 0; border-radius: 999px; padding: 12px 18px;
            font: inherit; font-weight: 700; transition: opacity .2s;
        }
        button:hover { opacity: .9; }
        .btn-approve { background: var(--primary); color: #fff; }
        .btn-fail { background: #fbeaea; color: #8c1d18; border: 1px solid #ecc6c4; }
        .btn-cancel { background: transparent; color: var(--muted); border: 1px solid var(--line); }
        .note { font-size: 12px; color: var(--muted); text-align: center; margin: 0; }
    </style>
</head>
<body>
    @php
        $gatewayNames = [
            'tabby' => 'تابي — قسّميها على 4 دفعات',
            'tamara' => 'تمارا — قسّميها على 4 دفعات',
            'card' => 'الدفع بالبطاقة البنكية',
            'apple' => 'Apple Pay',
        ];
        $gatewayLabel = $gatewayNames[$gateway] ?? strtoupper($gateway);
        $installment = number_format((float) $order->total / 4, 2);
    @endphp

    <div class="box">
        <div class="head">
            <div>
                <div style="font-size:18px;font-weight:800">{{ $gatewayLabel }}</div>
                <div style="font-size:12px;opacity:.85">كوين سهيلة · مرجع {{ $ref }}</div>
            </div>
            <span class="badge">TEST MODE</span>
        </div>

        <div class="body">
            <div class="row"><span style="color:var(--muted)">رقم الطلب</span><b>{{ $order->number }}</b></div>
            <div class="row"><span style="color:var(--muted)">العميلة</span><span>{{ $order->customer_name }} ({{ $order->phone }})</span></div>
            <div class="row"><span style="color:var(--muted)">المنتجات</span><span>{{ number_format((float) $order->subtotal, 2) }} {{ $order->currency }}</span></div>
            @if((float) $order->discount > 0)
                <div class="row"><span style="color:var(--muted)">الخصم ({{ $order->coupon_code }})</span><span>-{{ number_format((float) $order->discount, 2) }} {{ $order->currency }}</span></div>
            @endif
            <div class="row"><span style="color:var(--muted)">الشحن ({{ $order->city_name }})</span><span>{{ number_format((float) $order->shipping, 2) }} {{ $order->currency }}</span></div>
            <div class="row total"><span>المبلغ الإجمالي</span><span>{{ number_format((float) $order->total, 2) }} {{ $order->currency }}</span></div>

            @if(in_array($gateway, ['tabby', 'tamara'], true))
                <div class="installments">
                    <div class="inst">اليوم<b>{{ $installment }} {{ $order->currency }}</b></div>
                    <div class="inst">شهر 2<b>{{ $installment }} {{ $order->currency }}</b></div>
                    <div class="inst">شهر 3<b>{{ $installment }} {{ $order->currency }}</b></div>
                    <div class="inst">شهر 4<b>{{ $installment }} {{ $order->currency }}</b></div>
                </div>
            @endif

            <form method="POST" action="{{ $completeUrl }}" class="actions">
                @csrf
                <button type="submit" name="action" value="approve" class="btn-approve">تأكيد وإتمام الدفع بنجاح</button>
                <button type="submit" name="action" value="fail" class="btn-fail">تجربة فشل / رفض الدفع</button>
                <button type="submit" name="action" value="cancel" class="btn-cancel">إلغاء والعودة للمتجر</button>
            </form>

            <p class="note">هذه صفحة محاكاة تجريبية للدفع؛ عند إضافة مفاتيح تابي/تمارا الحقيقية في ملف البيئة سيتم التحويل مباشرة لبوابة الدفع الفعلية.</p>
        </div>
    </div>
</body>
</html>
