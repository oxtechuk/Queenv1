import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { useShop } from '../context/ShopContext';
import { PaymentBadge } from '../components/PaymentIcons';
import { createOrder, GCC_REGIONS, getCities, getOrderStatus, retryOrderPayment, UAE_REGIONS } from '../api';
import { STORE, calculateShippingCost, formatPrice } from '../config';

const DEFAULT_SHIPPING = 35;

const PAYMENT_LABELS = [
  ['tabby', 'تابي — قسّميها على 4 دفعات بدون فوائد'],
  ['tamara', 'تمارا — قسّميها على 4 دفعات بدون فوائد'],
  ['card', 'بطاقة بنكية (فيزا / ماستركارد)'],
  ['apple', 'Apple Pay'],
  ['cod', 'الدفع عند الاستلام'],
];

export default function Checkout() {
  const { cart, subtotal, clearCart, coupon, user, settings } = useShop();
  const [searchParams] = useSearchParams();
  const returnOrder = searchParams.get('order');
  const returnStatus = searchParams.get('status');

  const [cities, setCities] = useState([]);
  const [form, setForm] = useState({
    name: user?.name || '',
    phone: user?.phone || '',
    email: user?.email || '',
    city: UAE_REGIONS[0],
    address: '',
    payment: 'tabby',
    notes: '',
  });
  const [order, setOrder] = useState(null);
  const [returnedOrder, setReturnedOrder] = useState(null);
  const [retrying, setRetrying] = useState(false);
  const [sending, setSending] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    getCities()
      .then((list) => {
        if (Array.isArray(list) && list.length) {
          setCities(list);
          setForm((f) => (list.some((c) => c.name === f.city) ? f : { ...f, city: list[0].name }));
        }
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    if (!returnOrder) return;
    let active = true;
    getOrderStatus(returnOrder)
      .then((res) => {
        if (active) setReturnedOrder(res);
      })
      .catch(() => {
        if (active) setReturnedOrder({ id: returnOrder, status: returnStatus === 'success' ? 'confirmed' : 'pending', paymentStatus: returnStatus === 'success' ? 'paid' : 'failed' });
      });
    return () => {
      active = false;
    };
  }, [returnOrder, returnStatus]);

  const enabledPayments = settings?.paymentMethods?.length
    ? PAYMENT_LABELS.filter(([v]) => settings.paymentMethods.includes(v))
    : PAYMENT_LABELS;

  useEffect(() => {
    if (enabledPayments.length && !enabledPayments.some(([v]) => v === form.payment)) {
      setForm((f) => ({ ...f, payment: enabledPayments[0][0] }));
    }
  }, [enabledPayments, form.payment]);

  const selectedCity = cities.find((c) => c.name === form.city);
  const totalQty = cart.reduce((sum, i) => sum + (Number(i.qty) || 1), 0);
  const discount = coupon?.valid ? Number(coupon.discount || 0) : 0;
  const discounted = Math.max(0, subtotal - discount);
  const shipping = selectedCity || cities.length === 0
    ? calculateShippingCost(selectedCity, totalQty, discounted, settings)
    : (settings?.defaultShippingRate ?? DEFAULT_SHIPPING);
  const total = discounted + shipping;

  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));

  const submit = async (e) => {
    e.preventDefault();
    setSending(true);
    setError('');
    try {
      const res = await createOrder({
        customer: form,
        items: cart,
        couponCode: coupon?.code || undefined,
        subtotal,
        shipping,
        total,
      });
      clearCart();
      if (res.paymentUrl) {
        window.location.href = res.paymentUrl;
        return;
      }
      setOrder(res);
    } catch (err) {
      setError(err.message || 'حدث خطأ أثناء إرسال الطلب');
    } finally {
      setSending(false);
    }
  };

  const handleRetryPayment = async () => {
    if (!returnOrder) return;
    setRetrying(true);
    setError('');
    try {
      const res = await retryOrderPayment(returnOrder);
      if (res.redirectUrl) {
        window.location.href = res.redirectUrl;
        return;
      }
      setError('تعذر بدء جلسة الدفع مرة أخرى');
    } catch (err) {
      setError(err.message || 'تعذر بدء جلسة الدفع مرة أخرى');
    } finally {
      setRetrying(false);
    }
  };

  if (returnOrder) {
    const isPaid = returnedOrder?.paymentStatus === 'paid' || returnStatus === 'success';
    const isCancelled = returnStatus === 'cancel';
    return (
      <div className="page container narrow center">
        <h1 className="page-title">
          {isPaid ? 'تم تأكيد طلبك والدفع بنجاح' : isCancelled ? 'تم إلغاء عملية الدفع' : 'لم تكتمل عملية الدفع'}
        </h1>
        <p>رقم الطلب: <b>{returnOrder}</b></p>
        {returnedOrder?.total != null && (
          <p className="muted">الإجمالي: {formatPrice(returnedOrder.total)}</p>
        )}
        {isPaid ? (
          <p className="muted">شكراً لتسوقك من كوين سهيلة، سيتم تجهيز طلبك والتواصل معك عبر الواتساب.</p>
        ) : (
          <>
            <p className="muted">يمكنك إعادة محاولة الدفع الآن لإتمام الطلب.</p>
            {error && <p className="error small">{error}</p>}
            <button type="button" className="btn" onClick={handleRetryPayment} disabled={retrying}>
              {retrying ? 'جاري التحويل...' : 'إعادة محاولة الدفع'}
            </button>
          </>
        )}
        <Link to="/" className="btn btn-outline">العودة للرئيسية</Link>
      </div>
    );
  }

  if (order)
    return (
      <div className="page container narrow center">
        <h1 className="page-title">شكراً لطلبك</h1>
        <p>رقم الطلب: <b>{order.id}</b></p>
        <p className="muted">الإجمالي: {formatPrice(order.total ?? total)} · سيتم التواصل معك عبر الواتساب لتأكيد الطلب.</p>
        <Link to="/" className="btn">العودة للرئيسية</Link>
      </div>
    );

  if (!cart.length)
    return (
      <div className="page container narrow center">
        <p>سلتك فارغة.</p>
        <Link to="/collections/abayas" className="btn">تسوقي الآن</Link>
      </div>
    );

  const uaeCities = cities.length ? cities.filter((c) => !c.country || c.country === 'AE').map((c) => c.name) : UAE_REGIONS;
  const gccCities = cities.length ? cities.filter((c) => c.country && c.country !== 'AE').map((c) => c.name) : GCC_REGIONS.map((g) => g.name);

  return (
    <div className="page container">
      <h1 className="page-title">إتمام الطلب</h1>
      <form className="checkout" onSubmit={submit}>
        <div className="checkout-form">
          <h3>بيانات التواصل والتوصيل</h3>
          <div className="form-grid">
            <label>الاسم الكامل<input required value={form.name} onChange={set('name')} /></label>
            <label>رقم الجوال<input required type="tel" placeholder="05xxxxxxxx" value={form.phone} onChange={set('phone')} /></label>
            <label className="full">البريد الإلكتروني<input type="email" value={form.email} onChange={set('email')} /></label>
            <label>الدولة / المنطقة
              <select value={form.city} onChange={set('city')}>
                <optgroup label="الإمارات (توصيل يومي · 35 د.إ / 50 د.إ الغربية وبعيدة العين)">
                  {uaeCities.map((c) => <option key={c} value={c}>{c}</option>)}
                </optgroup>
                {gccCities.length > 0 && (
                  <optgroup label="دول الخليج (بري 75 د.إ · جوي 90 د.إ)">
                    {gccCities.map((c) => <option key={c} value={c}>{c}</option>)}
                  </optgroup>
                )}
              </select>
            </label>
            <label>العنوان (الحي، الشارع)<input required value={form.address} onChange={set('address')} /></label>
            <label className="full">ملاحظات<textarea rows="3" value={form.notes} onChange={set('notes')} /></label>
          </div>
          <h3>طريقة الدفع</h3>
          <div className="pay-options">
            {enabledPayments.map(([v, l]) => (
              <label key={v} className={form.payment === v ? 'active' : ''}>
                <input type="radio" name="payment" value={v} checked={form.payment === v} onChange={set('payment')} />
                <span className="pay-option-text">{l}</span>
                <PaymentBadge method={v} />
              </label>
            ))}
          </div>
        </div>
        <aside className="summary">
          <h3>طلبك</h3>
          {cart.map((i) => (
            <div key={i.key} className="row-between small">
              <span>{i.name} × {i.qty}<br /><span className="muted">{i.color.name} / {i.size}</span></span>
              <b>{formatPrice(i.price * i.qty)}</b>
            </div>
          ))}
          <hr />
          <div className="row-between"><span>المجموع الفرعي</span><b>{formatPrice(subtotal)}</b></div>
          {discount > 0 && <div className="row-between"><span>الخصم ({coupon.code})</span><b>-{formatPrice(discount)}</b></div>}
          <div className="row-between"><span>الشحن</span><b>{shipping ? formatPrice(shipping) : 'مجاني'}</b></div>
          <p className="muted small" style={{ margin: '0 0 6px' }}>
            {selectedCity?.country && selectedCity.country !== 'AE'
              ? `من الباب للباب خلال ${selectedCity.etaDays || '3-7'} أيام · رابط تتبع + تغليف مجاني (وزن تقديري)`
              : 'توصيل يومي داخل الإمارات خلال 7 أيام عمل بدون عطلات'}
          </p>
          <div className="row-between total"><span>الإجمالي</span><b>{formatPrice(total)}</b></div>
          {error && (
            <div className="stack-xs">
              <p className="error small">{error}</p>
              <button type="button" className="link-btn" onClick={clearCart}>إفراغ السلة والبدء من جديد</button>
            </div>
          )}
          <button className="btn btn-block" disabled={sending}>{sending ? 'جاري الإرسال...' : 'تأكيد الطلب'}</button>
        </aside>
      </form>
    </div>
  );
}
