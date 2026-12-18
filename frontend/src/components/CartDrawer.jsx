import { Link } from 'react-router-dom';
import AbayaArt from './AbayaArt';
import { IconClose, IconMinus, IconPlus } from './Icons';
import { useShop } from '../context/ShopContext';
import { STORE, formatPrice } from '../config';
import { CUSTOM_SIZE } from '../data/categories';

export function FreeShippingBar({ subtotal }) {
  const { settings, t } = useShop();
  const freeOver = settings?.freeShippingOver ?? STORE.freeShippingOver;
  const fixedRate = settings?.defaultShippingRate ?? STORE.defaultShippingRate ?? 35;
  if (!freeOver || freeOver <= 0) {
    return (
      <div className="ship-bar">
        <p>{t('fixedShippingBar')} <b>{formatPrice(fixedRate)}</b></p>
      </div>
    );
  }
  const left = freeOver - subtotal;
  const pct = Math.min(100, (subtotal / freeOver) * 100);
  return (
    <div className="ship-bar">
      <p>{left > 0 ? t('leftForFreeShipping', { amount: formatPrice(left) }) : t('eligibleFreeShipping')}</p>
      <div className="ship-track"><span style={{ width: `${pct}%` }} /></div>
    </div>
  );
}

export function CartLine({ item, compact }) {
  const { updateQty, removeFromCart, t, localize } = useShop();
  const name = localize(item);
  const colorName = localize(item.color);
  return (
    <div className="cart-line">
      <Link to={`/products/${item.slug}`} className="cart-thumb">
        {item.image ? <img src={item.image} alt={name} /> : <AbayaArt color={item.color.hex} trim={item.trim} kind={item.kind} />}
      </Link>
      <div className="cart-info">
        <Link to={`/products/${item.slug}`} className="cart-name">{name}</Link>
        <p className="muted">{colorName} / {item.size === CUSTOM_SIZE ? t('customSize') : item.size}</p>
        {item.customDetails && <p className="muted small custom-details-note">{item.customDetails}</p>}
        <div className="cart-row">
          <div className="qty">
            <button onClick={() => updateQty(item.key, item.qty + 1)} aria-label={t('increaseQty')}><IconPlus width={14} height={14} /></button>
            <span>{item.qty}</span>
            <button onClick={() => updateQty(item.key, item.qty - 1)} aria-label={t('decreaseQty')}><IconMinus width={14} height={14} /></button>
          </div>
          <b>{formatPrice(item.price * item.qty)}</b>
        </div>
        {!compact && <button className="link-btn" onClick={() => removeFromCart(item.key)}>{t('remove')}</button>}
      </div>
    </div>
  );
}

export default function CartDrawer() {
  const { cart, cartOpen, setCartOpen, subtotal, cartCount, t } = useShop();
  return (
    <>
      <div className={`overlay ${cartOpen ? 'show' : ''}`} onClick={() => setCartOpen(false)} />
      <aside className={`drawer drawer-end ${cartOpen ? 'open' : ''}`} aria-hidden={!cartOpen} inert={!cartOpen ? '' : undefined}>
        <div className="drawer-head">
          <h3>{t('shoppingCart')} ({cartCount})</h3>
          <button className="icon-btn" onClick={() => setCartOpen(false)} aria-label={t('close')}><IconClose /></button>
        </div>
        {cart.length === 0 ? (
          <div className="empty">
            <p>{t('cartEmpty')}</p>
            <Link to="/collections/abayas" className="btn" onClick={() => setCartOpen(false)}>{t('shopNow')}</Link>
          </div>
        ) : (
          <>
            <FreeShippingBar subtotal={subtotal} />
            <div className="drawer-body">
              {cart.map((item) => <CartLine key={item.key} item={item} />)}
            </div>
            <div className="drawer-foot">
              <div className="row-between"><span>{t('subtotal')}</span><b>{formatPrice(subtotal)}</b></div>
              <p className="muted small">{t('cartTaxNote')}</p>
              <Link to="/checkout" className="btn btn-block" onClick={() => setCartOpen(false)}>{t('checkoutBtn')}</Link>
              <Link to="/cart" className="btn btn-outline btn-block" onClick={() => setCartOpen(false)}>{t('viewCartBtn')}</Link>
            </div>
          </>
        )}
      </aside>
    </>
  );
}
