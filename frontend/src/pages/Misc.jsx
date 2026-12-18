import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import ProductCard from '../components/ProductCard';
import { useShop } from '../context/ShopContext';
import { getMyOrders, getProducts } from '../api';
import { useAsync } from '../api/useAsync';
import { formatPrice } from '../config';
import { SplitBanner, TrustStrip } from '../components/HomeSections';

export function Wishlist() {
  const { wishlist } = useShop();
  const { data, loading } = useAsync(
    () => (wishlist.length ? getProducts({ ids: wishlist.join(','), perPage: 50 }) : Promise.resolve({ items: [] })),
    [wishlist.join(',')]
  );
  const items = data?.items || [];

  return (
    <div className="page container">
      <h1 className="page-title">المفضلة</h1>
      {loading && wishlist.length > 0 ? (
        <div className="grid-products">{[1, 2, 3].map((i) => <div key={i} className="skeleton" />)}</div>
      ) : items.length ? (
        <div className="grid-products">{items.map((p) => <ProductCard key={p.id} product={p} />)}</div>
      ) : (
        <div className="empty">
          <p>لم تضيفي أي منتج للمفضلة بعد.</p>
          <Link className="btn" to="/collections/abayas">تصفحي العباءات</Link>
        </div>
      )}
    </div>
  );
}

export function Account() {
  const { user, authLogin, authRegister, authLogout } = useShop();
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
      setError(err.message || 'تعذر إتمام العملية');
    } finally {
      setBusy(false);
    }
  };

  if (user) {
    return (
      <div className="page container narrow">
        <div className="row-between">
          <h1 className="page-title">أهلاً {user.name}</h1>
          <button className="btn btn-outline btn-sm" onClick={authLogout}>تسجيل الخروج</button>
        </div>
        <p className="muted">{user.phone} {user.email ? `· ${user.email}` : ''}</p>
        <h3>طلباتي</h3>
        {orders.length === 0 ? (
          <p className="muted">لا توجد طلبات مسجلة بعد.</p>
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
      <h1 className="page-title">{mode === 'login' ? 'تسجيل الدخول' : 'إنشاء حساب جديد'}</h1>
      <form className="auth" onSubmit={submit}>
        {mode === 'register' ? (
          <>
            <label>الاسم الكامل<input required value={form.name} onChange={set('name')} /></label>
            <label>رقم الجوال<input required type="tel" placeholder="05xxxxxxxx" value={form.phone} onChange={set('phone')} /></label>
            <label>البريد الإلكتروني (اختياري)<input type="email" value={form.email} onChange={set('email')} /></label>
          </>
        ) : (
          <label>رقم الجوال أو البريد الإلكتروني<input required value={form.login} onChange={set('login')} /></label>
        )}
        <label>كلمة المرور<input type="password" required value={form.password} onChange={set('password')} /></label>
        {error && <p className="error small">{error}</p>}
        <button className="btn btn-block" disabled={busy}>{busy ? 'جاري التنفيذ...' : mode === 'login' ? 'دخول' : 'تسجيل'}</button>
        <p className="center muted small">
          {mode === 'login' ? (
            <>ليس لديك حساب؟ <button type="button" className="link-btn" onClick={() => { setMode('register'); setError(''); }}>إنشاء حساب جديد</button></>
          ) : (
            <>لديك حساب بالفعل؟ <button type="button" className="link-btn" onClick={() => { setMode('login'); setError(''); }}>تسجيل الدخول</button></>
          )}
        </p>
      </form>
    </div>
  );
}

export function About() {
  return (
    <div className="page">
      <div className="collection-hero"><div className="container"><h1>قصتنا</h1></div></div>
      <SplitBanner />
      <TrustStrip />
    </div>
  );
}

const PAGES = {
  returns: ['الاستبدال والاسترجاع', 'يمكنك الاستبدال أو الاسترجاع خلال 14 يوماً من الاستلام بشرط أن تكون القطعة بحالتها الأصلية.'],
  sizes: ['دليل المقاسات', 'مقاسات العبايات المتوفرة: 52 · 54 · 56 · 58 · 60 (الطول بالإنش). غير متأكدة من المقاس؟ راسلينا على الواتساب وسنساعدك فوراً.'],
  faq: ['الأسئلة الشائعة', 'للاستفسارات تواصلي معنا عبر الواتساب وسنرد عليك في أسرع وقت.'],
  privacy: ['سياسة الخصوصية', 'نحترم خصوصيتك ولا نشارك بياناتك مع أي طرف ثالث.'],
  terms: ['الشروط والأحكام', 'باستخدامك للمتجر فإنك توافقين على الشروط والأحكام.'],
};

export function StaticPage() {
  const { slug } = useParams();

  if (slug === 'shipping') {
    return (
      <div className="page container narrow">
        <h1 className="page-title">الشحن والتوصيل</h1>
        <div className="shipping-cards">
          <section className="shipping-card">
            <h3>🚚 التوصيل داخل الإمارات (يومياً)</h3>
            <p className="muted">توصيل يومي لجميع الإمارات برسوم <b>35 د.إ</b>، عدا المنطقة الغربية والمناطق البعيدة من العين برسوم <b>50 د.إ</b>.</p>
            <ul>
              <li>دوام عمل 7 أيام في الأسبوع بدون عطلات</li>
              <li>التوصيل من الباب للباب مباشرة لعنوانك</li>
              <li>متابعة فورية لحالة الطلب عبر الواتساب</li>
            </ul>
          </section>

          <section className="shipping-card">
            <h3>🚚 الشحن البري إلى دول الخليج</h3>
            <p className="muted">إذا كان وزن الشحنة كيلو واحد أو أقل، رسوم الشحن <b>75 د.إ</b>، ولكل كيلو إضافي <b>25 د.إ</b>.</p>
            <ul>
              <li>توصيل من الباب للباب خلال <b>5 إلى 7 أيام</b></li>
              <li>رابط تتبع خاص لكل شحنة</li>
              <li>تغليف مجاني للحفاظ على سلامة الشحنة 📦</li>
            </ul>
          </section>

          <section className="shipping-card">
            <h3>✈️ الشحن الجوي إلى دول الخليج</h3>
            <p className="muted">إذا كان وزن الشحنة كيلو واحد أو أقل، رسوم الشحن <b>90 د.إ</b>، ولكل كيلو إضافي <b>55 د.إ</b>.</p>
            <ul>
              <li>توصيل سريع من الباب للباب خلال <b>3 إلى 5 أيام</b></li>
              <li>رابط تتبع خاص لكل شحنة</li>
              <li>تغليف مجاني للحفاظ على سلامة الشحنة 📦</li>
            </ul>
          </section>
        </div>
      </div>
    );
  }

  const [title, body] = PAGES[slug] || ['الصفحة غير موجودة', ''];
  return (
    <div className="page container narrow">
      <h1 className="page-title">{title}</h1>
      <p className="prose">{body}</p>
    </div>
  );
}
