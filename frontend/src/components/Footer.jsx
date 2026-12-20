import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Monogram } from './Logo';
import { IconInstagram, IconTiktok, IconSnap, IconWhatsapp, IconChevron } from './Icons';
import { PaymentBadge } from './PaymentIcons';
import { STORE, waUrl } from '../config';
import { subscribe } from '../api';
import { useShop } from '../context/ShopContext';

export function Newsletter() {
  const { t } = useShop();
  const [email, setEmail] = useState('');
  const [done, setDone] = useState(false);
  const submit = async (e) => {
    e.preventDefault();
    if (!email) return;
    await subscribe(email);
    setDone(true);
  };
  return (
    <section className="newsletter">
      <div className="container newsletter-inner">
        <div>
          <h2>{t('newsletterTitle')}</h2>
          <p>{t('newsletterDesc')}</p>
        </div>
        {done ? (
          <p className="newsletter-done">{t('newsletterDone')}</p>
        ) : (
          <form onSubmit={submit}>
            <input type="email" required placeholder={t('newsletterPlaceholder')} value={email} onChange={(e) => setEmail(e.target.value)} />
            <button className="btn btn-gold" type="submit">{t('subscribeBtn')}</button>
          </form>
        )}
      </div>
    </section>
  );
}

export default function Footer() {
  const { settings, t } = useShop();
  const [openCol, setOpenCol] = useState(null);
  const whatsapp = settings?.whatsapp || STORE.whatsapp;
  const email = settings?.email || STORE.email;
  const phone = settings?.phone || STORE.phone;
  const social = settings?.social || {};

  const whatsappHref = waUrl(whatsapp);
  const instagramHref = social.instagram || STORE.instagram;
  const footerLogo = settings?.logoFooter || settings?.logo;

  const toggle = (key) => setOpenCol((cur) => (cur === key ? null : key));

  return (
    <footer className="footer">
      <div className="container footer-grid">
        <div className="footer-brand">
          {footerLogo ? (
            <img src={footerLogo} alt={settings?.name || STORE.name} className="footer-logo-img" width={130} height={94} loading="lazy" />
          ) : (
            <Monogram size={46} color="var(--gold)" />
          )}
          <p className="footer-name">QUEEN SOUHAILA</p>
          <p className="footer-tagline">{t('footerTagline')}</p>
          <div className="socials">
            <a href={instagramHref} target="_blank" rel="noopener noreferrer" aria-label="انستقرام"><IconInstagram /></a>
            {social.tiktok ? <a href={social.tiktok} target="_blank" rel="noopener noreferrer" aria-label="تيك توك"><IconTiktok /></a> : <a href="#top" aria-label="تيك توك"><IconTiktok /></a>}
            {social.snapchat ? <a href={social.snapchat} target="_blank" rel="noopener noreferrer" aria-label="سناب شات"><IconSnap /></a> : <a href="#top" aria-label="سناب شات"><IconSnap /></a>}
            <a href={whatsappHref} target="_blank" rel="noopener noreferrer" aria-label="واتساب"><IconWhatsapp /></a>
          </div>
        </div>

        <div className="footer-col footer-shop">
          <h4>{t('footerShop')}</h4>
          <div className="footer-col-body">
            <Link to="/collections/new">{t('newArrivals')}</Link>
            <Link to="/collections/abayas">{t('shopAbayas') === 'Shop Abayas' ? 'Abayas' : 'العباءات'}</Link>
            <Link to="/collections/hijab">{t('hijabSectionTitle')}</Link>
            <Link to="/collections/sets">{t('cart') === 'Bag' ? 'Sets' : 'الأطقم'}</Link>
            <Link to="/collections/sale">{t('footerSale')}</Link>
          </div>
        </div>

        <div className={`footer-col ${openCol === 'help' ? 'open' : ''}`}>
          <button
            type="button"
            className="footer-col-toggle"
            onClick={() => toggle('help')}
            aria-expanded={openCol === 'help'}
          >
            <span>{t('footerHelp')}</span>
            <IconChevron dir="down" width={16} height={16} />
          </button>
          <div className="footer-col-body">
            <Link to="/page/shipping">{t('footerShipping')}</Link>
            <Link to="/page/returns">{t('footerReturns')}</Link>
            <Link to="/page/sizes">{t('footerSizes')}</Link>
            <Link to="/page/faq">{t('footerFaq')}</Link>
          </div>
        </div>

        <div className={`footer-col ${openCol === 'contact' ? 'open' : ''}`}>
          <button
            type="button"
            className="footer-col-toggle"
            onClick={() => toggle('contact')}
            aria-expanded={openCol === 'contact'}
          >
            <span>{t('footerContact')}</span>
            <IconChevron dir="down" width={16} height={16} />
          </button>
          <div className="footer-col-body">
            <a href={whatsappHref} target="_blank" rel="noopener noreferrer">{t('cart') === 'Bag' ? 'WhatsApp' : 'واتساب'}: {phone}</a>
            <a href={`mailto:${email}`}>{email}</a>
            <span>{t('footerUae')}</span>
            <span>{t('footerHours')}</span>
          </div>
        </div>
      </div>
      <div className="footer-bottom">
        <div className="container footer-bottom-inner">
          <div className="footer-copy">
            <span>© {new Date().getFullYear()} Queen Souhaila Abaya. {t('footerRights')}</span>
            <span className="footer-credit">
              {t('footerDevBy')}{' '}
              <a href="https://launchlabstudio.ae/" target="_blank" rel="noopener noreferrer">
                Launch Lab Studio
              </a>
              <a href="https://oxtech.uk/" className="sr-only" target="_blank" rel="noopener noreferrer">
                OxTech
              </a>
            </span>
          </div>
          <div className="payments" role="group" aria-label={t('footerPaymentsAria')}>
            {['visa', 'mastercard', 'apple', 'google', 'tabby', 'tamara'].map((p) => (
              <PaymentBadge key={p} method={p} />
            ))}
          </div>
          <div className="legal">
            <Link to="/page/privacy">{t('footerPrivacy')}</Link>
            <Link to="/page/terms">{t('footerTerms')}</Link>
          </div>
        </div>
      </div>
    </footer>
  );
}
