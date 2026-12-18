import { useEffect, useMemo, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { getProducts } from '../api';
import { formatPrice } from '../config';
import { useShop } from '../context/ShopContext';
import AbayaArt from './AbayaArt';
import { IconClose, IconSearch } from './Icons';

export default function SearchBar({ onClose }) {
  const { categories, t, localize } = useShop();
  const navigate = useNavigate();
  const wrapRef = useRef(null);
  const reqIdRef = useRef(0);

  const [q, setQ] = useState('');
  const [results, setResults] = useState([]);
  const [total, setTotal] = useState(0);
  const [suggestions, setSuggestions] = useState([]);
  const [loading, setLoading] = useState(false);
  const [activeIdx, setActiveIdx] = useState(-1);

  const trimmed = q.trim();

  // Load popular items once so the autocomplete dropdown always has helpful suggestions.
  useEffect(() => {
    let active = true;
    getProducts({ sort: 'best', perPage: 6 })
      .then((res) => {
        if (active) setSuggestions(res?.items || []);
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, []);

  // Debounced live autocomplete search.
  useEffect(() => {
    setActiveIdx(-1);
    if (!trimmed) {
      setResults([]);
      setTotal(0);
      setLoading(false);
      return undefined;
    }

    const reqId = ++reqIdRef.current;
    setLoading(true);
    const timer = setTimeout(() => {
      getProducts({ q: trimmed, perPage: 6 })
        .then((res) => {
          if (reqId !== reqIdRef.current) return;
          setResults(res?.items || []);
          setTotal(res?.total ?? 0);
        })
        .catch(() => {
          if (reqId !== reqIdRef.current) return;
          setResults([]);
          setTotal(0);
        })
        .finally(() => {
          if (reqId === reqIdRef.current) setLoading(false);
        });
    }, 200);

    return () => clearTimeout(timer);
  }, [trimmed]);

  // Close when clicking outside the search panel.
  useEffect(() => {
    const onDocDown = (e) => {
      if (wrapRef.current && !wrapRef.current.contains(e.target)) {
        onClose();
      }
    };
    document.addEventListener('mousedown', onDocDown);
    return () => document.removeEventListener('mousedown', onDocDown);
  }, [onClose]);

  const matchedCats = useMemo(() => {
    if (!trimmed) return categories.slice(0, 5);
    const s = trimmed.toLowerCase();
    return categories
      .filter((c) => c.name?.toLowerCase().includes(s) || c.nameEn?.toLowerCase().includes(s) || c.slug?.toLowerCase().includes(s))
      .slice(0, 5);
  }, [categories, trimmed]);

  const displayProducts = trimmed ? (results.length ? results : (!loading ? suggestions : [])) : suggestions;
  const showingFallback = Boolean(trimmed && !loading && !results.length && suggestions.length);

  const submitSearch = (e) => {
    e.preventDefault();
    if (activeIdx >= 0 && displayProducts[activeIdx]) {
      navigate(`/products/${displayProducts[activeIdx].slug}`);
      onClose();
      return;
    }
    if (trimmed) {
      navigate(`/search?q=${encodeURIComponent(trimmed)}`);
      onClose();
    }
  };

  const onKeyDown = (e) => {
    if (e.key === 'Escape') {
      onClose();
    } else if (e.key === 'ArrowDown' && displayProducts.length) {
      e.preventDefault();
      setActiveIdx((i) => (i + 1) % displayProducts.length);
    } else if (e.key === 'ArrowUp' && displayProducts.length) {
      e.preventDefault();
      setActiveIdx((i) => (i <= 0 ? displayProducts.length - 1 : i - 1));
    }
  };

  return (
    <div ref={wrapRef} className="search-wrap">
      <form className="search-bar container" onSubmit={submitSearch} role="search">
        <IconSearch />
        <input
          autoFocus
          type="search"
          value={q}
          onChange={(e) => setQ(e.target.value)}
          onKeyDown={onKeyDown}
          placeholder={t('searchPlaceholder')}
          aria-autocomplete="list"
          aria-expanded="true"
        />
        {q && (
          <button type="button" className="icon-btn" onClick={() => setQ('')} aria-label={t('clearSearch')}>
            <IconClose width={18} height={18} />
          </button>
        )}
        <button type="submit" className="btn btn-sm">{t('searchBtn')}</button>
      </form>

      <div className="search-dropdown">
        <div className="container search-dropdown-inner">
          {matchedCats.length > 0 && (
            <div className="search-section">
              <span className="search-label">{trimmed ? t('matchingCategories') : t('categories')}</span>
              <div className="search-cats">
                {matchedCats.map((c) => (
                  <Link key={c.slug} to={`/collections/${c.slug}`} className="chip" onClick={onClose}>
                    {localize(c)}
                  </Link>
                ))}
              </div>
            </div>
          )}

          <div className="search-section">
            <div className="row-between">
              <span className="search-label">
                {loading
                  ? t('searching')
                  : trimmed
                    ? (results.length ? t('searchResultsCount', { count: total }) : t('noMatchSuggestions', { q: trimmed }))
                    : t('mostRequested')}
              </span>
              {trimmed && total > results.length && (
                <Link to={`/search?q=${encodeURIComponent(trimmed)}`} className="link-btn" onClick={onClose}>
                  {t('viewAllResults', { count: total })}
                </Link>
              )}
            </div>

            {displayProducts.length > 0 ? (
              <div className="search-results" role="listbox">
                {displayProducts.map((p, idx) => {
                  const thumb = p.images?.[0]?.url;
                  const colorHex = p.colors?.[0]?.hex || '#141414';
                  const pName = localize(p);
                  const pFabric = localize(p, 'fabric');
                  return (
                    <Link
                      key={p.id}
                      to={`/products/${p.slug}`}
                      className={`search-item ${idx === activeIdx ? 'active' : ''}`}
                      role="option"
                      aria-selected={idx === activeIdx}
                      onClick={onClose}
                    >
                      <span className="search-thumb">
                        {thumb ? (
                          <img src={thumb} alt={pName} loading="lazy" />
                        ) : (
                          <AbayaArt color={colorHex} trim={p.trim} kind={p.kind} />
                        )}
                      </span>
                      <span className="search-meta">
                        <b>{pName}</b>
                        <small className="muted">
                          {[p.code, pFabric].filter(Boolean).join(' · ')}
                        </small>
                      </span>
                      <span className="search-price">
                        <b>{formatPrice(p.price)}</b>
                        {p.compareAt > p.price && <s>{formatPrice(p.compareAt)}</s>}
                      </span>
                    </Link>
                  );
                })}
              </div>
            ) : !loading && !showingFallback ? (
              <p className="muted small">{t('trySearchHint')}</p>
            ) : null}
          </div>
        </div>
      </div>
    </div>
  );
}
