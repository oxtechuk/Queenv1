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
import { CUSTOM_SIZE } from '../data/categories';

const VIEWS = ['front', 'detail', 'back'];

export default function Product() {
  const { slug } = useParams();
  const { data: product, loading } = useAsync(() => getProduct(slug), [slug]);
  const related = useAsync(() => (product ? getRelated(product) : Promise.resolve([])), [product]);
  const reviews = useAsync(async () => {
    const list = await getProductReviews(slug).catch(() => []);
    return list?.length ? list : getReviews();
  }, [slug]);
  const { addToCart, toggleWishlist, inWishlist, categories, settings, t, localize } = useShop();

  const [color, setColor] = useState(null);
  const [size, setSize] = useState(null);
  const [customDetails, setCustomDetails] = useState('');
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
      setCustomDetails('');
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
  const isCustomSize = size === CUSTOM_SIZE;
  const activeVariant = size && !isCustomSize ? product.variants?.find((v) => v.color === col?.key && v.size === size) : null;
  const activePrice = activeVariant?.price ?? product.price;
  // Made-to-measure pieces are sewn on order, so stock does not limit them.
  const activeStock = isCustomSize ? null : (activeVariant ? activeVariant.stock : product.stock);
  const letterSizes = product.sizes.filter((s) => !/^\d+$/.test(s));
  const lengthSizes = product.sizes.filter((s) => /^\d+$/.test(s));
  const offersCustomSize = product.kind !== 'hijab' && product.sizes.length > 1;
  const sizeName = isCustomSize ? t('customSize') : size;
  const off = discountPercent(activePrice, product.compareAt);
  const whatsapp = settings?.whatsapp || STORE.whatsapp;
  const freeOver = settings?.freeShippingOver ?? STORE.freeShippingOver;

  const isSizeAvailable = (s) => {
    if (!product.variants?.length) return true;
    const v = product.variants.find((x) => x.color === col?.key && x.size === s);
    return !v || v.stock > 0;
  };

  const add = () => {
    if (!size) return setError(t('selectSizeError'));
    if (isCustomSize && !customDetails.trim()) return setError(t('customDetailsError'));
    if (!isSizeAvailable(size)) return setError(t('sizeUnavailableError'));
    setError('');
    addToCart(product, { color: col, size, qty, customDetails });
    if (isCustomSize) setCustomDetails('');
  };

  const sizeChip = (s) => {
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
  };

  const productName = localize(product);
  const firstCat = categories.find((c) => c.slug === product.categories[0]);
  const colorName = localize(col);
  const fabricName = localize(product, 'fabric');

  return (
    <div className="page">
      <div className="container">
        <nav className="breadcrumb">
          <Link to="/">{t('home')}</Link> / <Link to={`/collections/${product.categories[0]}`}>{localize(firstCat)}</Link> / <span>{productName}</span>
        </nav>

        <div className="product">
          {colorImages.length > 0 && (
            <div className="gallery-swipe only-mobile-block" aria-label={productName}>
              <div className="gallery-swipe-track" onScroll={(e) => {
                const el = e.currentTarget;
                setImgIdx(Math.round(Math.abs(el.scrollLeft) / el.clientWidth));
              }}>
                {colorImages.map((img, idx) => (
                  <img key={img.url + idx} src={img.url} alt={img.alt || productName} loading={idx === 0 ? 'eager' : 'lazy'} />
                ))}
              </div>
              {off > 0 && <span className="badge badge-sale">{t('discountOff', { pct: off })}</span>}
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
                <img src={(colorImages[imgIdx] || colorImages[0]).url} alt={(colorImages[imgIdx] || colorImages[0]).alt || productName} />
              ) : (
                <AbayaArt color={col.hex} trim={product.trim} kind={product.kind} variant={view} label={productName} />
              )}
              {off > 0 && <span className="badge badge-sale">{t('discountOff', { pct: off })}</span>}
            </div>
            <div className="thumbs">
              {colorImages.length > 0 ? (
                colorImages.map((img, idx) => (
                  <button key={img.url + idx} className={imgIdx === idx ? 'active' : ''} onClick={() => setImgIdx(idx)} aria-label={img.alt || `Image ${idx + 1}`}>
                    <img src={img.url} alt="" />
                  </button>
                ))
              ) : (
                VIEWS.map((v) => (
                  <button key={v} className={view === v ? 'active' : ''} onClick={() => setView(v)} aria-label={v}>
                    <AbayaArt color={col.hex} trim={product.trim} kind={product.kind} variant={v} />
                  </button>
                ))
              )}
            </div>
          </div>

          <div className="pinfo">
            <h1>{productName}</h1>
            <div className="row gap">
              <span className="muted">{t('modelCode')} {product.code}</span>
              <a href="#reviews"><Stars value={product.rating} count={product.reviews} /></a>
            </div>
            <div className="price big">
              <span className="price-now">{formatPrice(activePrice)}</span>
              {off > 0 && <s className="price-old">{formatPrice(product.compareAt)}</s>}
              {off > 0 && <span className="badge badge-sale">{t('saveAmount', { amount: formatPrice(product.compareAt - activePrice) })}</span>}
            </div>
            <p className="muted small">{t('vatTabbyNote')}</p>

            <div className="option">
              <p>{t('colorLabel')}: <b>{colorName}</b></p>
              <div className="swatches lg">
                {product.colors.map((c) => {
                  const cn = localize(c);
                  return (
                    <button
                      key={c.key}
                      className={`swatch ${c.key === col.key ? 'active' : ''}`}
                      style={{ background: c.hex }}
                      title={cn}
                      aria-label={cn}
                      onClick={() => {
                        setColor(c);
                        setImgIdx(0);
                        setError('');
                      }}
                    />
                  );
                })}
              </div>
            </div>

            <div className="option">
              <div className="row-between">
                <p>{t('sizeLabel')}: <b>{sizeName || '—'}</b></p>
                <a className="link-btn" href={waUrl(whatsapp)} target="_blank" rel="noopener noreferrer">{t('notSureHeight')}</a>
              </div>
              {letterSizes.length > 0 && <div className="chips size-row">{letterSizes.map(sizeChip)}</div>}
              {lengthSizes.length > 0 && (
                <div className="size-group">
                  {letterSizes.length > 0 && <p className="muted small">{t('lengthSizesLabel')}</p>}
                  <div className="chips size-row">{lengthSizes.map(sizeChip)}</div>
                </div>
              )}
              {offersCustomSize && (
                <div className="size-group">
                  <button
                    type="button"
                    className={`chip chip-custom ${isCustomSize ? 'active' : ''}`}
                    onClick={() => { setSize(CUSTOM_SIZE); setError(''); }}
                  >
                    ✂ {t('customSize')}
                  </button>
                  {isCustomSize && (
                    <label className="custom-details">
                      <span>{t('customDetailsLabel')}</span>
                      <textarea
                        rows={4}
                        maxLength={1000}
                        value={customDetails}
                        onChange={(e) => { setCustomDetails(e.target.value); setError(''); }}
                        placeholder={t('customDetailsPlaceholder')}
                      />
                    </label>
                  )}
                </div>
              )}
              {error && <p className="error">{error}</p>}
            </div>

            {activeStock > 0 && activeStock <= 5 && <p className="low-stock"><IconBolt width={16} height={16} /> {t('lowStockLeft', { n: activeStock })}</p>}
            {activeStock === 0 && <p className="error">{t('outOfStockOpt')}</p>}

            <div className="buy-row" ref={buyRowRef}>
              <div className="qty lg">
                <button onClick={() => setQty((q) => q + 1)} aria-label={t('increaseQty')}><IconPlus width={16} height={16} /></button>
                <span>{qty}</span>
                <button onClick={() => setQty((q) => Math.max(1, q - 1))} aria-label={t('decreaseQty')}><IconMinus width={16} height={16} /></button>
              </div>
              <button className="btn btn-grow" onClick={add} disabled={activeStock === 0}>{t('addToCart')}</button>
              <button className={`icon-btn bordered ${inWishlist(product.id) ? 'active' : ''}`} onClick={() => toggleWishlist(product.id)} aria-label={t('wishlist')}>
                <IconHeart filled={inWishlist(product.id)} />
              </button>
            </div>
            <a className="btn btn-green btn-block" href={waUrl(whatsapp, t('waOrderText', { name: productName, code: product.code }))} target="_blank" rel="noopener noreferrer">
              <IconWhatsapp width={18} height={18} /> {t('orderViaWhatsapp')}
            </a>

            <ul className="perks">
              <li><IconTruck /> {t('perksShipping')}</li>
              <li><IconShield /> {t('perksQuality')}</li>
              <li><IconReturn /> {t('perksReturns')}</li>
            </ul>

            <div className="tabs">
              <div className="tab-btns">
                {[['desc', t('tabDesc')], ['details', t('tabDetails')], ['shipping', t('tabShipping')]].map(([k, l]) => (
                  <button key={k} className={tab === k ? 'active' : ''} onClick={() => setTab(k)}>{l}</button>
                ))}
              </div>
              <div className="tab-body">
                {tab === 'desc' && <p>{product.description}</p>}
                {tab === 'details' && (
                  <>
                    <p><b>{t('fabricLabel')}</b> {fabricName}</p>
                    <ul>{product.care.map((c) => <li key={c}>{c}</li>)}</ul>
                  </>
                )}
                {tab === 'shipping' && (
                  <ul>
                    <li><b>{t('shippingDetailsUae')}</b> {formatPrice(35)} {t('shippingDetailsUaeText', { remote: formatPrice(50) })}</li>
                    <li><b>{t('shippingDetailsGccLand')}</b> {formatPrice(75)} {t('shippingDetailsGccLandText', { extra: formatPrice(25) })}</li>
                    <li><b>{t('shippingDetailsGccAir')}</b> {formatPrice(90)} {t('shippingDetailsGccAirText', { extra: formatPrice(55) })}</li>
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
          <span>{colorName}{sizeName ? ` / ${sizeName}` : ''}</span>
        </div>
        <button className="btn" onClick={add} disabled={activeStock === 0}>{t('addToCart')}</button>
      </div>

      {related.data?.length > 0 && (
        <section className="section">
          <SectionTitle eyebrow={t('completeLook')} title={t('youMayAlsoLike')} />
          <div className="container grid-products">
            {related.data.map((p) => <ProductCard key={p.id} product={p} />)}
          </div>
        </section>
      )}

      <section className="section alt" id="reviews">
        <SectionTitle eyebrow={t('reviewsTabTitle')} title={t('customerReviewsCount', { n: product.reviews })} />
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
