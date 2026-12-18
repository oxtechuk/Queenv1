import { Suspense, lazy, useEffect } from 'react';
import { Routes, Route, useLocation } from 'react-router-dom';
import Header from './components/Header';
import Footer from './components/Footer';
import CartDrawer from './components/CartDrawer';
import { IconWhatsapp } from './components/Icons';
import { useShop } from './context/ShopContext';
import { STORE, waUrl } from './config';
import Home from './pages/Home';

const Collection = lazy(() => import('./pages/Collection'));
const Product = lazy(() => import('./pages/Product'));
const Cart = lazy(() => import('./pages/Cart'));
const Checkout = lazy(() => import('./pages/Checkout'));
const NotFound = lazy(() => import('./pages/NotFound'));
const Wishlist = lazy(() => import('./pages/Misc').then((m) => ({ default: m.Wishlist })));
const Account = lazy(() => import('./pages/Misc').then((m) => ({ default: m.Account })));
const About = lazy(() => import('./pages/Misc').then((m) => ({ default: m.About })));
const StaticPage = lazy(() => import('./pages/Misc').then((m) => ({ default: m.StaticPage })));

function ScrollTop() {
  const { pathname } = useLocation();
  useEffect(() => {
    window.scrollTo(0, 0);
  }, [pathname]);
  return null;
}

export default function App() {
  const { toast, settings, t } = useShop();

  useEffect(() => {
    const el = document.getElementById('store-schema');
    if (!el) return;
    const origin = window.location.origin || 'https://queensouhaila.ae';
    const whatsappHref = waUrl(settings?.whatsapp || STORE.whatsapp);
    const phone = settings?.phone || STORE.phone;
    const email = settings?.email || STORE.email;
    const social = settings?.social || {};
    const sameAs = [
      social.instagram || STORE.instagram,
      social.tiktok,
      social.snapchat,
      whatsappHref,
    ].filter(Boolean);

    el.textContent = JSON.stringify({
      '@context': 'https://schema.org',
      '@graph': [
        {
          '@type': ['ClothingStore', 'OnlineStore'],
          '@id': `${origin}/#organization`,
          name: `${settings?.name || STORE.name} | ${settings?.nameEn || STORE.nameEn} ${settings?.tagline || STORE.tagline}`,
          alternateName: 'Queen Souhaila',
          url: `${origin}/`,
          logo: settings?.logo || undefined,
          description: 'كوين سهيلة — عبايات عصرية لكل الأجيال. تشكيلات فاخرة بتفاصيل مطرزة، وشحن لجميع إمارات الدولة ودول الخليج.',
          telephone: phone,
          email,
          currenciesAccepted: STORE.currencyCode,
          priceRange: 'AED 500',
          address: { '@type': 'PostalAddress', addressCountry: 'AE' },
          areaServed: { '@type': 'Country', name: 'United Arab Emirates' },
          sameAs,
          contactPoint: {
            '@type': 'ContactPoint',
            telephone: phone,
            contactType: 'customer service',
            areaServed: 'AE',
            availableLanguage: ['Arabic', 'English'],
            url: whatsappHref,
          },
        },
        {
          '@type': 'WebSite',
          '@id': `${origin}/#website`,
          url: `${origin}/`,
          name: `${settings?.name || STORE.name} | عبايات عصرية لكل الأجيال`,
          publisher: { '@id': `${origin}/#organization` },
          potentialAction: {
            '@type': 'SearchAction',
            target: `${origin}/search?q={search_term_string}`,
            'query-input': 'required name=search_term_string',
          },
        },
      ],
    });
  }, [settings]);

  return (
    <>
      <ScrollTop />
      <Header />
      <main>
        <Suspense fallback={<div className="container page"><div className="skeleton tall" /></div>}>
          <Routes>
            <Route path="/" element={<Home />} />
            <Route path="/collections/:slug" element={<Collection />} />
            <Route path="/search" element={<Collection search />} />
            <Route path="/products/:slug" element={<Product />} />
            <Route path="/cart" element={<Cart />} />
            <Route path="/checkout" element={<Checkout />} />
            <Route path="/wishlist" element={<Wishlist />} />
            <Route path="/account" element={<Account />} />
            <Route path="/about" element={<About />} />
            <Route path="/page/:slug" element={<StaticPage />} />
            <Route path="*" element={<NotFound />} />
          </Routes>
        </Suspense>
      </main>
      <Footer />
      <CartDrawer />
      <a className="wa-float" href={waUrl(settings?.whatsapp || STORE.whatsapp)} target="_blank" rel="noopener noreferrer" aria-label={t('waChatAria')}>
        <IconWhatsapp width={26} height={26} />
      </a>
      {toast && <div className="toast" role="status">{toast}</div>}
    </>
  );
}
