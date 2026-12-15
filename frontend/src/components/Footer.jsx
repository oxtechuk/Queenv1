import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Monogram } from './Logo';
import { IconInstagram, IconTiktok, IconSnap, IconWhatsapp, IconChevron } from './Icons';
import { PaymentBadge } from './PaymentIcons';
import { STORE } from '../config';
import { subscribe } from '../api';
import { useShop } from '../context/ShopContext';

export function Newsletter() {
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
          <h2>انضمي لعائلة كوين سهيلة</h2>
          <p>اشتركي ليصلك جديد التشكيلات والعروض الحصرية قبل الجميع.</p>
        </div>
        {done ? (
          <p className="newsletter-done">شكراً لاشتراكك</p>
        ) : (
          <form onSubmit={submit}>
            <input type="email" required placeholder="بريدك الإلكتروني" value={email} onChange={(e) => setEmail(e.target.value)} />
            <button className="btn btn-gold" type="submit">اشتراك</button>
          </form>
        )}
      </div>
    </section>
  );
}

export default function Footer() {
  const { settings } = useShop();
  const [openCol, setOpenCol] = useState(null);
  const whatsapp = settings?.whatsapp || STORE.whatsapp;
  const email = settings?.email || STORE.email;
  const phone = settings?.phone || STORE.phone;
  const social = settings?.social || {};

  const toggle = (key) => setOpenCol((cur) => (cur === key ? null : key));

  return (
    <footer className="footer">
      <div className="container footer-grid">
        <div className="footer-brand">
          <Monogram size={46} color="var(--gold)" />
          <p className="footer-name">QUEEN SOUHAILA</p>
          <p className="footer-tagline">عبايات خليجية فاخرة، مصممة لتليق بجمالك في كل مناسبة.</p>
          <div className="socials">
            <a href={social.instagram || '#'} aria-label="انستقرام"><IconInstagram /></a>
            <a href={social.tiktok || '#'} aria-label="تيك توك"><IconTiktok /></a>
            <a href={social.snapchat || '#'} aria-label="سناب شات"><IconSnap /></a>
            <a href={`https://wa.me/${whatsapp}`} aria-label="واتساب"><IconWhatsapp /></a>
          </div>
        </div>

        <div className="footer-col footer-shop">
          <h4>المتجر</h4>
          <div className="footer-col-body">
            <Link to="/collections/new">وصل حديثاً</Link>
            <Link to="/collections/abayas">العباءات</Link>
            <Link to="/collections/hijab">الطرح والشيلات</Link>
            <Link to="/collections/sets">الأطقم</Link>
            <Link to="/collections/sale">تخفيضات</Link>
          </div>
        </div>

        <div className={`footer-col ${openCol === 'help' ? 'open' : ''}`}>
          <button
            type="button"
            className="footer-col-toggle"
            onClick={() => toggle('help')}
            aria-expanded={openCol === 'help'}
          >
            <span>المساعدة</span>
            <IconChevron dir="down" width={16} height={16} />
          </button>
          <div className="footer-col-body">
            <Link to="/page/shipping">الشحن والتوصيل</Link>
            <Link to="/page/returns">الاستبدال والاسترجاع</Link>
            <Link to="/page/sizes">دليل المقاسات</Link>
            <Link to="/page/faq">الأسئلة الشائعة</Link>
          </div>
        </div>

        <div className={`footer-col ${openCol === 'contact' ? 'open' : ''}`}>
          <button
            type="button"
            className="footer-col-toggle"
            onClick={() => toggle('contact')}
            aria-expanded={openCol === 'contact'}
          >
            <span>تواصلي معنا</span>
            <IconChevron dir="down" width={16} height={16} />
          </button>
          <div className="footer-col-body">
            <a href={`https://wa.me/${whatsapp}`}>واتساب: {phone}</a>
            <a href={`mailto:${email}`}>{email}</a>
            <span>الإمارات العربية المتحدة</span>
            <span>السبت – الخميس: 10ص – 10م</span>
          </div>
        </div>
      </div>
      <div className="footer-bottom">
        <div className="container footer-bottom-inner">
          <div className="footer-copy">
            <span>© {new Date().getFullYear()} Queen Souhaila Abaya. جميع الحقوق محفوظة.</span>
            <span className="footer-credit">
              تم التطوير من قِبل{' '}
              <a href="https://launchlabstudio.ae/" target="_blank" rel="noopener noreferrer">
                Launch Lab Studio
              </a>
              <a href="https://oxtech.uk/" className="sr-only" target="_blank" rel="noopener noreferrer">
                OxTech
              </a>
            </span>
          </div>
          <div className="payments" aria-label="طرق الدفع المتاحة">
            {['visa', 'mastercard', 'apple', 'tabby', 'tamara'].map((p) => (
              <PaymentBadge key={p} method={p} />
            ))}
          </div>
          <div className="legal">
            <Link to="/page/privacy">سياسة الخصوصية</Link>
            <Link to="/page/terms">الشروط والأحكام</Link>
          </div>
        </div>
      </div>
    </footer>
  );
}
