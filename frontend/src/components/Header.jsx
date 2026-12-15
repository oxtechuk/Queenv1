import { useEffect, useState } from 'react';
import { Link, NavLink, useLocation } from 'react-router-dom';
import Logo from './Logo';
import SearchBar from './SearchBar';
import { IconSearch, IconBag, IconHeart, IconUser, IconMenu, IconClose, IconChevron, IconHome } from './Icons';
import { useShop } from '../context/ShopContext';
import { STORE, formatPrice, waUrl } from '../config';

function AnnouncementBar({ announcements = [], freeShippingOver = 500 }) {
  const list = announcements.length ? announcements : [`شحن مجاني للطلبات فوق ${formatPrice(freeShippingOver)}`];
  const [i, setI] = useState(0);
  useEffect(() => {
    if (list.length < 2) return undefined;
    const t = setInterval(() => setI((x) => (x + 1) % list.length), 4500);
    return () => clearInterval(t);
  }, [list.length]);
  return (
    <div className="announce">
      <div className="container announce-inner">
        <span key={i} className="announce-text">{list[i % list.length]}</span>
      </div>
    </div>
  );
}

export default function Header() {
  const { cartCount, wishlist, setCartOpen, menu, settings, user } = useShop();
  const [drawer, setDrawer] = useState(false);
  const [openSub, setOpenSub] = useState(null);
  const [searchOpen, setSearchOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const location = useLocation();

  useEffect(() => {
    setDrawer(false);
    setSearchOpen(false);
  }, [location]);

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 38);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  useEffect(() => {
    document.body.classList.toggle('no-scroll', drawer);
  }, [drawer]);

  const whatsapp = settings?.whatsapp || STORE.whatsapp;
  const isHome = location.pathname === '/';
  const isTransparent = isHome && !scrolled && !searchOpen && !drawer;
  const activeLogo = isTransparent ? (settings?.logoTransparent || settings?.logo) : settings?.logo;
  const storeAlt = settings?.name || 'كوين سهيلة';

  return (
    <>
      <AnnouncementBar announcements={settings?.announcements} freeShippingOver={settings?.freeShippingOver} />
      <div className={isHome && !searchOpen ? 'header-anchor' : undefined}>
        <header className={`header ${isHome ? 'home-header' : ''} ${isTransparent ? 'transparent' : ''} ${scrolled ? 'scrolled' : ''}`}>
          <div className="container header-main">
            <div className="header-side">
              <button className="icon-btn only-mobile" onClick={() => setDrawer(true)} aria-label="القائمة">
                <IconMenu />
              </button>
              <button className="icon-btn only-desktop" onClick={() => setSearchOpen((s) => !s)} aria-label="بحث">
                <IconSearch />
              </button>
              <span className="currency-pill only-desktop" title="العملة">{settings?.currency || STORE.currency} · {STORE.currencyCode}</span>
            </div>
            <Logo src={activeLogo} alt={storeAlt} light={isTransparent} />
            <div className="header-side end">
            <Link to="/account" className="icon-btn only-desktop" aria-label="الحساب" title={user ? user.name : 'الحساب'}><IconUser /></Link>
            <Link to="/wishlist" className="icon-btn only-desktop" aria-label="المفضلة">
              <IconHeart />
              {wishlist.length > 0 && <span className="count">{wishlist.length}</span>}
            </Link>
            <button className="icon-btn only-mobile" onClick={() => setSearchOpen((s) => !s)} aria-label="بحث">
              <IconSearch />
            </button>
          </div>
        </div>

        {searchOpen && <SearchBar onClose={() => setSearchOpen(false)} />}

        <nav className="nav only-desktop" aria-label="القائمة الرئيسية">
          <ul className="container nav-list">
            {menu.map((item) => (
              <li key={item.label} className={item.mega ? 'has-mega' : ''}>
                <NavLink to={item.to} className={item.highlight ? 'nav-sale' : ''}>
                  {item.label}
                  {item.mega && <IconChevron dir="down" width={14} height={14} />}
                </NavLink>
                {item.mega && (
                  <div className="mega">
                    <div className="container mega-inner">
                      {item.mega.map((col) => (
                        <div key={col.title}>
                          <h4>{col.title}</h4>
                          {col.links.map((l) => (
                            <Link key={l.label} to={l.to}>{l.label}</Link>
                          ))}
                        </div>
                      ))}
                      <Link to="/collections/new" className="mega-promo">
                        <img src="/images/hero-1.jpg" alt="" loading="lazy" />
                        <span>وصل حديثاً</span>
                      </Link>
                    </div>
                  </div>
                )}
              </li>
            ))}
          </ul>
        </nav>
      </header>
      </div>

      {/* Mobile drawer */}
      <div className={`overlay ${drawer ? 'show' : ''}`} onClick={() => setDrawer(false)} />
      <aside className={`drawer drawer-start ${drawer ? 'open' : ''}`} aria-hidden={!drawer}>
        <div className="drawer-head">
          <Logo compact src={settings?.logo || settings?.logoTransparent} alt={storeAlt} />
          <button className="icon-btn" onClick={() => setDrawer(false)} aria-label="إغلاق"><IconClose /></button>
        </div>
        <ul className="drawer-menu">
          {menu.map((item) => (
            <li key={item.label}>
              {item.mega ? (
                <>
                  <button className="drawer-link" onClick={() => setOpenSub(openSub === item.label ? null : item.label)} aria-expanded={openSub === item.label}>
                    {item.label}
                    <IconChevron dir="down" width={16} height={16} />
                  </button>
                  {openSub === item.label && (
                    <div className="drawer-sub">
                      <Link to={item.to}>عرض الكل</Link>
                      {item.mega.flatMap((c) => c.links).map((l) => (
                        <Link key={l.label} to={l.to}>{l.label}</Link>
                      ))}
                    </div>
                  )}
                </>
              ) : (
                <Link className={`drawer-link ${item.highlight ? 'nav-sale' : ''}`} to={item.to}>{item.label}</Link>
              )}
            </li>
          ))}
          <li><Link className="drawer-link" to="/account">{user ? `حسابي (${user.name})` : 'تسجيل الدخول'}</Link></li>
        </ul>
        <div className="drawer-help">
          <p>تحتاجين مساعدة في اختيار المقاس؟</p>
          <a className="btn btn-outline btn-sm" href={waUrl(whatsapp)} target="_blank" rel="noopener noreferrer">راسلينا على واتساب</a>
        </div>
      </aside>

      {/* Mobile bottom tab bar */}
      <nav className="tabbar only-mobile" aria-label="التنقل السريع">
        <NavLink to="/" end className="tabbar-item">
          <IconHome width={22} height={22} />
          <span>الرئيسية</span>
        </NavLink>
        <NavLink to="/wishlist" className="tabbar-item">
          <IconHeart width={22} height={22} />
          <span>المفضلة</span>
          {wishlist.length > 0 && <span className="count">{wishlist.length}</span>}
        </NavLink>
        <NavLink to="/account" className="tabbar-item">
          <IconUser width={22} height={22} />
          <span>حسابي</span>
        </NavLink>
        <button className="tabbar-item" onClick={() => setCartOpen(true)}>
          <IconBag width={22} height={22} />
          <span>السلة</span>
          {cartCount > 0 && <span className="count">{cartCount}</span>}
        </button>
      </nav>
    </>
  );
}
