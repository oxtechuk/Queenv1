import { useEffect, useRef, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import AbayaArt from '../components/AbayaArt';
import Stars from '../components/Stars';
import ProductCard from '../components/ProductCard';
import { SectionTitle } from '../components/HomeSections';
import { IconHeart, IconMinus, IconPlus, IconTruck, IconShield, IconReturn, IconWhatsapp, IconBolt } from '../components/Icons';
import { getProduct, getProductReviews, getRelated, getReviews } from '../api';
import { useAsync } from '../api/useAsync';
import { useShop } from '../context/ShopContext';
import { STORE, formatPrice, discountPercent, waUrl } from '../config';
import NotFound from './NotFound';

const VIEWS = ['front', 'detail', 'back'];

export default function Product() {
  const { slug } = useParams();
  const { data: product, loading } = useAsync(() => getProduct(slug), [slug]);
  const related = useAsync(() => (product ? getRelated(product) : Promise.resolve([])), [product]);
  const reviews = useAsync(async () => {
    const list = await getProductReviews(slug).catch(() => []);
    return list?.length ? list : getReviews();
  }, [slug]);
  const { addToCart, toggleWishlist, inWishlist, categories, settings } = useShop();

  const [color, setColor] = useState(null);
  const [size, setSize] = useState(null);
  const [qty, setQty] = useState(1);
  const [view, setView] = useState('front');
  const [imgIdx, setImgIdx] = useState(0);
  const [tab, setTab] = useState('desc');
  const [error, setError] = useState('');
  const [showStickyBuy, setShowStickyBuy] = useState(false);
  const buyRowRef = useRef(null);

  useEffect(() => {
    if (!product) return undefined;
    let el = document.getElementById('product-schema');
    if (!el) {
      el = document.createElement('script');
      el.id = 'product-schema';
      el.type = 'application/ld+json';
      document.head.appendChild(el);
    }
    const schema = {
      '@context': 'https://schema.org',
      '@type': 'Product',
      name: product.name,
      sku: product.code,
      description: product.desc,
      image: (product.images || []).map((img) => img.url).filter(Boolean),
      brand: { '@type': 'Brand', name: STORE.nameEn },
      offers: {
        '@type': 'Offer',
        url: window.location.href,
        priceCurrency: STORE.currencyCode,
        price: Number(product.price || 0),
        availability: (product.stock ?? 1) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        seller: { '@type': 'Organization', name: STORE.nameEn },
      },
    };
    if ((product.reviews ?? 0) > 0 && (product.rating ?? 0) > 0) {
      schema.aggregateRating = {
        '@type': 'AggregateRating',
        ratingValue: Number(product.rating),
        reviewCount: Number(product.reviews),
      };
    }
    el.textContent = JSON.stringify(schema);
    return () => {
      document.getElementById('product-schema')?.remove();
    };
  }, [product]);

  useEffect(() => {
    const row = buyRowRef.current;
    if (!row || !('IntersectionObserver' in window)) return undefined;
    const observer = new IntersectionObserver(([entry]) => {
      setShowStickyBuy(!entry.isIntersecting && entry.boundingClientRect.top < 0);
    });
    observer.observe(row);
    return () => observer.disconnect();
  }, [product]);

  useEffect(() => {
    if (product) {
      const firstColor = product.colors[0];
      setColor(firstColor);
      const inStockSize = product.sizes.find((s) => {
        const v = product.variants?.find((x) => x.color === firstColor?.key && x.size === s);
        return !v || v.stock > 0;
      });
      setSize(product.sizes.length === 1 ? product.sizes[0] : (inStockSize || null));
      setQty(1);
      setView('front');
      setImgIdx(0);
      setError('');
      window.scrollTo(0, 0);
    }
  }, [product]);

  if (loading && !product) return <div className="container page"><div className="skeleton tall" /></div>;
  if (!product) return <NotFound />;

  const col = color || product.colors[0];
  const colorImages = (product.images || []).filter((img) => !img.color || img.color === col?.key);
  const activeVariant = size ? product.variants?.find((v) => v.color === col?.key && v.size === size) : null;
  const activePrice = activeVariant?.price ?? product.price;
  const activeStock = activeVariant ? activeVariant.stock : product.stock;
  const off = discountPercent(activePrice, product.compareAt);
  const whatsapp = settings?.whatsapp || STORE.whatsapp;
  const freeOver = settings?.freeShippingOver ?? STORE.freeShippingOver;

  const isSizeAvailable = (s) => {
    if (!product.variants?.length) return true;
    const v = product.variants.find((x) => x.color === col?.key && x.size === s);
    return !v || v.stock > 0;
  };

  const add = () => {
    if (!size) return setError('من فضلك اختاري المقاس');
    if (!isSizeAvailable(size)) return setError('هذا المقاس غير متوفر حالياً');
    setError('');
    addToCart(product, { color: col, size, qty });
  };

  return (
    <div className="page">
      <div className="container">
        <nav className="breadcrumb">
          <Link to="/">الرئيسية</Link> / <Link to={`/collections/${product.categories[0]}`}>{categories.find((c) => c.slug === product.categories[0])?.name}</Link> / <span>{product.name}</span>
        </nav>

        <div className="product">
          {colorImages.length > 0 && (
            <div className="gallery-swipe only-mobile-block" aria-label="صور المنتج">
              <div className="gallery-swipe-track" onScroll={(e) => {
                const el = e.currentTarget;
                setImgIdx(Math.round(Math.abs(el.scrollLeft) / el.clientWidth));
              }}>
                {colorImages.map((img, idx) => (
                  <img key={img.url + idx} src={img.url} alt={img.alt || product.name} loading={idx === 0 ? 'eager' : 'lazy'} />
                ))}
              </div>
              {off > 0 && <span className="badge badge-sale">خصم {off}%</span>}
              {colorImages.length > 1 && (
                <div className="gallery-dots">
                  {colorImages.map((img, idx) => <span key={img.url + idx} className={idx === imgIdx ? 'active' : ''} />)}
                </div>
              )}
            </div>
          )}
          <div className={`gallery ${colorImages.length > 0 ? 'has-swipe' : ''}`}>
            <div className="gallery-main">
              {colorImages.length > 0 ? (
                <img src={(colorImages[imgIdx] || colorImages[0]).url} alt={(colorImages[imgIdx] || colorImages[0]).alt || product.name} />
              ) : (
                <AbayaArt color={col.hex} trim={product.trim} kind={product.kind} variant={view} label={product.name} />
              )}
              {off > 0 && <span className="badge badge-sale">خصم {off}%</span>}
            </div>
            <div className="thumbs">
              {colorImages.length > 0 ? (
                colorImages.map((img, idx) => (
                  <button key={img.url + idx} className={imgIdx === idx ? 'active' : ''} onClick={() => setImgIdx(idx)} aria-label={img.alt || `صورة ${idx + 1}`}>
                    <img src={img.url} alt="" />
                  </button>
                ))
              ) : (
                VIEWS.map((v) => (
                  <button key={v} className={view === v ? 'active' : ''} onClick={() => setView(v)} aria-label={`صورة ${v}`}>
                    <AbayaArt color={col.hex} trim={product.trim} kind={product.kind} variant={v} />
                  </button>
                ))
              )}
            </div>
          </div>

          <div className="pinfo">
            <h1>{product.name}</h1>
            <div className="row gap">
              <span className="muted">رقم الموديل: {product.code}</span>
              <a href="#reviews"><Stars value={product.rating} count={product.reviews} /></a>
            </div>
            <div className="price big">
              <span className="price-now">{formatPrice(activePrice)}</span>
              {off > 0 && <s className="price-old">{formatPrice(product.compareAt)}</s>}
              {off > 0 && <span className="badge badge-sale">وفّري {formatPrice(product.compareAt - activePrice)}</span>}
            </div>
            <p className="muted small">شامل ضريبة القيمة المضافة · أو قسّميها على 4 دفعات مع تابي وتمارا</p>

            <div className="option">
              <p>اللون: <b>{col.name}</b></p>
              <div className="swatches lg">
                {product.colors.map((c) => (
                  <button
                    key={c.key}
                    className={`swatch ${c.key === col.key ? 'active' : ''}`}
                    style={{ background: c.hex }}
                    title={c.name}
                    aria-label={c.name}
                    onClick={() => {
                      setColor(c);
                      setImgIdx(0);
                      setError('');
                    }}
                  />
                ))}
              </div>
            </div>

            <div className="option">
              <div className="row-between">
                <p>المقاس: <b>{size || '—'}</b></p>
                <a className="link-btn" href={waUrl(whatsapp)} target="_blank" rel="noopener noreferrer">لستِ متأكدة؟ أرسلي لنا طولك</a>
              </div>
              <div className="chips">
                {product.sizes.map((s) => {
                  const available = isSizeAvailable(s);
                  return (
                    <button
                      key={s}
                      disabled={!available}
                      className={`chip ${size === s ? 'active' : ''}`}
                      style={!available ? { opacity: 0.4, textDecoration: 'line-through', cursor: 'not-allowed' } : undefined}
                      onClick={() => { setSize(s); setError(''); }}
                    >
                      {s}
                    </button>
                  );
                })}
              </div>
              {error && <p className="error">{error}</p>}
            </div>

            {activeStock > 0 && activeStock <= 5 && <p className="low-stock"><IconBolt width={16} height={16} /> متبقي {activeStock} قطع فقط</p>}
            {activeStock === 0 && <p className="error">هذا الخيار غير متوفر حالياً</p>}

            <div className="buy-row" ref={buyRowRef}>
              <div className="qty lg">
                <button onClick={() => setQty((q) => q + 1)} aria-label="زيادة الكمية"><IconPlus width={16} height={16} /></button>
                <span>{qty}</span>
                <button onClick={() => setQty((q) => Math.max(1, q - 1))} aria-label="تقليل الكمية"><IconMinus width={16} height={16} /></button>
              </div>
              <button className="btn btn-grow" onClick={add} disabled={activeStock === 0}>أضيفي إلى السلة</button>
              <button className={`icon-btn bordered ${inWishlist(product.id) ? 'active' : ''}`} onClick={() => toggleWishlist(product.id)} aria-label="المفضلة">
                <IconHeart filled={inWishlist(product.id)} />
              </button>
            </div>
            <a className="btn btn-green btn-block" href={waUrl(whatsapp, `أرغب بطلب ${product.name} (${product.code})`)} target="_blank" rel="noopener noreferrer">
              <IconWhatsapp width={18} height={18} /> اطلبي عبر الواتساب
            </a>

            <ul className="perks">
              <li><IconTruck /> يتم الشحن والتوصيل خلال أسبوع عمل</li>
              <li><IconShield /> ضمان الجودة: استبدال مجاني للقطع التالفة</li>
              <li><IconReturn /> استرجاع واستبدال خلال 14 يوم</li>
            </ul>

            <div className="tabs">
              <div className="tab-btns">
                {[['desc', 'الوصف'], ['details', 'طرق الغسيل والعناية'], ['shipping', 'الشحن']].map(([k, l]) => (
                  <button key={k} className={tab === k ? 'active' : ''} onClick={() => setTab(k)}>{l}</button>
                ))}
              </div>
              <div className="tab-body">
                {tab === 'desc' && <p>{product.description}</p>}
                {tab === 'details' && (
                  <>
                    <p><b>الخامة:</b> {product.fabric}</p>
                    <ul>{product.care.map((c) => <li key={c}>{c}</li>)}</ul>
                  </>
                )}
                {tab === 'shipping' && (
                  <ul>
                    <li><b>داخل الإمارات (توصيل يومي · 7 أيام بدون عطلات):</b> 35 د.إ لجميع الإمارات، و50 د.إ للمنطقة الغربية والمناطق البعيدة من العين.</li>
                    <li><b>دول الخليج — شحن بري (5-7 أيام):</b> 75 د.إ لأول كيلو (+25 د.إ لكل كيلو إضافي) · رابط تتبع وتغليف مجاني.</li>
                    <li><b>دول الخليج — شحن جوي (3-5 أيام):</b> 90 د.إ لأول كيلو (+55 د.إ لكل كيلو إضافي) · رابط تتبع وتغليف مجاني.</li>
                  </ul>
                )}
              </div>
            </div>
          </div>
        </div>
      </div>

      <div className={`sticky-buy only-mobile-block ${showStickyBuy ? 'show' : ''}`} aria-hidden={!showStickyBuy}>
        <div className="sticky-buy-info">
          <b>{formatPrice(activePrice)}</b>
          <span>{col.name}{size ? ` / ${size}` : ''}</span>
        </div>
        <button className="btn" onClick={add} disabled={activeStock === 0}>أضيفي إلى السلة</button>
      </div>

      {related.data?.length > 0 && (
        <section className="section">
          <SectionTitle eyebrow="أكملي إطلالتك" title="قد يعجبك أيضاً" />
          <div className="container grid-products">
            {related.data.map((p) => <ProductCard key={p.id} product={p} />)}
          </div>
        </section>
      )}

      <section className="section alt" id="reviews">
        <SectionTitle eyebrow="التقييمات" title={`آراء العميلات (${product.reviews})`} />
        <div className="container reviews-grid">
          {(reviews.data || []).slice(0, 3).map((r) => (
            <figure key={r.id || r.name} className="review">
              <Stars value={r.rating} />
              <blockquote>"{r.text}"</blockquote>
              <figcaption><b>{r.name}</b> <span className="muted">— {r.city}</span></figcaption>
            </figure>
          ))}
        </div>
      </section>
    </div>
  );
}
