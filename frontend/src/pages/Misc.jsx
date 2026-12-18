import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import ProductCard from '../components/ProductCard';
import { useShop } from '../context/ShopContext';
import { getMyOrders, getProducts } from '../api';
import { useAsync } from '../api/useAsync';
import { formatPrice } from '../config';
import { SplitBanner, TrustStrip } from '../components/HomeSections';

export function Wishlist() {
  const { wishlist, t } = useShop();
  const { data, loading } = useAsync(
    () => (wishlist.length ? getProducts({ ids: wishlist.join(','), perPage: 50 }) : Promise.resolve({ items: [] })),
    [wishlist.join(',')]
  );
  const items = data?.items || [];

  return (
    <div className="page container">
      <h1 className="page-title">{t('wishlist')}</h1>
      {loading && wishlist.length > 0 ? (
        <div className="grid-products">{[1, 2, 3].map((i) => <div key={i} className="skeleton" />)}</div>
      ) : items.length ? (
        <div className="grid-products">{items.map((p) => <ProductCard key={p.id} product={p} />)}</div>
      ) : (
        <div className="empty">
          <p>{t('wishlistEmpty')}</p>
          <Link className="btn" to="/collections/abayas">{t('browseAbayas')}</Link>
        </div>
      )}
    </div>
  );
}

export function Account() {
  const { user, authLogin, authRegister, authLogout, t } = useShop();
  const [mode, setMode] = useState('login');
  const [form, setForm] = useState({ name: '', phone: '', email: '', login: '', password: '' });
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [orders, setOrders] = useState([]);

  useEffect(() => {
    if (user) {
      getMyOrders().then(setOrders).catch(() => {});
    } else {
      setOrders([]);
    }
  }, [user]);

  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));

  const submit = async (e) => {
    e.preventDefault();
    setError('');
    setBusy(true);
    try {
      if (mode === 'login') {
        await authLogin({ login: form.login, password: form.password });
      } else {
        await authRegister({
          name: form.name,
          phone: form.phone,
          email: form.email || undefined,
          password: form.password,
        });
      }
    } catch (err) {
      setError(err.message || t('opError'));
    } finally {
      setBusy(false);
    }
  };

  if (user) {
    return (
      <div className="page container narrow">
        <div className="row-between">
          <h1 className="page-title">{t('welcomeName', { name: user.name })}</h1>
          <button className="btn btn-outline btn-sm" onClick={authLogout}>{t('logoutBtn')}</button>
        </div>
        <p className="muted">{user.phone} {user.email ? `· ${user.email}` : ''}</p>
        <h3>{t('myOrders')}</h3>
        {orders.length === 0 ? (
          <p className="muted">{t('noOrdersYet')}</p>
        ) : (
          <div className="summary">
            {orders.map((o) => (
              <div key={o.number} className="row-between" style={{ paddingBlock: '8px', borderBottom: '1px solid var(--border, #eee)' }}>
                <div>
                  <b>{o.number}</b>
                  <div className="muted small">{o.status} · {o.paymentMethod}</div>
                </div>
                <b>{formatPrice(o.total)}</b>
              </div>
            ))}
          </div>
        )}
      </div>
    );
  }

  return (
    <div className="page container narrow">
      <h1 className="page-title">{mode === 'login' ? t('login') : t('createAccountTitle')}</h1>
      <form className="auth" onSubmit={submit}>
        {mode === 'register' ? (
          <>
            <label>{t('fullName')}<input required value={form.name} onChange={set('name')} /></label>
            <label>{t('phoneLabel')}<input required type="tel" placeholder="05xxxxxxxx" value={form.phone} onChange={set('phone')} /></label>
            <label>{t('emailOptional')}<input type="email" value={form.email} onChange={set('email')} /></label>
          </>
        ) : (
          <label>{t('phoneOrEmail')}<input required value={form.login} onChange={set('login')} /></label>
        )}
        <label>{t('passwordLabel')}<input type="password" required value={form.password} onChange={set('password')} /></label>
        {error && <p className="error small">{error}</p>}
        <button className="btn btn-block" disabled={busy}>{busy ? t('processing') : mode === 'login' ? t('signInBtn') : t('registerBtn')}</button>
        <p className="center muted small">
          {mode === 'login' ? (
            <>{t('noAccountPrompt')} <button type="button" className="link-btn" onClick={() => { setMode('register'); setError(''); }}>{t('createAccountTitle')}</button></>
          ) : (
            <>{t('hasAccountPrompt')} <button type="button" className="link-btn" onClick={() => { setMode('login'); setError(''); }}>{t('login')}</button></>
          )}
        </p>
      </form>
    </div>
  );
}

export function About() {
  const { t } = useShop();
  return (
    <div className="page">
      <div className="collection-hero"><div className="container"><h1>{t('ourStory')}</h1></div></div>
      <SplitBanner />
      <TrustStrip />
    </div>
  );
}

export function StaticPage() {
  const { slug } = useParams();
  const { t } = useShop();
  const cards = t('shippingPageCards');
  const pages = t('staticPages');

  if (slug === 'shipping') {
    return (
      <div className="page container narrow">
        <h1 className="page-title">{t('footerShipping')}</h1>
        <div className="shipping-cards">
          <section className="shipping-card">
            <h3>{cards.uaeTitle}</h3>
            <p className="muted">{cards.uaeDesc.replace('{std}', formatPrice(35)).replace('{remote}', formatPrice(50))}</p>
            <ul>
              {cards.uaeBullets.map((b) => <li key={b}>{b}</li>)}
            </ul>
          </section>

          <section className="shipping-card">
            <h3>{cards.landTitle}</h3>
            <p className="muted">{cards.landDesc.replace('{base}', formatPrice(75)).replace('{extra}', formatPrice(25))}</p>
            <ul>
              {cards.landBullets.map((b) => <li key={b}>{b}</li>)}
            </ul>
          </section>

          <section className="shipping-card">
            <h3>{cards.airTitle}</h3>
            <p className="muted">{cards.airDesc.replace('{base}', formatPrice(90)).replace('{extra}', formatPrice(55))}</p>
            <ul>
              {cards.airBullets.map((b) => <li key={b}>{b}</li>)}
            </ul>
          </section>
        </div>
      </div>
    );
  }

  const [title, body] = pages[slug] || [t('pageNotFound'), ''];
  return (
    <div className="page container narrow">
      <h1 className="page-title">{title}</h1>
      <p className="prose">{body}</p>
    </div>
  );
}
