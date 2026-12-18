import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useShop } from '../context/ShopContext';
import { CartLine, FreeShippingBar } from '../components/CartDrawer';
import { formatPrice } from '../config';

export default function Cart() {
  const { cart, subtotal, clearCart, coupon, applyCoupon, clearCoupon, t } = useShop();
  const [code, setCode] = useState(coupon?.code || '');
  const [msg, setMsg] = useState('');
  const [checking, setChecking] = useState(false);

  const discount = coupon?.valid ? Number(coupon.discount || 0) : 0;

  const handleCoupon = async () => {
    if (!code.trim()) return;
    setChecking(true);
    setMsg('');
    try {
      const res = await applyCoupon(code.trim());
      if (!res.valid) setMsg(res.message || t('invalidCoupon'));
    } catch (err) {
      setMsg(err.message || t('couponVerifyError'));
    } finally {
      setChecking(false);
    }
  };

  return (
    <div className="page container narrow">
      <h1 className="page-title">{t('shoppingCart')}</h1>
      {cart.length === 0 ? (
        <div className="empty">
          <p>{t('cartEmptyPage')}</p>
          <Link to="/collections/abayas" className="btn">{t('shopAbayas')}</Link>
        </div>
      ) : (
        <div className="cart-page">
          <div>
            <FreeShippingBar subtotal={subtotal} />
            {cart.map((item) => <CartLine key={item.key} item={item} />)}
            <button className="link-btn" onClick={clearCart}>{t('clearCartBtn')}</button>
          </div>
          <aside className="summary">
            <h3>{t('orderSummary')}</h3>
            <div className="row-between"><span>{t('subtotal')}</span><b>{formatPrice(subtotal)}</b></div>
            {discount > 0 && (
              <div className="row-between">
                <span>{t('discountLabel')} ({coupon.code}) <button type="button" className="link-btn" onClick={clearCoupon}>{t('remove')}</button></span>
                <b>-{formatPrice(discount)}</b>
              </div>
            )}
            <div className="row-between"><span>{t('shippingLabel')}</span><span className="muted">{t('calculatedAtCheckout')}</span></div>
            <label className="coupon">
              <input placeholder={t('couponPlaceholder')} value={code} onChange={(e) => setCode(e.target.value)} />
              <button className="btn btn-outline btn-sm" type="button" onClick={handleCoupon} disabled={checking}>
                {checking ? '...' : t('applyBtn')}
              </button>
            </label>
            {msg && <p className="error small">{msg}</p>}
            <Link to="/checkout" className="btn btn-block">{t('checkoutBtn')}</Link>
          </aside>
        </div>
      )}
    </div>
  );
}
