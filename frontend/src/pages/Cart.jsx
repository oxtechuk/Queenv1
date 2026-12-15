import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useShop } from '../context/ShopContext';
import { CartLine, FreeShippingBar } from '../components/CartDrawer';
import { formatPrice } from '../config';

export default function Cart() {
  const { cart, subtotal, clearCart, coupon, applyCoupon, clearCoupon } = useShop();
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
      if (!res.valid) setMsg(res.message || 'كود الخصم غير صالح');
    } catch (err) {
      setMsg(err.message || 'تعذر التحقق من الكود');
    } finally {
      setChecking(false);
    }
  };

  return (
    <div className="page container narrow">
      <h1 className="page-title">سلة التسوق</h1>
      {cart.length === 0 ? (
        <div className="empty">
          <p>سلتك فارغة حالياً.</p>
          <Link to="/collections/abayas" className="btn">تسوقي العباءات</Link>
        </div>
      ) : (
        <div className="cart-page">
          <div>
            <FreeShippingBar subtotal={subtotal} />
            {cart.map((item) => <CartLine key={item.key} item={item} />)}
            <button className="link-btn" onClick={clearCart}>إفراغ السلة</button>
          </div>
          <aside className="summary">
            <h3>ملخص الطلب</h3>
            <div className="row-between"><span>المجموع الفرعي</span><b>{formatPrice(subtotal)}</b></div>
            {discount > 0 && (
              <div className="row-between">
                <span>الخصم ({coupon.code}) <button type="button" className="link-btn" onClick={clearCoupon}>إزالة</button></span>
                <b>-{formatPrice(discount)}</b>
              </div>
            )}
            <div className="row-between"><span>الشحن</span><span className="muted">يُحسب عند الدفع</span></div>
            <label className="coupon">
              <input placeholder="كود الخصم (مثال: QUEEN10)" value={code} onChange={(e) => setCode(e.target.value)} />
              <button className="btn btn-outline btn-sm" type="button" onClick={handleCoupon} disabled={checking}>
                {checking ? '...' : 'تطبيق'}
              </button>
            </label>
            {msg && <p className="error small">{msg}</p>}
            <Link to="/checkout" className="btn btn-block">إتمام الطلب</Link>
          </aside>
        </div>
      )}
    </div>
  );
}
