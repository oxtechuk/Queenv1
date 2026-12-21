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

const SIZE_CHART = [
  { size: 'XS', length: 50, width: 22, sleeve: 25 },
  { size: 'S', length: 52, width: 23, sleeve: 26 },
  { size: 'M', length: 54, width: 24, sleeve: 27 },
  { size: 'L', length: 56, width: 25, sleeve: 28 },
  { size: 'XL', length: 58, width: 26, sleeve: 29 },
  { size: 'XXL', length: 60, width: 28, sleeve: 30 },
];

const inchRange = (min, max) => Array.from({ length: max - min + 1 }, (_, idx) => String(min + idx));
const CUSTOM_LENGTH_OPTIONS = inchRange(48, 64);
const CUSTOM_WIDTH_OPTIONS = inchRange(20, 32);
const CUSTOM_SLEEVE_OPTIONS = inchRange(25, 30);

export default function Product() {
  const { slug } = useParams();
  const { data: product, loading } = useAsync(() => getProduct(slug), [slug]);
  const related = useAsync(() => (product ? getRelated(product) : Promise.resolve([])), [product]);
  const reviews = useAsync(async () => {
    const list = await getProductReviews(slug).catch(() => []);
    return list?.length ? list : getReviews();
  }, [slug]);
  const { addToCart, toggleWishlist, inWishlist, categories, settings, lang, t, localize } = useShop();

  const [color, setColor] = useState(null);
  const [size, setSize] = useState(null);
  const [customBaseSize, setCustomBaseSize] = useState('');
  const [customLength, setCustomLength] = useState('');
  const [customWidth, setCustomWidth] = useState('');
  const [customSleeve, setCustomSleeve] = useState('');
  const [customNotes, setCustomNotes] = useState('');
  const [qty, setQty] = useState(1);
  const [view, setView] = useState('front');
  const [imgIdx, setImgIdx] = useState(0);
  const [tab, setTab] = useState('desc');
  const [error, setError] = useState('');
  const [showStickyBuy, setShowStickyBuy] = useState(false);
  const buyRowRef = useRef(null);
  const sizeBoxRef = useRef(null);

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
      setCustomBaseSize('');
      setCustomLength('');
      setCustomWidth('');
      setCustomSleeve('');
      setCustomNotes('');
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
  const offersCustomSize = product.kind !== 'hijab' && product.sizes.length > 0;
  const sizeName = isCustomSize ? t('customSize') : size;
  const off = discountPercent(activePrice, product.compareAt);
  const whatsapp = settings?.whatsapp || STORE.whatsapp;
  const freeOver = settings?.freeShippingOver ?? STORE.freeShippingOver;

  const isSizeAvailable = (s) => {
    if (!product.variants?.length) return true;
    const v = product.variants.find((x) => x.color === col?.key && x.size === s);
    return !v || v.stock > 0;
  };

  const chartTag = (field, val) => {
    const match = SIZE_CHART.find((row) => String(row[field]) === val);
    return match ? `${val} (${match.size})` : val;
  };

  const handleBaseSizeChange = (val) => {
    setCustomBaseSize(val);
    setError('');
    const preset = SIZE_CHART.find((row) => row.size === val);
    if (preset) {
      setCustomLength(String(preset.length));
      setCustomWidth(String(preset.width));
      setCustomSleeve(String(preset.sleeve));
    }
  };

  const buildCustomDetails = () => {
    const unit = t('customInchUnit');
    const parts = lang === 'en'
      ? [
          ...(customBaseSize ? [`Size: ${customBaseSize}`] : []),
          `Length: ${customLength} ${unit}`,
          `Width: ${customWidth} ${unit}`,
          `Sleeve: ${customSleeve} ${unit}`,
        ]
      : [
          ...(customBaseSize ? [`المقاس: ${customBaseSize}`] : []),
          `الطول: ${customLength} ${unit}`,
          `العرض: ${customWidth} ${unit}`,
          `طول الكم: ${customSleeve} ${unit}`,
        ];
    const note = customNotes.trim();
    if (note) {
      parts.push(lang === 'en' ? `Notes: ${note}` : `ملاحظات: ${note}`);
    }
    return parts.join(' · ');
  };

  const add = () => {
    if (!size) {
      setError(t('selectSizeError'));
      sizeBoxRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (isCustomSize && (!customLength || !customWidth || !customSleeve)) {
      setError(t('customDetailsError'));
      sizeBoxRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (!isSizeAvailable(size)) return setError(t('sizeUnavailableError'));
    setError('');
    const details = isCustomSize ? buildCustomDetails() : '';
    addToCart(product, { color: col, size, qty, customDetails: details });
    if (isCustomSize) {
      setCustomBaseSize('');
      setCustomLength('');
      setCustomWidth('');
      setCustomSleeve('');
      setCustomNotes('');
    }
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

            <div className="option" ref={sizeBoxRef}>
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
                    aria-expanded={isCustomSize}
                  >
                    ✂ {t('customSize')}
                  </button>
                  {isCustomSize && (
                    <div className="custom-details custom-measure-box">
                      <span className="custom-measure-title">{t('customDetailsLabel')}</span>
                      <div className="custom-selects">
                        <label className="custom-select-field">
                          <span>{t('customBaseSizeLabel')}</span>
                          <select
                            value={customBaseSize}
                            onChange={(e) => handleBaseSizeChange(e.target.value)}
                            aria-label={t('customBaseSizeLabel')}
                          >
                            <option value="">{t('customChoosePlaceholder')}</option>
                            {SIZE_CHART.map((row) => (
                              <option key={row.size} value={row.size}>{row.size}</option>
                            ))}
                          </select>
                        </label>

                        <label className="custom-select-field">
                          <span>{t('customLengthLabel')}</span>
                          <select
                            value={customLength}
                            onChange={(e) => { setCustomLength(e.target.value); setError(''); }}
                            aria-label={t('customLengthLabel')}
                          >
                            <option value="">{t('customChoosePlaceholder')}</option>
                            {CUSTOM_LENGTH_OPTIONS.map((v) => (
                              <option key={v} value={v}>{chartTag('length', v)}</option>
                            ))}
                          </select>
                        </label>

                        <label className="custom-select-field">
                          <span>{t('customWidthLabel')}</span>
                          <select
                            value={customWidth}
                            onChange={(e) => { setCustomWidth(e.target.value); setError(''); }}
                            aria-label={t('customWidthLabel')}
                          >
                            <option value="">{t('customChoosePlaceholder')}</option>
                            {CUSTOM_WIDTH_OPTIONS.map((v) => (
                              <option key={v} value={v}>{chartTag('width', v)}</option>
                            ))}
                          </select>
                        </label>

                        <label className="custom-select-field">
                          <span>{t('customSleeveLabel')}</span>
                          <select
                            value={customSleeve}
                            onChange={(e) => { setCustomSleeve(e.target.value); setError(''); }}
                            aria-label={t('customSleeveLabel')}
                          >
                            <option value="">{t('customChoosePlaceholder')}</option>
                            {CUSTOM_SLEEVE_OPTIONS.map((v) => (
                              <option key={v} value={v}>{chartTag('sleeve', v)}</option>
                            ))}
                          </select>
                        </label>
                      </div>

                      <label className="custom-select-field custom-notes-field">
                        <span>{t('customNotesLabel')}</span>
                        <input
                          type="text"
                          maxLength={400}
                          value={customNotes}
                          onChange={(e) => setCustomNotes(e.target.value)}
                          placeholder={t('customNotesPlaceholder')}
                        />
                      </label>

                      <details className="size-guide-details">
                        <summary>{t('customChartToggle')}</summary>
                        <div className="size-guide-body">
                          <table className="size-guide-table">
                            <thead>
                              <tr>
                                {t('customChartCols').map((colName) => (
                                  <th key={colName}>{colName}</th>
                                ))}
                              </tr>
                            </thead>
                            <tbody>
                              {SIZE_CHART.map((row) => (
                                <tr key={row.size}>
                                  <td><b>{row.size}</b></td>
                                  <td>{row.length}</td>
                                  <td>{row.width}</td>
                                  <td>{row.sleeve}</td>
                                </tr>
                              ))}
                            </tbody>
                          </table>
                          <ul className="size-guide-notes">
                            {t('customChartNotes').map((note) => (
                              <li key={note}>{note}</li>
                            ))}
                          </ul>
                        </div>
                      </details>
                    </div>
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
