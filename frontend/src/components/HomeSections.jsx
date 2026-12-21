import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import AbayaArt from './AbayaArt';
import LazyImage from './LazyImage';
import ProductCard from './ProductCard';
import Stars from './Stars';
import { IconChevron, IconTruck, IconShield, IconReturn, IconStar } from './Icons';
import { getBanners, getReels } from '../api';
import { discountPercent, formatPrice } from '../config';
import { useShop } from '../context/ShopContext';

const DEFAULT_SLIDES = [
  { img: '/images/hero-1.jpg', alt: 'يا زين هالطلّة — تصفحي تشكيلتنا من العبايات', to: '/collections/abayas' },
  { img: '/images/hero-2.jpg', alt: 'عبايات تليق بجمالك — تسوقي الآن', to: '/collections/new' },
];

function mapBannerSlides(list) {
  if (Array.isArray(list) && list.length) {
    return list.map((b) => ({
      img: b.image || null,
      imgMobile: b.imageMobile && b.imageMobile !== b.image ? b.imageMobile : null,
      video: b.video || null,
      alt: b.alt || '',
      to: b.link || '/collections/abayas',
    }));
  }
  return DEFAULT_SLIDES;
}

export function HeroSlider() {
  const { isRtl, t } = useShop();
  const initialBanners = typeof window !== 'undefined' ? window.__BOOTSTRAP__?.banners : undefined;
  const [slides, setSlides] = useState(() => (initialBanners !== undefined ? mapBannerSlides(initialBanners) : []));
  const [loading, setLoading] = useState(() => initialBanners === undefined);
  const [i, setI] = useState(0);
  const timer = useRef();
  const activeIndex = slides.length ? i % slides.length : 0;
  const go = (n) => setI((n + slides.length) % slides.length);

  useEffect(() => {
    if (initialBanners !== undefined) return undefined;
    let active = true;
    getBanners()
      .then((list) => {
        if (!active) return;
        setSlides(mapBannerSlides(list));
      })
      .catch(() => {
        if (active) setSlides(DEFAULT_SLIDES);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [initialBanners]);

  useEffect(() => {
    if (slides.length <= 1) return undefined;
    timer.current = setInterval(() => setI((x) => (x + 1) % slides.length), 6000);
    return () => clearInterval(timer.current);
  }, [slides.length]);

  if (loading) {
    return (
      <section className="hero" aria-busy="true" aria-label={t('heroLoading')}>
        <div className="hero-skeleton skeleton" />
      </section>
    );
  }

  return (
    <section className="hero" aria-roledescription="carousel">
      <div className="hero-track" style={{ transform: `translateX(${(isRtl ? 1 : -1) * activeIndex * 100}%)` }}>
        {slides.map((s, idx) => (
          <Link
            key={idx}
            to={s.to}
            className={`hero-slide ${s.imgMobile ? 'has-mobile' : ''}`}
            aria-label={s.alt || t('shopNow')}
            aria-hidden={idx !== activeIndex}
            tabIndex={idx === activeIndex ? 0 : -1}
          >
            {s.video ? (
              <video
                ref={(el) => {
                  if (el && idx === activeIndex) {
                    el.muted = true;
                    el.play().catch(() => {});
                  }
                }}
                className="hero-media"
                src={s.video}
                poster={s.img || undefined}
                autoPlay
                muted
                loop
                playsInline
                preload="metadata"
              />
            ) : (
              <picture>
                {s.imgMobile && <source media="(max-width: 860px)" srcSet={s.imgMobile} />}
                <LazyImage src={s.img} alt={s.alt} loading={idx === 0 ? 'eager' : 'lazy'} eager={idx === 0} fetchpriority={idx === 0 ? 'high' : 'auto'} />
              </picture>
            )}
          </Link>
        ))}
      </div>
      {slides.length > 1 && (
        <>
          <button className="hero-arrow prev" onClick={() => go(activeIndex - 1)} aria-label={t('prevSlide')}><IconChevron dir={isRtl ? 'right' : 'left'} /></button>
          <button className="hero-arrow next" onClick={() => go(activeIndex + 1)} aria-label={t('nextSlide')}><IconChevron dir={isRtl ? 'left' : 'right'} /></button>
          <div className="hero-dots">
            {slides.map((_, idx) => (
              <button key={idx} className={idx === activeIndex ? 'active' : ''} onClick={() => go(idx)} aria-label={t('goToSlide', { n: idx + 1 })} />
            ))}
          </div>
        </>
      )}
    </section>
  );
}

function pickCategoryProductImage(slug, idx, fallbackProducts = []) {
  if (!fallbackProducts.length) return null;
  const matching = fallbackProducts.find((p) => Array.isArray(p.categories) && p.categories.includes(slug));
  const candidate = matching || fallbackProducts[idx % fallbackProducts.length];
  return candidate?.images?.[0]?.url || null;
}

export function CategoryCircles({ fallbackProducts = [] }) {
  const { categories, colors, catalogLoading, isRtl, t, localize } = useShop();
  const preferredOrder = [
    'sets', 'best-sellers', 'abayas', 'daily', 'formal', 'occasions', 'moroccan-caftans',
    'new', 'embroidered', 'hijab', 'sale',
  ];
  const colorMap = Object.fromEntries(colors.map((c) => [c.key, c]));
  const visibleCats = [
    ...preferredOrder.map((slug) => categories.find((c) => c.slug === slug)).filter(Boolean),
    ...categories.filter((c) => !preferredOrder.includes(c.slug)),
  ];
  /** Auto-scroll is turned off: the row stays still and can be swiped natively when it overflows. */
  const isAnimated = false;

  const viewportRef = useRef(null);
  const trackRef = useRef(null);
  const groupRef = useRef(null);
  const offsetRef = useRef(0);
  const groupWidthRef = useRef(0);
  const pausedRef = useRef(false);
  const pauseUntilRef = useRef(0);
  const pendingStepRef = useRef(0);
  const dragRef = useRef({ active: false, startX: 0, startY: 0, lastX: 0, moved: false, velocity: 0, lastTime: 0 });
  const didDragRef = useRef(false);
  const [repeatCount, setRepeatCount] = useState(4);

  useEffect(() => {
    if (catalogLoading || !isAnimated) return undefined;
    const updateMetrics = () => {
      const vp = viewportRef.current;
      const grp = groupRef.current;
      if (!vp || !grp) return;
      const gw = grp.scrollWidth || grp.getBoundingClientRect().width;
      const vw = vp.getBoundingClientRect().width;
      if (gw > 0) {
        groupWidthRef.current = gw;
        const needed = Math.max(3, Math.ceil(vw / gw) + 2);
        setRepeatCount((prev) => (prev === needed ? prev : needed));
      }
    };

    updateMetrics();
    if (typeof ResizeObserver === 'undefined') return undefined;
    const ro = new ResizeObserver(updateMetrics);
    if (viewportRef.current) ro.observe(viewportRef.current);
    if (groupRef.current) ro.observe(groupRef.current);
    return () => ro.disconnect();
  }, [visibleCats.length, catalogLoading, isAnimated]);

  useEffect(() => {
    if (catalogLoading || !isAnimated) return undefined;
    const reducedMotion = typeof window !== 'undefined'
      && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    let rafId = 0;
    let lastTs = performance.now();

    const tick = (now) => {
      const dt = Math.min(0.05, (now - lastTs) / 1000);
      lastTs = now;
      const gw = groupWidthRef.current;
      const isNarrow = typeof window !== 'undefined' && window.innerWidth <= 680;
      const speedPxPerSec = isNarrow ? 7 : 9;

      if (gw > 0 && trackRef.current) {
        if (!dragRef.current.active) {
          if (!pausedRef.current && !reducedMotion && Date.now() >= pauseUntilRef.current) {
            offsetRef.current += speedPxPerSec * dt;
          }
          if (Math.abs(pendingStepRef.current) > 0.2) {
            const delta = pendingStepRef.current * Math.min(1, dt * 7);
            offsetRef.current += delta;
            pendingStepRef.current -= delta;
          } else {
            pendingStepRef.current = 0;
          }
        }
        const wrapped = ((offsetRef.current % gw) + gw) % gw;
        offsetRef.current = wrapped;
        trackRef.current.style.transform = `translate3d(${isRtl ? wrapped : -wrapped}px, 0, 0)`;
      }

      rafId = requestAnimationFrame(tick);
    };

    rafId = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(rafId);
  }, [visibleCats.length, catalogLoading, isAnimated, isRtl]);

  const finishDrag = () => {
    const d = dragRef.current;
    if (!d.active) return;
    if (d.moved && Math.abs(d.velocity) > 0.08) {
      pendingStepRef.current += Math.max(-200, Math.min(200, d.velocity * 90));
    }
    d.active = false;
    pauseUntilRef.current = Date.now() + 4500;
    setTimeout(() => {
      didDragRef.current = false;
    }, 0);
  };

  useEffect(() => {
    window.addEventListener('pointerup', finishDrag);
    window.addEventListener('pointercancel', finishDrag);
    return () => {
      window.removeEventListener('pointerup', finishDrag);
      window.removeEventListener('pointercancel', finishDrag);
    };
  }, []);

  if (catalogLoading) {
    return (
      <section className="section circles-section" aria-busy="true" aria-label={t('catsLoading')}>
        <div className="container circles circles-loading">
          {Array.from({ length: 8 }).map((_, idx) => (
            <div key={idx} className="circle">
              <span className="circle-img circle-skeleton skeleton" />
              <span className="circle-skeleton-line skeleton" />
            </div>
          ))}
        </div>
      </section>
    );
  }

  if (!visibleCats.length) return null;

  const stepBy = (dir) => {
    const firstCircle = groupRef.current?.querySelector('.circle');
    const gap = groupRef.current ? parseFloat(getComputedStyle(groupRef.current).columnGap || '22') : 22;
    const step = firstCircle ? firstCircle.getBoundingClientRect().width + gap : 134;
    pauseUntilRef.current = Date.now() + 4500;
    pendingStepRef.current += dir * step;
  };

  const onPointerDown = (e) => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    dragRef.current = {
      active: true,
      startX: e.clientX,
      startY: e.clientY,
      lastX: e.clientX,
      moved: false,
      velocity: 0,
      lastTime: performance.now(),
    };
    didDragRef.current = false;
    pendingStepRef.current = 0;
    pauseUntilRef.current = Date.now() + 4500;
  };

  const onPointerMove = (e) => {
    const d = dragRef.current;
    if (!d.active) return;
    const dx = e.clientX - d.lastX;
    if (!d.moved) {
      const totalDx = Math.abs(e.clientX - d.startX);
      const totalDy = Math.abs(e.clientY - d.startY);
      if (totalDy > 6 && totalDy > totalDx) {
        d.active = false;
        return;
      }
      if (totalDx > 6) {
        d.moved = true;
        didDragRef.current = true;
      }
    }
    if (d.moved) {
      const now = performance.now();
      const dt = Math.max(8, now - d.lastTime);
      const rawVel = Math.max(-0.45, Math.min(0.45, dx / dt));
      d.velocity = d.velocity * 0.55 + rawVel * 0.45;
      d.lastTime = now;
      offsetRef.current += dx;
    }
    d.lastX = e.clientX;
  };

  return (
    <section className="section circles-section" aria-roledescription="carousel" aria-label={t('categories')}>
      <div
        className={`container circles-slider${isAnimated ? '' : ' is-static'}`}
        onPointerEnter={(e) => {
          if (e.pointerType === 'mouse') pausedRef.current = true;
        }}
        onPointerLeave={(e) => {
          if (e.pointerType === 'mouse') pausedRef.current = false;
        }}
        onFocus={(e) => {
          if (e.target.matches?.(':focus-visible')) pausedRef.current = true;
        }}
        onBlur={(e) => {
          if (!e.currentTarget.contains(e.relatedTarget)) pausedRef.current = false;
        }}
      >
        {isAnimated && (
          <button
            type="button"
            className="circles-arrow prev"
            onClick={() => stepBy(-1)}
            aria-label={t('prevCat')}
          >
            <IconChevron dir={isRtl ? 'right' : 'left'} width={18} height={18} />
          </button>
        )}

        <div
          ref={viewportRef}
          className="circles-viewport"
          onPointerDown={isAnimated ? onPointerDown : undefined}
          onPointerMove={isAnimated ? onPointerMove : undefined}
          onPointerUp={isAnimated ? finishDrag : undefined}
          onPointerCancel={isAnimated ? finishDrag : undefined}
        >
          <div ref={trackRef} className="circles-track">
            {Array.from({ length: isAnimated ? repeatCount : 1 }).map((_, copyIdx) => (
              <div
                key={copyIdx}
                ref={copyIdx === 0 ? groupRef : undefined}
                className="circles-group"
                aria-hidden={copyIdx > 0}
                inert={copyIdx > 0 ? '' : undefined}
              >
                {visibleCats.map((cat, idx) => {
                  const fallbackImg = pickCategoryProductImage(cat.slug, idx, fallbackProducts);
                  const imgSrc = cat.image || fallbackImg;
                  const catName = localize(cat);
                  const isEagerCircle = copyIdx === 0 && idx < 4;
                  return (
                    <Link
                      key={`${copyIdx}-${cat.slug}`}
                      to={`/collections/${cat.slug}`}
                      className="circle"
                      tabIndex={copyIdx === 0 ? 0 : -1}
                      draggable={false}
                      onClick={(e) => {
                        if (didDragRef.current) e.preventDefault();
                      }}
                    >
                      <span className="circle-img">
                        {imgSrc ? (
                          <LazyImage
                            src={imgSrc}
                            alt=""
                            loading={isEagerCircle ? 'eager' : 'lazy'}
                            eager={isEagerCircle}
                            fetchpriority={copyIdx === 0 && idx === 0 ? 'high' : 'auto'}
                            draggable={false}
                            onError={(e) => {
                              if (fallbackImg && e.currentTarget.src !== fallbackImg) {
                                e.currentTarget.src = fallbackImg;
                              }
                            }}
                          />
                        ) : (
                          <AbayaArt
                            color={colorMap[cat.color]?.hex || '#141414'}
                            trim={cat.slug === 'embroidered' || cat.slug === 'occasions'}
                            kind={cat.slug === 'hijab' ? 'hijab' : undefined}
                            variant="detail"
                          />
                        )}
                      </span>
                      <span>{catName}</span>
                    </Link>
                  );
                })}
              </div>
            ))}
          </div>
        </div>

        {isAnimated && (
          <button
            type="button"
            className="circles-arrow next"
            onClick={() => stepBy(1)}
            aria-label={t('nextCat')}
          >
            <IconChevron dir={isRtl ? 'left' : 'right'} width={18} height={18} />
          </button>
        )}
      </div>
    </section>
  );
}

export function SectionTitle({ eyebrow, title, link, linkText }) {
  const { isRtl } = useShop();
  return (
    <div className="section-title">
      {eyebrow && <span className="eyebrow">{eyebrow}</span>}
      <h2>{title}</h2>
      <span className="ornament" aria-hidden="true"><i /></span>
      {link && <Link to={link} className="section-link">{linkText} {isRtl ? '←' : '→'}</Link>}
    </div>
  );
}

/**
 * `products` is undefined while loading (placeholders) and an array once loaded.
 */
function InfiniteCardSlider({ slides, prevLabel, nextLabel, extraClass = '' }) {
  const { isRtl } = useShop();
  const viewportRef = useRef(null);
  const trackRef = useRef(null);
  const groupRef = useRef(null);
  const offsetRef = useRef(0);
  const targetOffsetRef = useRef(0);
  const groupWidthRef = useRef(0);
  const pausedRef = useRef(false);
  const pauseUntilRef = useRef(0);
  const dragRef = useRef({ active: false, startX: 0, startY: 0, lastX: 0, moved: false, velocity: 0, lastTime: 0 });
  const didDragRef = useRef(false);
  const [repeatCount, setRepeatCount] = useState(2);

  useEffect(() => {
    if (!slides.length) return undefined;
    const updateMetrics = () => {
      const vp = viewportRef.current;
      const grp = groupRef.current;
      if (!vp) return;
      const vw = vp.getBoundingClientRect().width;
      if (vw > 0) {
        const w = typeof window !== 'undefined' ? window.innerWidth : 1280;
        const isNarrow = w <= 520;
        const isMobile = w <= 680;
        const isTablet = w <= 960;
        const gap = isMobile ? 12 : (isTablet ? 16 : 20);
        const slidePx = isNarrow
          ? Math.round(vw * 0.62)
          : isMobile
            ? Math.round((vw - gap) * 0.46)
            : isTablet
              ? Math.round((vw - gap * 2) / 3)
              : Math.round((vw - gap * 3) / 4);
        const promoPx = isNarrow ? Math.round(vw * 0.78) : isMobile ? Math.round(vw * 0.7) : slidePx;
        const reviewPx = isNarrow ? Math.round(vw * 0.84) : isMobile ? Math.round(vw * 0.78) : slidePx;

        vp.style.setProperty('--slider-vp', `${vw}px`);
        vp.style.setProperty('--slide-px', `${slidePx}px`);
        vp.style.setProperty('--promo-px', `${promoPx}px`);
        vp.style.setProperty('--review-px', `${reviewPx}px`);
      }
      if (grp) {
        const gw = grp.scrollWidth || grp.getBoundingClientRect().width;
        if (gw > 0) {
          groupWidthRef.current = gw;
          const needed = Math.max(2, Math.ceil(vw / gw) + 1);
          setRepeatCount((prev) => (prev === needed ? prev : needed));
        }
      }
    };

    updateMetrics();
    if (typeof ResizeObserver === 'undefined') return undefined;
    const ro = new ResizeObserver(updateMetrics);
    if (viewportRef.current) ro.observe(viewportRef.current);
    if (groupRef.current) ro.observe(groupRef.current);
    return () => ro.disconnect();
  }, [slides.length]);

  const stepBy = (dir) => {
    const firstCard = groupRef.current?.children?.[0];
    const gap = groupRef.current ? parseFloat(getComputedStyle(groupRef.current).columnGap || '20') : 20;
    const step = firstCard ? firstCard.getBoundingClientRect().width + gap : 320;
    pauseUntilRef.current = Date.now() + 7000;
    targetOffsetRef.current += dir * step;
  };

  useEffect(() => {
    if (slides.length <= 1) return undefined;
    const reducedMotion = typeof window !== 'undefined'
      && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    let rafId = 0;
    let lastTs = performance.now();

    const tick = (now) => {
      const dt = Math.min(0.05, (now - lastTs) / 1000);
      lastTs = now;
      const gw = groupWidthRef.current;

      if (gw > 0 && trackRef.current) {
        if (!dragRef.current.active) {
          const diff = targetOffsetRef.current - offsetRef.current;
          if (Math.abs(diff) > 0.25) {
            offsetRef.current += diff * Math.min(1, dt * 5.5);
          } else {
            offsetRef.current = targetOffsetRef.current;
          }
        }
        const wrapped = ((offsetRef.current % gw) + gw) % gw;
        trackRef.current.style.transform = `translate3d(${isRtl ? wrapped : -wrapped}px, 0, 0)`;
      }

      rafId = requestAnimationFrame(tick);
    };

    rafId = requestAnimationFrame(tick);

    const autoTimer = reducedMotion
      ? null
      : setInterval(() => {
          if (!pausedRef.current && !dragRef.current.active && Date.now() >= pauseUntilRef.current && groupWidthRef.current > 0) {
            const firstCard = groupRef.current?.children?.[0];
            const gap = groupRef.current ? parseFloat(getComputedStyle(groupRef.current).columnGap || '20') : 20;
            const step = firstCard ? firstCard.getBoundingClientRect().width + gap : 320;
            targetOffsetRef.current += step;
          }
        }, 5500);

    return () => {
      cancelAnimationFrame(rafId);
      if (autoTimer) clearInterval(autoTimer);
    };
  }, [slides.length, isRtl]);

  useEffect(() => {
    const onPointerUp = () => {
      const d = dragRef.current;
      if (!d.active) return;
      if (d.moved && Math.abs(d.velocity) > 0.08) {
        const impulse = Math.max(-220, Math.min(220, d.velocity * 90));
        targetOffsetRef.current = offsetRef.current + impulse;
      } else {
        targetOffsetRef.current = offsetRef.current;
      }
      d.active = false;
      pauseUntilRef.current = Date.now() + 7000;
      setTimeout(() => {
        didDragRef.current = false;
      }, 0);
    };
    window.addEventListener('pointerup', onPointerUp);
    window.addEventListener('pointercancel', onPointerUp);
    return () => {
      window.removeEventListener('pointerup', onPointerUp);
      window.removeEventListener('pointercancel', onPointerUp);
    };
  }, []);

  if (!slides.length) return null;

  const onPointerDown = (e) => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    if (e.target.closest('button')) return;
    dragRef.current = {
      active: true,
      startX: e.clientX,
      startY: e.clientY,
      lastX: e.clientX,
      moved: false,
      velocity: 0,
      lastTime: performance.now(),
    };
    didDragRef.current = false;
    pauseUntilRef.current = Date.now() + 7000;
    targetOffsetRef.current = offsetRef.current;
  };

  const onPointerMove = (e) => {
    const d = dragRef.current;
    if (!d.active) return;
    const dx = e.clientX - d.lastX;
    if (!d.moved) {
      const totalDx = Math.abs(e.clientX - d.startX);
      const totalDy = Math.abs(e.clientY - d.startY);
      if (totalDy > 6 && totalDy > totalDx) {
        d.active = false;
        return;
      }
      if (totalDx > 6) {
        d.moved = true;
        didDragRef.current = true;
      }
    }
    if (d.moved) {
      const now = performance.now();
      const dt = Math.max(8, now - d.lastTime);
      const rawVel = Math.max(-0.4, Math.min(0.4, dx / dt));
      d.velocity = d.velocity * 0.6 + rawVel * 0.4;
      d.lastTime = now;
      offsetRef.current += dx;
      targetOffsetRef.current = offsetRef.current;
    }
    d.lastX = e.clientX;
  };

  return (
    <div
      className={`container products-slider ${extraClass}`.trim()}
      aria-roledescription="carousel"
      onPointerEnter={(e) => {
        if (e.pointerType === 'mouse') pausedRef.current = true;
      }}
      onPointerLeave={(e) => {
        if (e.pointerType === 'mouse') pausedRef.current = false;
      }}
      onFocus={(e) => {
        if (e.target.matches?.(':focus-visible')) pausedRef.current = true;
      }}
      onBlur={(e) => {
        if (!e.currentTarget.contains(e.relatedTarget)) pausedRef.current = false;
      }}
    >
      {slides.length > 1 && (
        <button type="button" className="products-arrow prev" onClick={() => stepBy(-1)} aria-label={prevLabel}>
          <IconChevron dir={isRtl ? 'right' : 'left'} width={18} height={18} />
        </button>
      )}

      <div
        ref={viewportRef}
        className="products-viewport"
        onPointerDown={onPointerDown}
        onPointerMove={onPointerMove}
        onClickCapture={(e) => {
          if (didDragRef.current) {
            e.preventDefault();
            e.stopPropagation();
          }
        }}
      >
        <div ref={trackRef} className="products-track">
          {Array.from({ length: slides.length > 1 ? repeatCount : 1 }).map((_, copyIdx) => (
            <div
              key={copyIdx}
              ref={copyIdx === 0 ? groupRef : undefined}
              className="products-group"
              aria-hidden={copyIdx > 0}
              inert={copyIdx > 0 ? '' : undefined}
            >
              {slides.map((s) => (
                <div key={`${copyIdx}-${s.key}`} className={`products-slide ${s.slideClass || ''}`.trim()}>
                  {s.node}
                </div>
              ))}
            </div>
          ))}
        </div>
      </div>

      {slides.length > 1 && (
        <button type="button" className="products-arrow next" onClick={() => stepBy(1)} aria-label={nextLabel}>
          <IconChevron dir={isRtl ? 'left' : 'right'} width={18} height={18} />
        </button>
      )}
    </div>
  );
}

export function ProductRow({ products, promo }) {
  const { t } = useShop();
  if (products === undefined) {
    return (
      <div className="container grid-products" aria-busy="true">
        {[0, 1, 2, 3].map((n) => <div key={n} className="skeleton" />)}
      </div>
    );
  }
  if (!products.length) return null;

  const slides = [
    ...(promo ? [{ key: 'promo', slideClass: 'is-promo', node: promo }] : []),
    ...products.map((p, idx) => ({ key: p.id, node: <ProductCard product={p} eager={idx < 2} /> })),
  ];

  return <InfiniteCardSlider slides={slides} prevLabel={t('prevProduct')} nextLabel={t('nextProduct')} />;
}

/** Static (non-moving) product grid: 4 columns on desktop, 3 on tablet, 2 on mobile. */
export function ProductGrid({ products, limit = 12 }) {
  if (products === undefined) {
    return (
      <div className="container home-product-grid" aria-busy="true">
        {Array.from({ length: limit }).map((_, n) => <div key={n} className="skeleton" />)}
      </div>
    );
  }
  if (!products.length) return null;

  return (
    <div className="container home-product-grid">
      {products.slice(0, limit).map((p, idx) => <ProductCard key={p.id} product={p} eager={idx < 2} />)}
    </div>
  );
}

export function PromoCard() {
  const { t } = useShop();
  return (
    <Link to="/collections/sets" className="promo-card">
      <span className="eyebrow light">{t('specialOffer')}</span>
      <h3>{t('promoTitle1')}<br />{t('promoTitle2')}</h3>
      <p>{t('promoDesc')}</p>
      <span className="btn btn-gold btn-sm">{t('shopOffer')}</span>
    </Link>
  );
}

export function TrustStrip() {
  const { t } = useShop();
  const trustText = t('trustItems');
  const icons = [<IconTruck />, <IconShield />, <IconReturn />, <IconStar width={22} height={22} />];
  const items = icons.map((icon, idx) => ({ icon, ...(trustText[idx] || {}) }));
  return (
    <section className="trust">
      <div className="container trust-grid">
        {items.map((it) => (
          <div key={it.title} className="trust-item">
            <span className="trust-icon">{it.icon}</span>
            <div><b>{it.title}</b><p>{it.text}</p></div>
          </div>
        ))}
      </div>
    </section>
  );
}

export function SplitBanner() {
  const { t } = useShop();
  return (
    <section className="split">
      <div className="split-img">
        <picture>
          <source srcSet="/images/hero-2.webp" type="image/webp" />
          <img src="/images/hero-2.jpg" alt="" loading="lazy" width="1440" height="720" />
        </picture>
      </div>
      <div className="split-text">
        <span className="eyebrow">{t('ourStory')}</span>
        <h2>{t('splitTitle1')}<br />{t('splitTitle2')}</h2>
        <p>{t('splitText')}</p>
        <Link to="/about" className="btn btn-outline">{t('discoverStory')}</Link>
      </div>
    </section>
  );
}

function circularOffset(index, active, length) {
  if (length <= 1) return 0;
  let diff = index - active;
  const half = length / 2;
  if (diff > half) diff -= length;
  if (diff < -half) diff += length;
  if (length === 2 && diff === -1) return 1;
  return diff;
}

export function VideoReels({ fallbackProducts = [] }) {
  const { t, isRtl, localize } = useShop();
  const initialReels = typeof window !== 'undefined' ? window.__BOOTSTRAP__?.reels : undefined;
  const [reels, setReels] = useState(() => (Array.isArray(initialReels) ? initialReels : []));
  const [loaded, setLoaded] = useState(() => initialReels !== undefined);
  const [active, setActive] = useState(0);
  const [muted, setMuted] = useState(true);
  const videoRef = useRef(null);
  const iframeRef = useRef(null);

  useEffect(() => {
    if (initialReels !== undefined) return undefined;
    let alive = true;
    getReels()
      .then((list) => {
        if (alive && Array.isArray(list)) setReels(list);
      })
      .catch(() => {})
      .finally(() => {
        if (alive) setLoaded(true);
      });
    return () => {
      alive = false;
    };
  }, [initialReels]);

  const items = reels.length
    ? reels
    : (loaded ? fallbackProducts : []).slice(0, 7).map((p) => ({
        id: `p-${p.id}`,
        title: p.name,
        titleEn: p.nameEn,
        sourceType: 'image',
        videoUrl: null,
        embedUrl: null,
        poster: p.images?.[0]?.url || null,
        product: {
          id: p.id,
          slug: p.slug,
          name: p.name,
          nameEn: p.nameEn,
          price: p.price,
          compareAt: p.compareAt,
          image: p.images?.[0]?.url || null,
          kind: p.kind,
          trim: p.trim,
          color: p.colors?.[0] || null,
        },
      }));

  const safeActive = items.length ? active % items.length : 0;
  const current = items[safeActive];
  const go = (delta) => setActive((prev) => (prev + delta + items.length) % items.length);

  useEffect(() => {
    const el = videoRef.current;
    if (!el) return;
    el.defaultMuted = true;
    el.muted = muted;
    el.play().catch(() => {});
  }, [safeActive, current?.videoUrl, muted]);

  if (!items.length) return null;

  const toggleMute = () => {
    const nextMuted = !muted;
    setMuted(nextMuted);
    if (videoRef.current) {
      videoRef.current.muted = nextMuted;
      videoRef.current.play().catch(() => {});
    }
    if (iframeRef.current && current?.sourceType === 'youtube') {
      iframeRef.current.contentWindow?.postMessage(
        JSON.stringify({ event: 'command', func: nextMuted ? 'mute' : 'unMute', args: '' }),
        '*'
      );
    }
  };

  const product = current?.product;
  const off = product ? discountPercent(product.price, product.compareAt) : 0;

  return (
    <section className="reels-section" aria-label={t('videoShowcase')}>
      <div className="container">
        <div className="reels-stage">
          {items.length > 1 && (
            <button
              type="button"
              className="reels-arrow prev"
              onClick={() => go(-1)}
              aria-label={t('prevVideo')}
            >
              <IconChevron dir={isRtl ? 'right' : 'left'} />
            </button>
          )}

          <div className="reels-track">
            {items.map((item, idx) => {
              const offset = circularOffset(idx, safeActive, items.length);
              if (Math.abs(offset) > 2) return null;
              const isCenter = offset === 0;
              const thumb = item.poster || item.product?.image;
              const embedSrc = item.embedUrl;

              const itemTitle = localize(item, 'title');
              return (
                <div
                  key={item.id}
                  className={`reel-card ${isCenter ? 'is-center' : ''}`}
                  data-pos={offset}
                  onClick={!isCenter ? () => setActive(idx) : undefined}
                  role={!isCenter ? 'button' : undefined}
                  tabIndex={!isCenter ? 0 : undefined}
                  onKeyDown={!isCenter ? (e) => (e.key === 'Enter' || e.key === ' ') && setActive(idx) : undefined}
                  aria-label={!isCenter ? itemTitle || t('viewVideo') : undefined}
                >
                  {isCenter && item.sourceType === 'file' && item.videoUrl ? (
                    <>
                      <video
                        ref={(el) => {
                          videoRef.current = el;
                          if (el) {
                            el.defaultMuted = true;
                            el.muted = muted;
                            el.play().catch(() => {});
                          }
                        }}
                        key={item.videoUrl}
                        src={item.videoUrl}
                        poster={thumb || undefined}
                        autoPlay
                        loop
                        muted
                        playsInline
                        preload="auto"
                      />
                      <button
                        type="button"
                        className="reel-mute"
                        onClick={toggleMute}
                        aria-label={muted ? t('unmute') : t('mute')}
                        title={muted ? t('unmute') : t('mute')}
                      >
                        {muted ? '🔇' : '🔊'}
                      </button>
                    </>
                  ) : isCenter && (item.sourceType === 'youtube' || item.sourceType === 'instagram') && embedSrc ? (
                    <>
                      <iframe
                        ref={iframeRef}
                        key={item.id}
                        src={embedSrc}
                        title={item.title || 'فيديو العرض'}
                        className={`reel-iframe is-${item.sourceType}`}
                        allow="autoplay; encrypted-media; picture-in-picture; clipboard-write"
                        allowFullScreen
                      />
                      {item.sourceType === 'youtube' && (
                        <button
                          type="button"
                          className="reel-mute"
                          onClick={toggleMute}
                          aria-label={muted ? 'تشغيل الصوت' : 'كتم الصوت'}
                          title={muted ? 'تشغيل الصوت' : 'كتم الصوت'}
                        >
                          {muted ? '🔇' : '🔊'}
                        </button>
                      )}
                    </>
                  ) : thumb ? (
                    <LazyImage src={thumb} alt={item.title || ''} loading="lazy" />
                  ) : (
                    <AbayaArt
                      color={item.product?.color?.hex || '#141414'}
                      trim={item.product?.trim}
                      kind={item.product?.kind}
                      label={item.title}
                    />
                  )}
                </div>
              );
            })}
          </div>

          {items.length > 1 && (
            <button
              type="button"
              className="reels-arrow next"
              onClick={() => go(1)}
              aria-label={t('nextVideo')}
            >
              <IconChevron dir={isRtl ? 'left' : 'right'} />
            </button>
          )}
        </div>

        {product ? (
          <Link to={`/products/${product.slug}`} className="reel-product">
            <div className="reel-product-info">
              <span className="reel-product-name">{localize(product)}</span>
              <div className="reel-product-prices">
                <b className="reel-price-now">{formatPrice(product.price)}</b>
                {off > 0 && <s className="reel-price-old">{formatPrice(product.compareAt)}</s>}
              </div>
              {off > 0 && <span className="reel-discount">{t('discountOff', { pct: off })}</span>}
            </div>
            <div className="reel-product-thumb">
              {product.image ? (
                <LazyImage src={product.image} alt={localize(product)} loading="lazy" />
              ) : (
                <AbayaArt color={product.color?.hex || '#141414'} trim={product.trim} kind={product.kind} />
              )}
            </div>
          </Link>
        ) : current?.title ? (
          <p className="reel-caption">{localize(current, 'title')}</p>
        ) : null}
      </div>
    </section>
  );
}

export function CollectionTiles({ fallbackProducts = [] }) {
  const { colors, categories, catalogLoading, t } = useShop();
  const colorMap = Object.fromEntries(colors.map((c) => [c.key, c.hex]));
  const imageOf = (slug) => categories.find((c) => c.slug === slug)?.image;
  const tiles = [
    { slug: 'embroidered', title: t('tileEmbroidered'), color: colorMap.maroon || '#6B1420', trim: true },
    { slug: 'occasions', title: t('tileOccasions'), color: colorMap.green || '#1F3D33', trim: true },
    { slug: 'daily', title: t('tileDaily'), color: colorMap.mocha || '#7A6650' },
    { slug: 'hijab', title: t('tileHijab'), color: colorMap.black || '#141414', kind: 'hijab' },
  ];
  if (catalogLoading) {
    return (
      <div className="container tiles" aria-busy="true">
        {tiles.map((tItem) => <div key={tItem.slug} className="tile skeleton" aria-hidden="true" />)}
      </div>
    );
  }
  return (
    <div className="container tiles">
      {tiles.map((tItem, idx) => {
        const fallbackImg = pickCategoryProductImage(tItem.slug, idx, fallbackProducts);
        const image = imageOf(tItem.slug) || fallbackImg;
        return (
          <Link key={tItem.slug} to={`/collections/${tItem.slug}`} className="tile">
            {image ? (
              <LazyImage
                src={image}
                alt={tItem.title}
                loading="lazy"
                onError={(e) => {
                  if (fallbackImg && e.currentTarget.src !== fallbackImg) {
                    e.currentTarget.src = fallbackImg;
                  }
                }}
              />
            ) : (
              <AbayaArt color={tItem.color} trim={tItem.trim} kind={tItem.kind} />
            )}
            <span className="tile-label">{tItem.title}<small>{t('shopNow')}</small></span>
          </Link>
        );
      })}
    </div>
  );
}

export function Testimonials({ reviews }) {
  const { t } = useShop();
  if (reviews === undefined) {
    return (
      <section className="section testimonials" aria-busy="true">
        <SectionTitle eyebrow={t('reviewsEyebrow')} title={t('reviewsTitle')} />
        <div className="container reviews-grid">
          {[0, 1, 2, 3].map((n) => <div key={n} className="review-skeleton skeleton" />)}
        </div>
      </section>
    );
  }
  const slides = reviews.map((r, i) => ({
    key: r.id || `${r.name}-${i}`,
    slideClass: 'is-review',
    node: (
      <figure className="review">
        <Stars value={r.rating} />
        <blockquote>"{r.text}"</blockquote>
        <figcaption>
          <b>{r.name}</b> <span className="muted">— {r.city}</span>
          <small className="muted">{r.product} · {r.date}</small>
        </figcaption>
      </figure>
    ),
  }));

  return (
    <section className="section testimonials">
      <SectionTitle eyebrow={t('reviewsEyebrow')} title={t('reviewsTitle')} />
      <div className="container rating-summary">
        <b>4.8</b>
        <Stars value={5} />
        <span className="muted">{t('basedOnReviews')}</span>
      </div>
      <InfiniteCardSlider
        slides={slides}
        extraClass="reviews-slider"
        prevLabel={t('prevReview')}
        nextLabel={t('nextReview')}
      />
    </section>
  );
}
