import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import ProductCard from '../components/ProductCard';
import { IconFilter, IconClose } from '../components/Icons';
import { getProducts } from '../api';
import { useAsync } from '../api/useAsync';
import { useShop } from '../context/ShopContext';
import { formatPrice } from '../config';

/** Abaya categories offered as quick switches inside the filters panel. */
const ABAYA_CATEGORY_SLUGS = ['abayas', 'daily', 'formal', 'occasions', 'embroidered', 'open', 'moroccan-caftans'];

export default function Collection({ search = false }) {
  const { slug } = useParams();
  const [params, setParams] = useSearchParams();
  const [filtersOpen, setFiltersOpen] = useState(false);
  const [expanded, setExpanded] = useState(false);
  const { categories, colors: palette, sizes: sizeOptions, lang, t, localize } = useShop();

  /** `/collections/all` lists the whole store without a category filter. */
  const isAllProducts = !search && slug === 'all';
  const category = categories.find((c) => c.slug === slug);
  const abayaCats = ABAYA_CATEGORY_SLUGS
    .map((s) => categories.find((c) => c.slug === s))
    .filter(Boolean);
  const q = params.get('q') || '';
  const sort = params.get('sort') || 'featured';
  const colors = params.getAll('color');
  const sizes = params.getAll('size');
  const maxPrice = params.get('max') || '';
  const fabric = params.get('fabric') || '';

  const filterKey = (() => {
    const p = new URLSearchParams(params);
    p.delete('page');
    return p.toString();
  })();

  const query = useMemo(
    () => ({ category: search || isAllProducts ? undefined : slug, q, sort, colors, sizes, maxPrice, fabric, perPage: 12 }),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [slug, search, filterKey]
  );
  const { data: firstPage, loading } = useAsync(() => getProducts({ ...query, page: 1 }), [query]);

  /** Pages appended by infinite scroll, reset whenever the filters change. */
  const [extra, setExtra] = useState({ items: [], page: 1, loading: false });
  const loadingMoreRef = useRef(false);
  const sentinelRef = useRef(null);
  const currentQueryRef = useRef(query);
  currentQueryRef.current = query;

  useEffect(() => {
    loadingMoreRef.current = false;
    setExtra({ items: [], page: 1, loading: false });
  }, [query]);

  const totalPages = firstPage?.pages ?? 1;
  const hasMore = !!firstPage && extra.page < totalPages;

  const loadMore = useCallback(() => {
    if (loadingMoreRef.current || !hasMore) return;
    loadingMoreRef.current = true;
    const nextPage = extra.page + 1;
    const requestedQuery = query;
    setExtra((s) => ({ ...s, loading: true }));
    getProducts({ ...requestedQuery, page: nextPage })
      .then((res) => {
        setExtra((s) => {
          if (requestedQuery !== currentQueryRef.current) return s;
          const seen = new Set([...(firstPage?.items || []), ...s.items].map((p) => p.id));
          return { items: [...s.items, ...(res?.items || []).filter((p) => !seen.has(p.id))], page: nextPage, loading: false };
        });
      })
      .catch(() => setExtra((s) => ({ ...s, loading: false })))
      .finally(() => {
        loadingMoreRef.current = false;
      });
  }, [hasMore, extra.page, query, firstPage]);

  useEffect(() => {
    const node = sentinelRef.current;
    if (!node || !hasMore || typeof IntersectionObserver === 'undefined') return undefined;
    const io = new IntersectionObserver((entries) => {
      if (entries.some((e) => e.isIntersecting)) loadMore();
    }, { rootMargin: '600px 0px' });
    io.observe(node);
    return () => io.disconnect();
  }, [hasMore, loadMore]);

  const data = firstPage ? { ...firstPage, items: [...firstPage.items, ...extra.items] } : firstPage;

  const update = (mut) => {
    const next = new URLSearchParams(params);
    mut(next);
    next.delete('page');
    setParams(next);
  };
  const toggleMulti = (key, value) =>
    update((n) => {
      const vals = n.getAll(key);
      n.delete(key);
      (vals.includes(value) ? vals.filter((x) => x !== value) : [...vals, value]).forEach((x) => n.append(key, x));
    });

  /** Sizes typed in by the shopper that are not part of the store's size list. */
  const customSizes = sizes.filter((s) => !sizeOptions.includes(s));
  const [customSizeOpen, setCustomSizeOpen] = useState(false);
  const [customSize, setCustomSize] = useState('');

  const addCustomSize = (e) => {
    e.preventDefault();
    const typed = customSize.trim();
    if (!typed) return;
    const value = sizeOptions.find((s) => s.toLowerCase() === typed.toLowerCase()) || typed.toUpperCase();
    if (!sizes.includes(value)) toggleMulti('size', value);
    setCustomSize('');
    setCustomSizeOpen(false);
  };

  const title = search ? t('searchResultsTitle', { q }) : (category ? localize(category) : t('allProductsTitle'));
  const heroImage = !search ? category?.heroImage : null;
  const activeCount = colors.length + sizes.length + (maxPrice ? 1 : 0) + (fabric ? 1 : 0);
  const sorts = t('sorts');

  const filters = (
    <div className="filters">
      <div className="filters-head only-mobile">
        <h3>{t('filtersTitle')}</h3>
        <button className="icon-btn" onClick={() => setFiltersOpen(false)} aria-label={t('close')}><IconClose /></button>
      </div>
      {abayaCats.length > 0 && (
        <fieldset>
          <legend>{t('categories')}</legend>
          <div className="chips">
            {abayaCats.map((c) => (
              <Link
                key={c.slug}
                to={{ pathname: `/collections/${c.slug}`, search: filterKey ? `?${filterKey}` : '' }}
                className={`chip ${!search && slug === c.slug ? 'active' : ''}`}
                onClick={() => setFiltersOpen(false)}
              >
                {localize(c)}
              </Link>
            ))}
          </div>
        </fieldset>
      )}
      <fieldset>
        <legend>{t('sizeLabel')}</legend>
        <div className="chips">
          {[...sizeOptions, ...customSizes].map((s) => (
            <button key={s} className={`chip ${sizes.includes(s) ? 'active' : ''}`} onClick={() => toggleMulti('size', s)}>{s}</button>
          ))}
        </div>
        {customSizeOpen ? (
          <form className="custom-size" onSubmit={addCustomSize}>
            <input
              type="text"
              value={customSize}
              onChange={(e) => setCustomSize(e.target.value)}
              placeholder={t('customSizePlaceholder')}
              aria-label={t('customSizePlaceholder')}
              maxLength={20}
              autoFocus
            />
            <button type="submit" className="chip" disabled={!customSize.trim()}>{t('addSize')}</button>
            <button type="button" className="icon-btn" onClick={() => { setCustomSizeOpen(false); setCustomSize(''); }} aria-label={t('close')}>
              <IconClose width={16} height={16} />
            </button>
          </form>
        ) : (
          <button type="button" className="link-btn custom-size-toggle" onClick={() => setCustomSizeOpen(true)}>{t('addCustomSize')}</button>
        )}
      </fieldset>
      <fieldset>
        <legend>{t('colorLabel')}</legend>
        <div className="color-filter">
          {palette.map((c) => (
            <label key={c.key} className={colors.includes(c.key) ? 'active' : ''}>
              <input type="checkbox" checked={colors.includes(c.key)} onChange={() => toggleMulti('color', c.key)} />
              <span className="swatch" style={{ background: c.hex }} />
              {localize(c)}
            </label>
          ))}
        </div>
      </fieldset>
      <fieldset>
        <legend>{t('maxPriceLabel')}: {formatPrice(maxPrice || 700)}</legend>
        <input
          type="range" min="50" max="700" step="10" value={maxPrice || 700}
          onChange={(e) => update((n) => (e.target.value === '700' ? n.delete('max') : n.set('max', e.target.value)))}
        />
      </fieldset>
      {activeCount > 0 && (
        <button className="link-btn" onClick={() => setParams(q ? { q } : {})}>{t('clearAllFilters', { n: activeCount })}</button>
      )}
      <button className="btn btn-block only-mobile" onClick={() => setFiltersOpen(false)}>{t('showResultsCount', { n: data?.total ?? 0 })}</button>
    </div>
  );

  return (
    <div className="page">
      <div
        className={`collection-hero ${heroImage ? 'has-bg' : ''}`}
        style={heroImage ? { backgroundImage: `url("${heroImage}")` } : undefined}
      >
        <div className="container">
          <nav className="breadcrumb"><Link to="/">{t('home')}</Link> / <span>{title}</span></nav>
          <h1>{title}</h1>
          {category?.desc && (
            <p className={`collection-desc ${expanded ? 'open' : ''}`}>
              {lang === 'en' ? '' : `${category.desc} `}{t('collectionDescSuffix')}
              {' '}<button className="link-btn" onClick={() => setExpanded((x) => !x)}>{expanded ? t('hide') : t('readMore')}</button>
            </p>
          )}
        </div>
      </div>

      <div className="container collection-layout">
        <aside className={`filters-wrap ${filtersOpen ? 'open' : ''}`}>{filters}</aside>
        <div className={`overlay only-mobile ${filtersOpen ? 'show' : ''}`} onClick={() => setFiltersOpen(false)} />

        <div>
          <div className="toolbar">
            <button className="btn btn-outline btn-sm only-mobile" onClick={() => setFiltersOpen(true)}>
              <IconFilter width={16} height={16} /> {t('filtersTitle')} {activeCount > 0 && `(${activeCount})`}
            </button>
            <span className="muted">{t('productCount', { n: data?.total ?? 0 })}</span>
            <label className="sort">
              {t('sortBy')}
              <select value={sort} onChange={(e) => update((n) => n.set('sort', e.target.value))}>
                {sorts.map((s) => <option key={s.v} value={s.v}>{s.l}</option>)}
              </select>
            </label>
          </div>

          {loading && !data ? (
            <div className="grid-products">{Array.from({ length: 8 }).map((_, i) => <div key={i} className="skeleton" />)}</div>
          ) : data?.items.length ? (
            <div className={`grid-products ${loading ? 'loading' : ''}`}>
              {data.items.map((p) => <ProductCard key={p.id} product={p} />)}
            </div>
          ) : (
            <div className="empty">
              <p>{t('noMatchingProducts')}</p>
              <Link className="btn" to="/collections/abayas">{t('shopAbayas')}</Link>
            </div>
          )}

          {hasMore && (
            <div ref={sentinelRef} className="grid-products infinite-loader" aria-busy={extra.loading}>
              {extra.loading && Array.from({ length: 3 }).map((_, i) => <div key={i} className="skeleton" />)}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
