<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>
        @if($gateway === 'tabby')
            Tabby Checkout — كوين سهيلة
        @elseif($gateway === 'tamara')
            Tamara Checkout — كوين سهيلة
        @else
            الدفع الآمن — كوين سهيلة
        @endif
    </title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Alexandria', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: {{ $gateway === 'tabby' ? '#F6F7F9' : ($gateway === 'tamara' ? '#FAF7FC' : '#F7F9FC') }};
            color: #1A1F36;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        button { font: inherit; cursor: pointer; }

        .shell {
            max-width: 960px;
            margin: 0 auto;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1.08fr;
            gap: 0;
            background: #FFFFFF;
            box-shadow: 0 24px 60px -24px rgba(15, 23, 42, .16);
        }
        @media (min-width: 961px) {
            body { padding: 36px 20px; display: flex; align-items: center; justify-content: center; }
            .shell { min-height: 620px; border-radius: 20px; overflow: hidden; border: 1px solid #E6EBF1; }
        }
        @media (max-width: 820px) {
            .shell { grid-template-columns: 1fr; }
        }

        /* Summary Column */
        .summary-col {
            background: {{ $gateway === 'tabby' ? '#FFFFFF' : ($gateway === 'tamara' ? '#FDFBFE' : '#F7F9FC') }};
            padding: 36px 34px;
            border-inline-end: 1px solid #E6EBF1;
            display: flex;
            flex-direction: column;
            gap: 22px;
        }
        .merchant-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .merchant-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 15px;
        }
        .merchant-avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: #173D35; color: #DCC69C;
            display: grid; place-items: center; font-weight: 800; font-size: 13px;
        }
        .test-pill {
            background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A;
            font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 6px;
        }
        .amount-hero { display: grid; gap: 4px; }
        .amount-hero small { color: #697386; font-size: 13px; }
        .amount-hero strong { font-size: 32px; font-weight: 800; letter-spacing: -.02em; color: #0A2540; }

        .items-list { display: grid; gap: 12px; border-top: 1px solid #E6EBF1; padding-top: 18px; }
        .item-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; font-size: 13.5px; }
        .item-meta { display: grid; gap: 2px; }
        .item-meta b { font-weight: 600; color: #1A1F36; }
        .item-meta span { font-size: 12px; color: #697386; }
        .item-price { font-weight: 600; white-space: nowrap; }

        .totals {
            border-top: 1px solid #E6EBF1; padding-top: 14px; display: grid; gap: 8px; font-size: 13.5px;
        }
        .total-line { display: flex; justify-content: space-between; color: #4F566B; }
        .total-line.final {
            border-top: 1px solid #E6EBF1; padding-top: 12px; margin-top: 4px;
            font-weight: 800; font-size: 15.5px; color: #0A2540;
        }
        .buyer-card {
            margin-top: auto; background: #F8FAFC; border: 1px solid #E6EBF1; border-radius: 12px;
            padding: 12px 14px; font-size: 12.5px; color: #4F566B; display: grid; gap: 4px;
        }

        /* Gateway Action Column */
        .pay-col {
            padding: 36px 36px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            background: #FFFFFF;
        }
        .gw-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .gw-subtitle { font-size: 13px; color: #697386; margin: 4px 0 0; }

        /* Tabby Specific */
        .tabby-plan {
            border: 1px solid #E3E8EE; border-radius: 14px; padding: 16px; display: grid; gap: 14px;
            background: #FAFAFC;
        }
        .plan-head { display: flex; justify-content: space-between; align-items: center; font-size: 13px; font-weight: 700; }
        .plan-pill { background: #E7FFF3; color: #0B6E4F; padding: 3px 10px; border-radius: 999px; font-size: 11.5px; }
        .plan-steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .plan-step {
            background: #FFFFFF; border: 1px solid #E6EBF1; border-radius: 10px; padding: 10px 8px;
            text-align: center; display: grid; gap: 5px;
        }
        .plan-step.first { border-color: #3BFF9C; box-shadow: 0 0 0 1px #3BFF9C; }
        .ring {
            width: 24px; height: 24px; border-radius: 50%; margin: 0 auto;
            display: grid; place-items: center; font-size: 10px; font-weight: 800;
        }
        .plan-step small { font-size: 11px; color: #697386; }
        .plan-step b { font-size: 13px; color: #0A2540; }

        /* Tamara Specific */
        .tamara-banner {
            border-radius: 14px; padding: 14px 16px;
            background: linear-gradient(135deg, #FCE7F3 0%, #F3E8FF 100%);
            border: 1px solid #E9D5FF;
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            font-size: 13px; font-weight: 600; color: #3B0764;
        }
        .tamara-list { display: grid; gap: 10px; }
        .tamara-row {
            display: flex; align-items: center; justify-content: space-between;
            padding: 11px 14px; border-radius: 12px; border: 1px solid #ECE7F3; background: #FCFAFF; font-size: 13px;
        }
        .tamara-row.now { border-color: #C084FC; background: #F9F5FF; font-weight: 700; }
        .tamara-dot {
            width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-inline-end: 8px;
            background: #D8B4FE;
        }
        .tamara-row.now .tamara-dot { background: #7E22CE; }

        /* Stripe / Card Fields */
        .apple-btn {
            width: 100%; height: 46px; border-radius: 8px; border: 0;
            background: #000000; color: #FFFFFF; font-size: 16px; font-weight: 600;
            display: flex; align-items: center; justify-content: center; gap: 6px;
        }
        .divider {
            display: flex; align-items: center; gap: 12px; color: #8792A2; font-size: 12px;
        }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: #E6EBF1; }
        .field-group { display: grid; gap: 6px; }
        .field-label { font-size: 12.5px; font-weight: 600; color: #3C4257; display: flex; justify-content: space-between; }
        .stripe-input {
            width: 100%; padding: 11px 13px; border: 1px solid #E0E6ED; border-radius: 8px;
            font-size: 14px; color: #1A1F36; background: #FFFFFF; direction: ltr; text-align: left;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .04);
        }
        .card-box {
            border: 1px solid #E0E6ED; border-radius: 8px; overflow: hidden;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .04);
        }
        .card-line {
            display: flex; align-items: center; justify-content: space-between;
            padding: 11px 13px; border-bottom: 1px solid #E0E6ED; background: #FFFFFF; direction: ltr;
        }
        .card-line input { border: 0; outline: 0; font-size: 14px; width: 100%; color: #1A1F36; background: transparent; }
        .card-split { display: grid; grid-template-columns: 1fr 1fr; direction: ltr; }
        .card-split input {
            border: 0; outline: 0; padding: 11px 13px; font-size: 14px; width: 100%; color: #1A1F36;
        }
        .card-split input:first-child { border-right: 1px solid #E0E6ED; }

        .saved-card-box {
            border: 1px solid #E3E8EE; border-radius: 12px; padding: 13px 15px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #FFFFFF;
        }
        .saved-card-left { display: flex; align-items: center; gap: 10px; font-size: 13.5px; }

        /* Primary CTA */
        .cta-btn {
            width: 100%; height: 48px; border-radius: 10px; border: 0; font-weight: 700; font-size: 15px;
            transition: transform .1s ease, opacity .2s ease;
        }
        .cta-btn:active { transform: scale(.99); }
        .cta-tabby { background: #141414; color: #3BFF9C; }
        .cta-tamara { background: #1F122B; color: #FFFFFF; }
        .cta-stripe { background: #635BFF; color: #FFFFFF; box-shadow: 0 4px 12px rgba(99, 91, 255, .28); }

        .secondary-actions {
            display: flex; justify-content: space-between; align-items: center; gap: 10px;
            padding-top: 8px; border-top: 1px dashed #E6EBF1;
        }
        .link-danger { background: none; border: 0; color: #B91C1C; font-size: 12.5px; font-weight: 600; padding: 4px 0; }
        .link-muted { background: none; border: 0; color: #697386; font-size: 12.5px; font-weight: 600; padding: 4px 0; }
        .powered {
            margin-top: auto; display: flex; align-items: center; justify-content: center; gap: 8px;
            font-size: 11.5px; color: #8792A2; padding-top: 6px;
        }
        @media (max-width: 520px) {
            .summary-col, .pay-col { padding: 24px 18px; }
            .plan-steps { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    @php
        $installment = number_format((float) $order->total / 4, 2);
        $totalFormatted = number_format((float) $order->total, 2);
        $dates = [
            'اليوم',
            now()->addMonth()->format('d/m'),
            now()->addMonths(2)->format('d/m'),
            now()->addMonths(3)->format('d/m'),
        ];
    @endphp

    <div class="shell">
        {{-- Merchant / Order Summary --}}
        <aside class="summary-col">
            <div class="merchant-bar">
                <div class="merchant-brand">
                    <span class="merchant-avatar">QS</span>
                    <span>كوين سهيلة · Queen Souhaila</span>
                </div>
                <span class="test-pill">TEST MODE</span>
            </div>

            <div class="amount-hero">
                <small>طلب رقم {{ $order->number }}</small>
                <strong>{{ $totalFormatted }} {{ $order->currency }}</strong>
            </div>

            <div class="items-list">
                @foreach($order->items as $item)
                    <div class="item-row">
                        <div class="item-meta">
                            <b>{{ $item->name }} × {{ $item->qty }}</b>
                            <span>{{ $item->color_name }} · مقاس {{ $item->size }}</span>
                        </div>
                        <span class="item-price">{{ number_format((float) $item->line_total, 2) }} {{ $order->currency }}</span>
                    </div>
                @endforeach
            </div>

            <div class="totals">
                <div class="total-line">
                    <span>المجموع الفرعي</span>
                    <span>{{ number_format((float) $order->subtotal, 2) }} {{ $order->currency }}</span>
                </div>
                @if((float) $order->discount > 0)
                    <div class="total-line" style="color:#0B6E4F">
                        <span>الخصم ({{ $order->coupon_code }})</span>
                        <span>-{{ number_format((float) $order->discount, 2) }} {{ $order->currency }}</span>
                    </div>
                @endif
                <div class="total-line">
                    <span>الشحن ({{ $order->city_name ?: 'الإمارات' }})</span>
                    <span>{{ number_format((float) $order->shipping, 2) }} {{ $order->currency }}</span>
                </div>
                <div class="total-line final">
                    <span>الإجمالي المستحق</span>
                    <span>{{ $totalFormatted }} {{ $order->currency }}</span>
                </div>
            </div>

            <div class="buyer-card">
                <div><b>العميلة:</b> {{ $order->customer_name }}</div>
                <div><b>الجوال:</b> <span dir="ltr">{{ $order->phone }}</span></div>
                <div><b>العنوان:</b> {{ $order->city_name }} — {{ $order->address }}</div>
            </div>
        </aside>

        {{-- Gateway Payment Column --}}
        <main class="pay-col">
            @if($gateway === 'tabby')
                <div class="gw-header">
                    <div>
                        <svg viewBox="0 0 96 34" width="88" height="32" aria-label="Tabby">
                            <rect width="96" height="34" rx="8" fill="#3BFF9C" />
                            <text x="48" y="23" text-anchor="middle" font-family="system-ui, sans-serif" font-size="18" font-weight="800" fill="#141414" letter-spacing="-0.4">tabby</text>
                        </svg>
                        <p class="gw-subtitle">قسّمي فاتورتك على 4 دفعات بدون فوائد أو رسوم</p>
                    </div>
                    <span class="plan-pill">0% فوائد</span>
                </div>

                <div class="tabby-plan">
                    <div class="plan-head">
                        <span>جدول الدفعات</span>
                        <span>{{ $installment }} {{ $order->currency }} / شهر</span>
                    </div>
                    <div class="plan-steps">
                        @foreach($dates as $idx => $d)
                            <div class="plan-step {{ $idx === 0 ? 'first' : '' }}">
                                <span class="ring" style="background:{{ $idx === 0 ? '#3BFF9C' : '#EEF2F6' }};color:#141414">{{ $idx + 1 }}/4</span>
                                <b>{{ $installment }} {{ $order->currency }}</b>
                                <small>{{ $d }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="field-group">
                    <div class="field-label"><span>رقم الجوال (Tabby Sandbox)</span><span style="color:#0B6E4F">OTP: 8888</span></div>
                    <input class="stripe-input" type="text" value="{{ $order->phone }}" readonly />
                </div>

                <div class="saved-card-box">
                    <div class="saved-card-left">
                        <svg viewBox="0 0 44 26" width="38" height="22"><rect width="44" height="26" rx="4" fill="#1A1F71"/><text x="22" y="17" text-anchor="middle" font-family="system-ui" font-size="11" font-weight="800" font-style="italic" fill="#fff">VISA</text></svg>
                        <div>
                            <div style="font-weight:700" dir="ltr">•••• •••• •••• 4242</div>
                            <small style="color:#697386">بطاقة اختبار تابي جاهزة</small>
                        </div>
                    </div>
                    <span class="plan-pill">مفعّلة</span>
                </div>

                <form method="POST" action="{{ $completeUrl }}" style="display:grid;gap:12px">
                    @csrf
                    <button type="submit" name="action" value="approve" class="cta-btn cta-tabby">
                        ادفعي الدفعة الأولى ({{ $installment }} {{ $order->currency }})
                    </button>
                    <div class="secondary-actions">
                        <button type="submit" name="action" value="fail" class="link-danger">محاكاة رفض العملية</button>
                        <button type="submit" name="action" value="cancel" class="link-muted">إلغاء والعودة للمتجر</button>
                    </div>
                </form>

            @elseif($gateway === 'tamara')
                <div class="gw-header">
                    <div>
                        <svg viewBox="0 0 112 34" width="102" height="32" aria-label="Tamara">
                            <defs>
                                <linearGradient id="tamaraPageGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#F9D5B8" />
                                    <stop offset="50%" stop-color="#F4A9C8" />
                                    <stop offset="100%" stop-color="#B896F2" />
                                </linearGradient>
                            </defs>
                            <rect width="112" height="34" rx="8" fill="url(#tamaraPageGrad)" />
                            <text x="56" y="22.5" text-anchor="middle" font-family="system-ui, sans-serif" font-size="17" font-weight="800" fill="#1B1328">tamara</text>
                        </svg>
                        <p class="gw-subtitle">ادفعي على 4 دفعات متوافقة مع الشريعة بدون رسوم</p>
                    </div>
                </div>

                <div class="tamara-banner">
                    <span>خطة الدفع الرباعية</span>
                    <span>0.00 {{ $order->currency }} رسوم</span>
                </div>

                <div class="tamara-list">
                    @foreach($dates as $idx => $d)
                        <div class="tamara-row {{ $idx === 0 ? 'now' : '' }}">
                            <span><span class="tamara-dot"></span>الدفعة {{ $idx + 1 }} ({{ $d }})</span>
                            <b>{{ $installment }} {{ $order->currency }}</b>
                        </div>
                    @endforeach
                </div>

                <div class="saved-card-box">
                    <div class="saved-card-left">
                        <svg viewBox="0 0 42 26" width="36" height="22"><rect width="42" height="26" rx="4" fill="#1F2623"/><circle cx="16.5" cy="13" r="7" fill="#EB001B"/><circle cx="25.5" cy="13" r="7" fill="#F79E1B" fill-opacity=".9"/></svg>
                        <div>
                            <div style="font-weight:700" dir="ltr">•••• •••• •••• 4242</div>
                            <small style="color:#697386">Tamara Sandbox · OTP 0000</small>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ $completeUrl }}" style="display:grid;gap:12px">
                    @csrf
                    <button type="submit" name="action" value="approve" class="cta-btn cta-tamara">
                        تأكيد ودفع {{ $installment }} {{ $order->currency }} الآن
                    </button>
                    <div class="secondary-actions">
                        <button type="submit" name="action" value="fail" class="link-danger">محاكاة رفض العملية</button>
                        <button type="submit" name="action" value="cancel" class="link-muted">إلغاء والعودة للمتجر</button>
                    </div>
                </form>

            @else
                <div class="gw-header">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px">
                            <svg viewBox="0 0 64 26" width="60" height="24" aria-label="Stripe">
                                <text x="0" y="20" font-family="system-ui, sans-serif" font-size="22" font-weight="800" fill="#635BFF" letter-spacing="-0.8">stripe</text>
                            </svg>
                            <span class="test-pill">Sandbox</span>
                        </div>
                        <p class="gw-subtitle">الدفع الإلكتروني الآمن عبر البطاقات البنكية</p>
                    </div>
                    <div style="display:flex;gap:4px">
                        <svg viewBox="0 0 44 26" width="38" height="22"><rect width="44" height="26" rx="4" fill="#1A1F71"/><text x="22" y="17" text-anchor="middle" font-family="system-ui" font-size="11" font-weight="800" font-style="italic" fill="#fff">VISA</text></svg>
                        <svg viewBox="0 0 42 26" width="36" height="22"><rect width="42" height="26" rx="4" fill="#1F2623"/><circle cx="16.5" cy="13" r="7" fill="#EB001B"/><circle cx="25.5" cy="13" r="7" fill="#F79E1B" fill-opacity=".9"/></svg>
                    </div>
                </div>

                <form method="POST" action="{{ $completeUrl }}" style="display:grid;gap:14px">
                    @csrf
                    <button type="submit" name="action" value="approve" class="apple-btn">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="#fff"><path d="M16.5 13.2c0-2 1.6-3 1.7-3-.9-1.4-2.4-1.6-2.9-1.6-1.2-.1-2.4.7-3 .7-.6 0-1.6-.7-2.6-.7-1.3 0-2.6.8-3.3 2-1.4 2.4-.4 6 1 8 .7 1 1.5 2 2.5 2 1 0 1.4-.6 2.6-.6s1.5.6 2.6.6c1.1 0 1.8-1 2.4-2 .8-1.1 1.1-2.2 1.1-2.3-.1 0-2.1-.8-2.1-3.1ZM14.5 7.2c.6-.7 1-1.7.9-2.7-.8 0-1.8.6-2.4 1.3-.5.6-1 1.6-.9 2.6.9.1 1.8-.5 2.4-1.2Z"/></svg>
                        Pay
                    </button>

                    <div class="divider">أو ادفعي بالبطاقة</div>

                    <div class="field-group">
                        <label class="field-label"><span>البريد الإلكتروني</span></label>
                        <input class="stripe-input" type="email" value="{{ $order->email ?: 'customer@queensouhaila.com' }}" readonly />
                    </div>

                    <div class="field-group">
                        <label class="field-label"><span>بيانات البطاقة</span><span style="color:#635BFF">Test Card 4242</span></label>
                        <div class="card-box">
                            <div class="card-line">
                                <input type="text" value="4242 4242 4242 4242" readonly />
                                <svg viewBox="0 0 44 26" width="34" height="20"><rect width="44" height="26" rx="4" fill="#1A1F71"/><text x="22" y="17" text-anchor="middle" font-family="system-ui" font-size="11" font-weight="800" font-style="italic" fill="#fff">VISA</text></svg>
                            </div>
                            <div class="card-split">
                                <input type="text" value="12 / 28" readonly />
                                <input type="text" value="424" readonly />
                            </div>
                        </div>
                    </div>

                    <div class="field-group">
                        <label class="field-label"><span>الاسم على البطاقة</span></label>
                        <input class="stripe-input" style="direction:rtl;text-align:right" type="text" value="{{ $order->customer_name }}" readonly />
                    </div>

                    <button type="submit" name="action" value="approve" class="cta-btn cta-stripe">
                        ادفعي {{ $totalFormatted }} {{ $order->currency }}
                    </button>

                    <div class="secondary-actions">
                        <button type="submit" name="action" value="fail" class="link-danger">محاكاة بطاقة مرفوضة</button>
                        <button type="submit" name="action" value="cancel" class="link-muted">إلغاء والعودة للمتجر</button>
                    </div>
                </form>
            @endif

            <div class="powered">
                <span>🔒 اتصال آمن ومشفر · مرجع {{ $ref }}</span>
            </div>
        </main>
    </div>
</body>
</html>
