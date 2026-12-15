import { useMemo, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import ProductCard from '../components/ProductCard';
import { IconFilter, IconClose } from '../components/Icons';
import { getProducts } from '../api';
import { useAsync } from '../api/useAsync';
import { useShop } from '../context/ShopContext';
import { STORE } from '../config';

const SORTS = [
  { v: 'featured', l: 'مميز' },
  { v: 'best', l: 'الأكثر مبيعاً' },
  { v: 'newest', l: 'الأحدث' },
  { v: 'price-asc', l: 'السعر من الأقل للأعلى' },
  { v: 'price-desc', l: 'السعر من الأعلى للأقل' },
  { v: 'name-asc', l: 'أبجدياً أ - ي' },
];

export default function Collection({ search = false }) {
  const { slug } = useParams();
  const [params, setParams] = useSearchParams();
  const [filtersOpen, setFiltersOpen] = useState(false);
  const [expanded, setExpanded] = useState(false);
  const { categories, colors: palette, sizes: sizeOptions, settings } = useShop();

  const category = categories.find((c) => c.slug === slug);
  const q = params.get('q') || '';
  const sort = params.get('sort') || 'featured';
  const page = Number(params.get('page') || 1);
  const colors = params.getAll('color');
  const sizes = params.getAll('size');
  const maxPrice = params.get('max') || '';
  const fabric = params.get('fabric') || '';

  const query = useMemo(
    () => ({ category: search ? undefined : slug, q, sort, page, colors, sizes, maxPrice, fabric, perPage: 12 }),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [slug, search, params.toString()]
  );
  const { data, loading } = useAsync(() => getProducts(query), [query]);

  const update = (mut) => {
    const next = new URLSearchParams(params);
    mut(next);
    if (!next.has('page-keep')) next.delete('page');
    next.delete('page-keep');
    setParams(next);
  };
  const toggleMulti = (key, value) =>
    update((n) => {
      const vals = n.getAll(key);
      n.delete(key);
      (vals.includes(value) ? vals.filter((x) => x !== value) : [...vals, value]).forEach((x) => n.append(key, x));
    });

  const title = search ? `نتائج البحث عن "${q}"` : category?.name || 'كل المنتجات';
  const heroImage = !search ? category?.heroImage : null;
  const activeCount = colors.length + sizes.length + (maxPrice ? 1 : 0) + (fabric ? 1 : 0);

  const filters = (
    <div className="filters">
      <div className="filters-head only-mobile">
        <h3>الفلاتر</h3>
        <button className="icon-btn" onClick={() => setFiltersOpen(false)} aria-label="إغلاق"><IconClose /></button>
      </div>
      <fieldset>
        <legend>المقاس</legend>
        <div className="chips">
          {sizeOptions.map((s) => (
            <button key={s} className={`chip ${sizes.includes(s) ? 'active' : ''}`} onClick={() => toggleMulti('size', s)}>{s}</button>
          ))}
        </div>
      </fieldset>
      <fieldset>
        <legend>اللون</legend>
        <div className="color-filter">
          {palette.map((c) => (
            <label key={c.key} className={colors.includes(c.key) ? 'active' : ''}>
              <input type="checkbox" checked={colors.includes(c.key)} onChange={() => toggleMulti('color', c.key)} />
              <span className="swatch" style={{ background: c.hex }} />
              {c.name}
            </label>
          ))}
        </div>
      </fieldset>
      <fieldset>
        <legend>السعر الأقصى: {maxPrice || 700} {settings?.currency || STORE.currency}</legend>
        <input
          type="range" min="50" max="700" step="10" value={maxPrice || 700}
          onChange={(e) => update((n) => (e.target.value === '700' ? n.delete('max') : n.set('max', e.target.value)))}
        />
      </fieldset>
      {activeCount > 0 && (
        <button className="link-btn" onClick={() => setParams(q ? { q } : {})}>مسح كل الفلاتر ({activeCount})</button>
      )}
      <button className="btn btn-block only-mobile" onClick={() => setFiltersOpen(false)}>عرض النتائج ({data?.total ?? 0})</button>
    </div>
  );

  return (
    <div className="page">
      <div
        className={`collection-hero ${heroImage ? 'has-bg' : ''}`}
        style={heroImage ? { backgroundImage: `url("${heroImage}")` } : undefined}
      >
        <div className="container">
          <nav className="breadcrumb"><Link to="/">الرئيسية</Link> / <span>{title}</span></nav>
          <h1>{title}</h1>
          {category?.desc && (
            <p className={`collection-desc ${expanded ? 'open' : ''}`}>
              {category.desc} نحرص في كوين سهيلة على اختيار أجود الأقمشة وتنفيذ كل قطعة بعناية لتمنحك إطلالة راقية تدوم.
              {' '}<button className="link-btn" onClick={() => setExpanded((x) => !x)}>{expanded ? 'إخفاء' : 'اقرئي المزيد'}</button>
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
              <IconFilter width={16} height={16} /> الفلاتر {activeCount > 0 && `(${activeCount})`}
            </button>
            <span className="muted">{data?.total ?? 0} منتج</span>
            <label className="sort">
              الترتيب حسب:
              <select value={sort} onChange={(e) => update((n) => n.set('sort', e.target.value))}>
                {SORTS.map((s) => <option key={s.v} value={s.v}>{s.l}</option>)}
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
              <p>لا توجد منتجات مطابقة.</p>
              <Link className="btn" to="/collections/abayas">تصفحي كل العباءات</Link>
            </div>
          )}

          {data && data.pages > 1 && (
            <div className="pagination">
              {Array.from({ length: data.pages }).map((_, i) => (
                <button
                  key={i}
                  className={page === i + 1 ? 'active' : ''}
                  onClick={() => update((n) => { n.set('page', i + 1); n.set('page-keep', '1'); })}
                >
                  {i + 1}
                </button>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
