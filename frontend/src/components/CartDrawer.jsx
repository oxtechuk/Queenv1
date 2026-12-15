import { Link } from 'react-router-dom';
import AbayaArt from './AbayaArt';
import { IconClose, IconMinus, IconPlus } from './Icons';
import { useShop } from '../context/ShopContext';
import { STORE, formatPrice } from '../config';

export function FreeShippingBar({ subtotal }) {
  const { settings } = useShop();
  const freeOver = settings?.freeShippingOver ?? STORE.freeShippingOver;
  const fixedRate = settings?.defaultShippingRate ?? STORE.defaultShippingRate ?? 20;
  if (!freeOver || freeOver <= 0) {
    return (
      <div className="ship-bar">
        <p>شحن ثابت لجميع المناطق: <b>{formatPrice(fixedRate)}</b></p>
      </div>
    );
  }
  const left = freeOver - subtotal;
  const pct = Math.min(100, (subtotal / freeOver) * 100);
  return (
    <div className="ship-bar">
      <p>{left > 0 ? <>باقي <b>{formatPrice(left)}</b> للحصول على شحن مجاني</> : 'طلبك مؤهل للشحن المجاني'}</p>
      <div className="ship-track"><span style={{ width: `${pct}%` }} /></div>
    </div>
  );
}

export function CartLine({ item, compact }) {
  const { updateQty, removeFromCart } = useShop();
  return (
    <div className="cart-line">
      <Link to={`/products/${item.slug}`} className="cart-thumb">
        {item.image ? <img src={item.image} alt={item.name} /> : <AbayaArt color={item.color.hex} trim={item.trim} kind={item.kind} />}
      </Link>
      <div className="cart-info">
        <Link to={`/products/${item.slug}`} className="cart-name">{item.name}</Link>
        <p className="muted">{item.color.name} / {item.size}</p>
        <div className="cart-row">
          <div className="qty">
            <button onClick={() => updateQty(item.key, item.qty + 1)} aria-label="زيادة"><IconPlus width={14} height={14} /></button>
            <span>{item.qty}</span>
            <button onClick={() => updateQty(item.key, item.qty - 1)} aria-label="تقليل"><IconMinus width={14} height={14} /></button>
          </div>
          <b>{formatPrice(item.price * item.qty)}</b>
        </div>
        {!compact && <button className="link-btn" onClick={() => removeFromCart(item.key)}>إزالة</button>}
      </div>
    </div>
  );
}

export default function CartDrawer() {
  const { cart, cartOpen, setCartOpen, subtotal, cartCount } = useShop();
  return (
    <>
      <div className={`overlay ${cartOpen ? 'show' : ''}`} onClick={() => setCartOpen(false)} />
      <aside className={`drawer drawer-end ${cartOpen ? 'open' : ''}`} aria-hidden={!cartOpen}>
        <div className="drawer-head">
          <h3>سلة التسوق ({cartCount})</h3>
          <button className="icon-btn" onClick={() => setCartOpen(false)} aria-label="إغلاق"><IconClose /></button>
        </div>
        {cart.length === 0 ? (
          <div className="empty">
            <p>سلتك فارغة</p>
            <Link to="/collections/abayas" className="btn" onClick={() => setCartOpen(false)}>تسوقي الآن</Link>
          </div>
        ) : (
          <>
            <FreeShippingBar subtotal={subtotal} />
            <div className="drawer-body">
              {cart.map((item) => <CartLine key={item.key} item={item} />)}
            </div>
            <div className="drawer-foot">
              <div className="row-between"><span>المجموع الفرعي</span><b>{formatPrice(subtotal)}</b></div>
              <p className="muted small">الضريبة مشمولة. الشحن يُحسب عند الدفع.</p>
              <Link to="/checkout" className="btn btn-block" onClick={() => setCartOpen(false)}>إتمام الطلب</Link>
              <Link to="/cart" className="btn btn-outline btn-block" onClick={() => setCartOpen(false)}>عرض السلة</Link>
            </div>
          </>
        )}
      </aside>
    </>
  );
}
