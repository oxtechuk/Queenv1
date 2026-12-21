import { useEffect, useRef, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { useShop } from '../context/ShopContext';
import { PaymentBadge } from '../components/PaymentIcons';
import StripeExpressButton from '../components/StripeExpressButton';
import { createOrder, GCC_REGIONS, getCities, getOrderStatus, retryOrderPayment, UAE_REGIONS } from '../api';
import { STORE, calculateShippingCost, formatPrice } from '../config';
import { CUSTOM_SIZE } from '../data/categories';

const DEFAULT_SHIPPING = 35;

export default function Checkout() {
  const { cart, subtotal, clearCart, coupon, user, settings, currency, lang, t, localize, localizeText } = useShop();
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const formRef = useRef(null);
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
  const [walletAvailable, setWalletAvailable] = useState(null);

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

  const paymentLabels = t('payments');
  const enabledPayments = settings?.paymentMethods?.length
    ? paymentLabels.filter(([v]) => settings.paymentMethods.includes(v))
    : paymentLabels;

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

  const isExpressMethod = (form.payment === 'apple' || form.payment === 'google') && Boolean(settings?.stripePublishableKey);

  useEffect(() => {
    setWalletAvailable(null);
    setError('');
  }, [form.payment]);

  const validateCheckoutForm = () => {
    const el = formRef.current;
    if (!el) return true;
    if (!el.reportValidity()) {
      setError(t('fillDeliveryFirst'));
      return false;
    }
    return true;
  };

  const createExpressOrder = () => createOrder({
    customer: form,
    items: cart,
    couponCode: coupon?.code || undefined,
    subtotal,
    shipping,
    total,
    express: true,
  });

  const handleExpressComplete = (orderNumber, status = 'success') => {
    clearCart();
    navigate(`/checkout?order=${encodeURIComponent(orderNumber)}&status=${status}`);
  };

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
      setError(err.message || t('orderSendError'));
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
      setError(t('retryPayError'));
    } catch (err) {
      setError(err.message || t('retryPayError'));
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
          {isPaid ? t('orderPaidTitle') : isCancelled ? t('orderCancelledTitle') : t('orderFailedTitle')}
        </h1>
        <p>{t('orderNumberLabel')} <b>{returnOrder}</b></p>
        {returnedOrder?.total != null && (
          <p className="muted">{t('totalLabel')}: {formatPrice(returnedOrder.total)}</p>
        )}
        {isPaid ? (
          <p className="muted">{t('thanksPaidNote')}</p>
        ) : (
          <>
            <p className="muted">{t('retryPayPrompt')}</p>
            {error && <p className="error small">{error}</p>}
            <button type="button" className="btn" onClick={handleRetryPayment} disabled={retrying}>
              {retrying ? t('redirecting') : t('retryPayBtn')}
            </button>
          </>
        )}
        <Link to="/" className="btn btn-outline">{t('backHome')}</Link>
      </div>
    );
  }

  if (order)
    return (
      <div className="page container narrow center">
        <h1 className="page-title">{t('thanksOrderTitle')}</h1>
        <p>{t('orderNumberLabel')} <b>{order.id}</b></p>
        <p className="muted">{t('totalLabel')}: {formatPrice(order.total ?? total)} · {t('thanksOrderNote')}</p>
        <Link to="/" className="btn">{t('backHome')}</Link>
      </div>
    );

  if (!cart.length)
    return (
      <div className="page container narrow center">
        <p>{t('cartEmptyPage')}</p>
        <Link to="/collections/abayas" className="btn">{t('shopNow')}</Link>
      </div>
    );

  const uaeList = cities.length
    ? cities.filter((c) => !c.country || c.country === 'AE')
    : UAE_REGIONS.map((name) => ({ name }));
  const gccList = cities.length
    ? cities.filter((c) => c.country && c.country !== 'AE')
    : GCC_REGIONS;

  return (
    <div className="page container">
      <h1 className="page-title">{t('checkoutTitle')}</h1>
      <form ref={formRef} className="checkout" onSubmit={submit}>
        <div className="checkout-form">
          <h3>{t('contactDeliveryInfo')}</h3>
          <div className="form-grid">
            <label>{t('fullName')}<input required value={form.name} onChange={set('name')} /></label>
            <label>{t('phoneLabel')}<input required type="tel" placeholder="05xxxxxxxx" value={form.phone} onChange={set('phone')} /></label>
            <label className="full">{t('emailLabel')}<input type="email" value={form.email} onChange={set('email')} /></label>
            <label>{t('countryRegionLabel')}
              <select value={form.city} onChange={set('city')}>
                <optgroup label={t('uaeGroupLabel')}>
                  {uaeList.map((c) => <option key={c.name} value={c.name}>{localize(c)}</option>)}
                </optgroup>
                {gccList.length > 0 && (
                  <optgroup label={t('gccGroupLabel')}>
                    {gccList.map((c) => <option key={c.name} value={c.name}>{localize(c)}</option>)}
                  </optgroup>
                )}
              </select>
            </label>
            <label>{t('addressLabel')}<input required value={form.address} onChange={set('address')} /></label>
            <label className="full">{t('notesLabel')}<textarea rows="3" value={form.notes} onChange={set('notes')} /></label>
          </div>
          <h3>{t('paymentMethodTitle')}</h3>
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
          <h3>{t('yourOrder')}</h3>
          {cart.map((i) => (
            <div key={i.key} className="row-between small">
              <span>
                {localize(i)} × {i.qty}<br />
                <span className="muted">{localizeText(i.color.name)} / {i.size === CUSTOM_SIZE ? t('customSize') : i.size}</span>
                {i.customDetails && <><br /><span className="muted small custom-details-note">{i.customDetails}</span></>}
              </span>
              <b>{formatPrice(i.price * i.qty)}</b>
            </div>
          ))}
          <hr />
          <div className="row-between"><span>{t('subtotal')}</span><b>{formatPrice(subtotal)}</b></div>
          {discount > 0 && <div className="row-between"><span>{t('discountLabel')} ({coupon.code})</span><b>-{formatPrice(discount)}</b></div>}
          <div className="row-between"><span>{t('shippingLabel')}</span><b>{shipping ? formatPrice(shipping) : t('free')}</b></div>
          <p className="muted small" style={{ margin: '0 0 6px' }}>
            {selectedCity?.country && selectedCity.country !== 'AE'
              ? t('gccShippingNote', { eta: selectedCity.etaDays || '3-7' })
              : t('uaeShippingNote')}
          </p>
          {currency !== 'AED' && (
            <p className="muted small" style={{ margin: '0 0 6px' }}>
              {t('settlementNote', { aed: formatPrice(total, 'AED') })}
            </p>
          )}
          <div className="row-between total"><span>{t('totalLabel')}</span><b>{formatPrice(total)}</b></div>
          {error && (
            <div className="stack-xs">
              <p className="error small">{error}</p>
              <button type="button" className="link-btn" onClick={clearCart}>{t('clearAndRestart')}</button>
            </div>
          )}
          {isExpressMethod && (
            <StripeExpressButton
              publishableKey={settings.stripePublishableKey}
              amount={total}
              currency={settings.currencyCode || 'AED'}
              method={form.payment}
              lang={lang}
              validateForm={validateCheckoutForm}
              onCreateOrder={createExpressOrder}
              onComplete={handleExpressComplete}
              onError={setError}
              onAvailability={setWalletAvailable}
            />
          )}
          {isExpressMethod && walletAvailable === false && (
            <p className="muted small" style={{ margin: '6px 0' }}>
              {form.payment === 'apple' ? t('appleWalletHint') : t('googleWalletHint')}
            </p>
          )}
          {(!isExpressMethod || walletAvailable === false) && (
            <button className="btn btn-block" disabled={sending}>{sending ? t('sending') : t('confirmOrder')}</button>
          )}
        </aside>
      </form>
    </div>
  );
}
