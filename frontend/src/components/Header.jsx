import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useLocation } from 'react-router-dom';
import Logo from './Logo';
import SearchBar from './SearchBar';
import { IconSearch, IconBag, IconHeart, IconUser, IconMenu, IconClose, IconChevron, IconHome, IconGlobe, IconGrid } from './Icons';
import { useShop } from '../context/ShopContext';
import { CURRENCIES, STORE, formatPrice, getCurrencyMeta, waUrl } from '../config';
import { localizeAnnouncement, localizeText } from '../i18n';

function AnnouncementBar({ announcements = [], freeShippingOver = 500 }) {
  const { lang, currency } = useShop();
  const baseList = announcements.length ? announcements : [`شحن مجاني للطلبات فوق ${formatPrice(freeShippingOver, currency, lang)}`];
  const list = baseList.map((txt) => localizeAnnouncement(txt, lang, (v) => formatPrice(v, currency, lang)));
  const [i, setI] = useState(0);
  useEffect(() => {
    if (list.length < 2) return undefined;
    const t = setInterval(() => setI((x) => (x + 1) % list.length), 4500);
    return () => clearInterval(t);
  }, [list.length]);
  return (
    <div className="announce">
      <div className="container announce-inner">
        <span key={`${lang}-${i}`} className="announce-text">{list[i % list.length]}</span>
      </div>
    </div>
  );
}

function CurrencySwitcher({ align = 'start', compactMobile = false }) {
  const { currency, setCurrency, lang, t } = useShop();
  const [open, setOpen] = useState(false);
  const wrapRef = useRef(null);
  const meta = getCurrencyMeta(currency);

  useEffect(() => {
    if (!open) return undefined;
    const onDown = (e) => {
      if (wrapRef.current && !wrapRef.current.contains(e.target)) setOpen(false);
    };
    const onKey = (e) => {
      if (e.key === 'Escape') setOpen(false);
    };
    document.addEventListener('mousedown', onDown);
    document.addEventListener('keydown', onKey);
    return () => {
      document.removeEventListener('mousedown', onDown);
      document.removeEventListener('keydown', onKey);
    };
  }, [open]);

  const symbol = lang === 'en' ? meta.symbolEn : meta.symbolAr;
  const pillLabel = meta.code === symbol ? meta.code : `${symbol} · ${meta.code}`;

  return (
    <div ref={wrapRef} className={`currency-switcher ${align === 'end' ? 'align-end' : ''} ${compactMobile ? 'only-mobile' : 'only-desktop'}`}>
      <button
        type="button"
        className={`currency-pill is-btn ${open ? 'open' : ''}`}
        onClick={() => setOpen((v) => !v)}
        aria-haspopup="listbox"
        aria-expanded={open}
        title={t('currencyTitle')}
        aria-label={t('currencyTitle')}
      >
        <span className="currency-flag" aria-hidden="true">{meta.flag}</span>
        <span className="currency-code">{compactMobile ? meta.code : pillLabel}</span>
        <IconChevron dir="down" width={13} height={13} />
      </button>

      {open && (
        <ul className="currency-menu" role="listbox" aria-label={t('currencyTitle')}>
          {CURRENCIES.map((c) => {
            const active = c.code === currency;
            return (
              <li key={c.code}>
                <button
                  type="button"
                  role="option"
                  aria-selected={active}
                  className={`currency-option ${active ? 'active' : ''}`}
                  onClick={() => {
                    setCurrency(c.code);
                    setOpen(false);
                  }}
                >
                  <span className="currency-opt-main">
                    <span aria-hidden="true">{c.flag}</span>
                    <span>{lang === 'en' ? c.nameEn : c.nameAr}</span>
                  </span>
                  <span className="currency-opt-code">{c.code}</span>
                </button>
              </li>
            );
          })}
        </ul>
      )}
    </div>
  );
}

export default function Header() {
  const { cartCount, wishlist, setCartOpen, menu, settings, user, lang, toggleLang, currency, setCurrency, t, localize } = useShop();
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
  const storeAlt = lang === 'en' ? (settings?.nameEn || STORE.nameEn) : (settings?.name || STORE.name);

  return (
    <>
      <AnnouncementBar announcements={settings?.announcements} freeShippingOver={settings?.freeShippingOver} />
      <div className={isHome && !searchOpen ? 'header-anchor' : undefined}>
        <header className={`header ${isHome ? 'home-header' : ''} ${isTransparent ? 'transparent' : ''} ${scrolled ? 'scrolled' : ''}`}>
          <div className="container header-main">
            <div className="header-side">
              <button className="icon-btn only-mobile" onClick={() => setDrawer(true)} aria-label={t('menu')}>
                <IconMenu />
              </button>
              <button className="icon-btn only-desktop" onClick={() => setSearchOpen((s) => !s)} aria-label={t('search')}>
                <IconSearch />
              </button>
              <CurrencySwitcher align="start" />
            </div>
            <Logo src={activeLogo} alt={storeAlt} light={isTransparent} />
            <div className="header-side end">
              <CurrencySwitcher align="end" compactMobile />
              <Link to="/account" className="icon-btn only-desktop" aria-label={t('account')} title={user ? user.name : t('account')}><IconUser /></Link>
              <Link to="/wishlist" className="icon-btn only-desktop" aria-label={t('wishlist')}>
                <IconHeart />
                {wishlist.length > 0 && <span className="count">{wishlist.length}</span>}
              </Link>
              <button className="icon-btn only-mobile" onClick={() => setSearchOpen((s) => !s)} aria-label={t('search')}>
                <IconSearch />
              </button>
            </div>
          </div>

          {searchOpen && <SearchBar onClose={() => setSearchOpen(false)} />}

          <nav className="nav only-desktop" aria-label={t('mainNav')}>
            <ul className="container nav-list">
              {menu.map((item) => {
                const label = localize(item, 'label');
                return (
                  <li key={item.label} className={item.mega ? 'has-mega' : ''}>
                    <NavLink to={item.to} className={item.highlight ? 'nav-sale' : ''}>
                      {label}
                      {item.mega && <IconChevron dir="down" width={14} height={14} />}
                    </NavLink>
                    {item.mega && (
                      <div className="mega">
                        <div className="container mega-inner">
                          {item.mega.map((col) => (
                            <div key={col.title}>
                              <h4>{localizeText(col.title)}</h4>
                              {col.links.map((l) => (
                                <Link key={l.label} to={l.to}>{localize(l, 'label')}</Link>
                              ))}
                            </div>
                          ))}
                          <Link to="/collections/new" className="mega-promo">
                            <img src="/images/hero-1.jpg" alt="" loading="lazy" />
                            <span>{t('newArrivals')}</span>
                          </Link>
                        </div>
                      </div>
                    )}
                  </li>
                );
              })}
              <li className="nav-lang-item">
                <button
                  type="button"
                  className="nav-lang-btn"
                  onClick={toggleLang}
                  aria-label={t('switchLangLabel')}
                  title={t('switchLangLabel')}
                >
                  <IconGlobe width={15} height={15} />
                  <span>{t('switchLangShort')}</span>
                </button>
              </li>
            </ul>
          </nav>
        </header>
      </div>

      {/* Mobile drawer */}
      <div className={`overlay ${drawer ? 'show' : ''}`} onClick={() => setDrawer(false)} />
      <aside className={`drawer drawer-start ${drawer ? 'open' : ''}`} aria-hidden={!drawer} inert={!drawer ? '' : undefined}>
        <div className="drawer-head">
          <Logo compact src={settings?.logo || settings?.logoTransparent} alt={storeAlt} />
          <button className="icon-btn" onClick={() => setDrawer(false)} aria-label={t('close')}><IconClose /></button>
        </div>
        <ul className="drawer-menu">
          {menu.map((item) => {
            const label = localize(item, 'label');
            return (
              <li key={item.label}>
                {item.mega ? (
                  <>
                    <button className="drawer-link" onClick={() => setOpenSub(openSub === item.label ? null : item.label)} aria-expanded={openSub === item.label}>
                      {label}
                      <IconChevron dir="down" width={16} height={16} />
                    </button>
                    {openSub === item.label && (
                      <div className="drawer-sub">
                        <Link to={item.to}>{t('viewAll')}</Link>
                        {item.mega.flatMap((c) => c.links).map((l) => (
                          <Link key={l.label} to={l.to}>{localize(l, 'label')}</Link>
                        ))}
                      </div>
                    )}
                  </>
                ) : (
                  <Link className={`drawer-link ${item.highlight ? 'nav-sale' : ''}`} to={item.to}>{label}</Link>
                )}
              </li>
            );
          })}
          <li><Link className="drawer-link" to="/account">{user ? `${t('myAccount')} (${user.name})` : t('login')}</Link></li>
        </ul>
        <div className="drawer-prefs">
          <div className="drawer-pref-row">
            <span>{t('languageLabel')}</span>
            <button type="button" className="btn btn-outline btn-sm" onClick={toggleLang}>
              <IconGlobe width={15} height={15} /> {t('switchLangShort')}
            </button>
          </div>
          <div className="drawer-pref-row">
            <span>{t('currencyLabel')}</span>
            <select value={currency} onChange={(e) => setCurrency(e.target.value)} aria-label={t('currencyTitle')}>
              {CURRENCIES.map((c) => (
                <option key={c.code} value={c.code}>{c.flag} {c.code}</option>
              ))}
            </select>
          </div>
        </div>
        <div className="drawer-help">
          <p>{t('needSizeHelp')}</p>
          <a className="btn btn-outline btn-sm" href={waUrl(whatsapp)} target="_blank" rel="noopener noreferrer">{t('whatsappUs')}</a>
        </div>
      </aside>

      {/* Mobile bottom tab bar */}
      <nav className="tabbar only-mobile" aria-label={t('quickNav')}>
        <NavLink to="/" end className="tabbar-item">
          <IconHome width={22} height={22} />
          <span>{t('home')}</span>
        </NavLink>
        <NavLink to="/collections/all" className="tabbar-item">
          <IconGrid width={22} height={22} />
          <span>{t('shopTab')}</span>
        </NavLink>
        <NavLink to="/wishlist" className="tabbar-item">
          <IconHeart width={22} height={22} />
          <span>{t('wishlist')}</span>
          {wishlist.length > 0 && <span className="count">{wishlist.length}</span>}
        </NavLink>
        <NavLink to="/account" className="tabbar-item">
          <IconUser width={22} height={22} />
          <span>{t('myAccount')}</span>
        </NavLink>
        <button className="tabbar-item" onClick={() => setCartOpen(true)}>
          <IconBag width={22} height={22} />
          <span>{t('cart')}</span>
          {cartCount > 0 && <span className="count">{cartCount}</span>}
        </button>
      </nav>
    </>
  );
}
