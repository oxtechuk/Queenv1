import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import AbayaArt from './AbayaArt';
import ProductCard from './ProductCard';
import Stars from './Stars';
import { IconChevron, IconTruck, IconShield, IconReturn, IconStar } from './Icons';
import { getBanners } from '../api';
import { useShop } from '../context/ShopContext';

const DEFAULT_SLIDES = [
  { img: '/images/hero-1.jpg', alt: 'يا زين هالطلّة — تصفحي تشكيلتنا من العبايات', to: '/collections/abayas' },
  { img: '/images/hero-2.jpg', alt: 'عبايات تليق بجمالك — تسوقي الآن', to: '/collections/new' },
];

export function HeroSlider() {
  const [slides, setSlides] = useState(DEFAULT_SLIDES);
  const [i, setI] = useState(0);
  const timer = useRef();
  const activeIndex = slides.length ? i % slides.length : 0;
  const go = (n) => setI((n + slides.length) % slides.length);

  useEffect(() => {
    let active = true;
    getBanners()
      .then((list) => {
        if (active && Array.isArray(list) && list.length) {
          setSlides(list.map((b) => ({
            img: b.image || null,
            imgMobile: b.imageMobile && b.imageMobile !== b.image ? b.imageMobile : null,
            video: b.video || null,
            alt: b.alt || '',
            to: b.link || '/collections/abayas',
          })));
        }
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, []);

  useEffect(() => {
    if (slides.length <= 1) return undefined;
    timer.current = setInterval(() => setI((x) => (x + 1) % slides.length), 6000);
    return () => clearInterval(timer.current);
  }, [slides.length]);

  return (
    <section className="hero" aria-roledescription="carousel">
      <div className="hero-track" style={{ transform: `translateX(${activeIndex * 100}%)` }}>
        {slides.map((s, idx) => (
          <Link key={idx} to={s.to} className={`hero-slide ${s.imgMobile ? 'has-mobile' : ''}`} aria-hidden={idx !== activeIndex} tabIndex={idx === activeIndex ? 0 : -1}>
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
                preload="auto"
              />
            ) : (
              <picture>
                {s.imgMobile && <source media="(max-width: 860px)" srcSet={s.imgMobile} />}
                <img src={s.img} alt={s.alt} loading={idx === 0 ? 'eager' : 'lazy'} fetchpriority={idx === 0 ? 'high' : 'auto'} />
              </picture>
            )}
          </Link>
        ))}
      </div>
      {slides.length > 1 && (
        <>
          <button className="hero-arrow prev" onClick={() => go(activeIndex - 1)} aria-label="الشريحة السابقة"><IconChevron dir="right" /></button>
          <button className="hero-arrow next" onClick={() => go(activeIndex + 1)} aria-label="الشريحة التالية"><IconChevron dir="left" /></button>
          <div className="hero-dots">
            {slides.map((_, idx) => (
              <button key={idx} className={idx === activeIndex ? 'active' : ''} onClick={() => go(idx)} aria-label={`انتقل إلى الشريحة ${idx + 1}`} />
            ))}
          </div>
        </>
      )}
    </section>
  );
}

export function CategoryCircles() {
  const { categories, colors } = useShop();
  const items = ['sets', 'best-sellers', 'abayas', 'new', 'embroidered', 'hijab', 'occasions', 'sale'];
  const colorMap = Object.fromEntries(colors.map((c) => [c.key, c]));
  const visibleCats = items.map((slug) => categories.find((c) => c.slug === slug)).filter(Boolean);

  const viewportRef = useRef(null);
  const trackRef = useRef(null);
  const groupRef = useRef(null);
  const offsetRef = useRef(0);
  const groupWidthRef = useRef(0);
  const pausedRef = useRef(false);
  const pendingStepRef = useRef(0);
  const dragRef = useRef({ active: false, startX: 0, lastX: 0, moved: false, velocity: 0, lastTime: 0 });
  const didDragRef = useRef(false);
  const [repeatCount, setRepeatCount] = useState(4);

  useEffect(() => {
    const updateMetrics = () => {
      const vp = viewportRef.current;
      const grp = groupRef.current;
      if (!vp || !grp) return;
      const gw = grp.getBoundingClientRect().width;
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
  }, [visibleCats.length]);

  useEffect(() => {
    if (!visibleCats.length) return undefined;
    const reducedMotion = typeof window !== 'undefined'
      && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    let rafId = 0;
    let lastTs = performance.now();
    const speedPxPerSec = 34;

    const tick = (now) => {
      const dt = Math.min(0.05, (now - lastTs) / 1000);
      lastTs = now;
      const gw = groupWidthRef.current;

      if (gw > 0 && trackRef.current) {
        if (!dragRef.current.active) {
          if (!pausedRef.current && !reducedMotion) {
            offsetRef.current += speedPxPerSec * dt;
          }
          if (Math.abs(pendingStepRef.current) > 0.2) {
            const delta = pendingStepRef.current * Math.min(1, dt * 10);
            offsetRef.current += delta;
            pendingStepRef.current -= delta;
          } else {
            pendingStepRef.current = 0;
          }
        }
        const wrapped = ((offsetRef.current % gw) + gw) % gw;
        offsetRef.current = wrapped;
        trackRef.current.style.transform = `translate3d(${wrapped}px, 0, 0)`;
      }

      rafId = requestAnimationFrame(tick);
    };

    rafId = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(rafId);
  }, [visibleCats.length]);

  if (!visibleCats.length) return null;

  const stepBy = (dir) => {
    const firstCircle = groupRef.current?.querySelector('.circle');
    const gap = groupRef.current ? parseFloat(getComputedStyle(groupRef.current).columnGap || '22') : 22;
    const step = firstCircle ? firstCircle.getBoundingClientRect().width + gap : 134;
    pendingStepRef.current += dir * step;
  };

  const onPointerDown = (e) => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    dragRef.current = {
      active: true,
      startX: e.clientX,
      lastX: e.clientX,
      moved: false,
      velocity: 0,
      lastTime: performance.now(),
    };
    didDragRef.current = false;
    pendingStepRef.current = 0;
  };

  const onPointerMove = (e) => {
    const d = dragRef.current;
    if (!d.active) return;
    const dx = e.clientX - d.lastX;
    if (!d.moved && Math.abs(e.clientX - d.startX) > 6) {
      d.moved = true;
      didDragRef.current = true;
    }
    if (d.moved) {
      const now = performance.now();
      const dt = Math.max(1, now - d.lastTime);
      d.velocity = dx / dt;
      d.lastTime = now;
      offsetRef.current += dx;
    }
    d.lastX = e.clientX;
  };

  const onPointerUp = () => {
    const d = dragRef.current;
    if (!d.active) return;
    if (d.moved && Math.abs(d.velocity) > 0.08) {
      pendingStepRef.current += d.velocity * 180;
    }
    d.active = false;
    setTimeout(() => {
      didDragRef.current = false;
    }, 0);
  };

  useEffect(() => {
    window.addEventListener('pointerup', onPointerUp);
    window.addEventListener('pointercancel', onPointerUp);
    return () => {
      window.removeEventListener('pointerup', onPointerUp);
      window.removeEventListener('pointercancel', onPointerUp);
    };
  }, []);

  return (
    <section className="section circles-section" aria-roledescription="carousel" aria-label="الأقسام">
      <div
        className="container circles-slider"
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
        <button
          type="button"
          className="circles-arrow prev"
          onClick={() => stepBy(-1)}
          aria-label="القسم السابق"
        >
          <IconChevron dir="right" width={18} height={18} />
        </button>

        <div
          ref={viewportRef}
          className="circles-viewport"
          onPointerDown={onPointerDown}
          onPointerMove={onPointerMove}
          onPointerUp={onPointerUp}
          onPointerCancel={onPointerUp}
        >
          <div ref={trackRef} className="circles-track">
            {Array.from({ length: repeatCount }).map((_, copyIdx) => (
              <div
                key={copyIdx}
                ref={copyIdx === 0 ? groupRef : undefined}
                className="circles-group"
                aria-hidden={copyIdx > 0}
              >
                {visibleCats.map((cat) => (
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
                      {cat.image ? (
                        <img src={cat.image} alt={cat.name} loading="lazy" draggable={false} />
                      ) : (
                        <AbayaArt
                          color={colorMap[cat.color]?.hex || '#141414'}
                          trim={cat.slug === 'embroidered' || cat.slug === 'occasions'}
                          kind={cat.slug === 'hijab' ? 'hijab' : undefined}
                          variant="detail"
                        />
                      )}
                    </span>
                    <span>{cat.name}</span>
                  </Link>
                ))}
              </div>
            ))}
          </div>
        </div>

        <button
          type="button"
          className="circles-arrow next"
          onClick={() => stepBy(1)}
          aria-label="القسم التالي"
        >
          <IconChevron dir="left" width={18} height={18} />
        </button>
      </div>
    </section>
  );
}

export function SectionTitle({ eyebrow, title, link, linkText }) {
  return (
    <div className="section-title">
      {eyebrow && <span className="eyebrow">{eyebrow}</span>}
      <h2>{title}</h2>
      <span className="ornament" aria-hidden="true"><i /></span>
      {link && <Link to={link} className="section-link">{linkText} ←</Link>}
    </div>
  );
}

/**
 * `products` is undefined while loading (placeholders) and an array once loaded.
 */
export function ProductRow({ products, promo }) {
  const viewportRef = useRef(null);
  const trackRef = useRef(null);
  const groupRef = useRef(null);
  const offsetRef = useRef(0);
  const targetOffsetRef = useRef(0);
  const groupWidthRef = useRef(0);
  const pausedRef = useRef(false);
  const dragRef = useRef({ active: false, startX: 0, lastX: 0, moved: false, velocity: 0, lastTime: 0 });
  const didDragRef = useRef(false);
  const [repeatCount, setRepeatCount] = useState(2);

  const slides = products
    ? [
        ...(promo ? [{ key: 'promo', node: promo }] : []),
        ...products.map((p) => ({ key: p.id, node: <ProductCard product={p} /> })),
      ]
    : [];

  useEffect(() => {
    if (!slides.length) return undefined;
    const updateMetrics = () => {
      const vp = viewportRef.current;
      const grp = groupRef.current;
      if (!vp) return;
      const vw = vp.getBoundingClientRect().width;
      if (vw > 0) {
        vp.style.setProperty('--slider-vp', `${vw}px`);
      }
      if (grp) {
        const gw = grp.getBoundingClientRect().width;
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
            offsetRef.current += diff * Math.min(1, dt * 8);
          } else {
            offsetRef.current = targetOffsetRef.current;
          }
        }
        const wrapped = ((offsetRef.current % gw) + gw) % gw;
        trackRef.current.style.transform = `translate3d(${wrapped}px, 0, 0)`;
      }

      rafId = requestAnimationFrame(tick);
    };

    rafId = requestAnimationFrame(tick);

    const autoTimer = reducedMotion
      ? null
      : setInterval(() => {
          if (!pausedRef.current && !dragRef.current.active && groupWidthRef.current > 0) {
            stepBy(1);
          }
        }, 3500);

    return () => {
      cancelAnimationFrame(rafId);
      if (autoTimer) clearInterval(autoTimer);
    };
  }, [slides.length]);

  useEffect(() => {
    const onPointerUp = () => {
      const d = dragRef.current;
      if (!d.active) return;
      if (d.moved && Math.abs(d.velocity) > 0.08) {
        targetOffsetRef.current = offsetRef.current + d.velocity * 180;
      } else {
        targetOffsetRef.current = offsetRef.current;
      }
      d.active = false;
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

  if (products === undefined) {
    return (
      <div className="container grid-products" aria-busy="true">
        {[0, 1, 2, 3].map((n) => <div key={n} className="skeleton" />)}
      </div>
    );
  }
  if (!products.length) return null;

  const onPointerDown = (e) => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    if (e.target.closest('button')) return;
    dragRef.current = {
      active: true,
      startX: e.clientX,
      lastX: e.clientX,
      moved: false,
      velocity: 0,
      lastTime: performance.now(),
    };
    didDragRef.current = false;
    targetOffsetRef.current = offsetRef.current;
  };

  const onPointerMove = (e) => {
    const d = dragRef.current;
    if (!d.active) return;
    const dx = e.clientX - d.lastX;
    if (!d.moved && Math.abs(e.clientX - d.startX) > 6) {
      d.moved = true;
      didDragRef.current = true;
    }
    if (d.moved) {
      const now = performance.now();
      const dt = Math.max(1, now - d.lastTime);
      d.velocity = dx / dt;
      d.lastTime = now;
      offsetRef.current += dx;
      targetOffsetRef.current = offsetRef.current;
    }
    d.lastX = e.clientX;
  };

  return (
    <div
      className="container products-slider"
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
        <button type="button" className="products-arrow prev" onClick={() => stepBy(-1)} aria-label="المنتج السابق">
          <IconChevron dir="right" width={18} height={18} />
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
            >
              {slides.map((s) => (
                <div key={`${copyIdx}-${s.key}`} className={`products-slide ${s.key === 'promo' ? 'is-promo' : ''}`}>
                  {s.node}
                </div>
              ))}
            </div>
          ))}
        </div>
      </div>

      {slides.length > 1 && (
        <button type="button" className="products-arrow next" onClick={() => stepBy(1)} aria-label="المنتج التالي">
          <IconChevron dir="left" width={18} height={18} />
        </button>
      )}
    </div>
  );
}

export function PromoCard() {
  return (
    <Link to="/collections/sets" className="promo-card">
      <span className="eyebrow light">عرض خاص</span>
      <h3>3 عبايات<br />+ شيلة هدية</h3>
      <p>اختاري 3 عبايات من تشكيلتنا واحصلي على شيلة كريب مجاناً</p>
      <span className="btn btn-gold btn-sm">تسوقي العرض</span>
    </Link>
  );
}

export function TrustStrip() {
  const items = [
    { icon: <IconTruck />, title: 'شحن سريع', text: 'لجميع دول الخليج خلال 2-5 أيام' },
    { icon: <IconShield />, title: 'جودة مضمونة', text: 'استبدال مجاني للقطع التالفة' },
    { icon: <IconReturn />, title: 'استرجاع سهل', text: 'خلال 14 يوم من الاستلام' },
    { icon: <IconStar width={22} height={22} />, title: 'تقييم 4.8', text: 'من أكثر من 3,000 عميلة' },
  ];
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
  return (
    <section className="split">
      <div className="split-img"><img src="/images/hero-2.jpg" alt="" loading="lazy" /></div>
      <div className="split-text">
        <span className="eyebrow">قصتنا</span>
        <h2>أناقة خليجية<br />بلمسة ملكية</h2>
        <p>
          في كوين سهيلة نؤمن أن العباية ليست مجرد قطعة، بل هي حضور وهوية. نختار أجود الخامات
          ونهتم بأدق تفاصيل التطريز لنقدم لكِ قطعاً تليق بجمالك وتدوم معك.
        </p>
        <Link to="/about" className="btn btn-outline">اكتشفي قصتنا</Link>
      </div>
    </section>
  );
}

export function CollectionTiles() {
  const { colors, categories } = useShop();
  const colorMap = Object.fromEntries(colors.map((c) => [c.key, c.hex]));
  const imageOf = (slug) => categories.find((c) => c.slug === slug)?.image;
  const tiles = [
    { slug: 'embroidered', title: 'المطرزات الملكية', color: colorMap.maroon || '#6B1420', trim: true },
    { slug: 'occasions', title: 'عبايات المناسبات', color: colorMap.green || '#1F3D33', trim: true },
    { slug: 'daily', title: 'إطلالات يومية', color: colorMap.mocha || '#7A6650' },
    { slug: 'hijab', title: 'الشيلات', color: colorMap.black || '#141414', kind: 'hijab' },
  ];
  return (
    <div className="container tiles">
      {tiles.map((t) => {
        const image = imageOf(t.slug);
        return (
          <Link key={t.slug} to={`/collections/${t.slug}`} className="tile">
            {image ? <img src={image} alt={t.title} loading="lazy" /> : <AbayaArt color={t.color} trim={t.trim} kind={t.kind} />}
            <span className="tile-label">{t.title}<small>تسوقي الآن</small></span>
          </Link>
        );
      })}
    </div>
  );
}

export function Testimonials({ reviews = [] }) {
  return (
    <section className="section testimonials">
      <SectionTitle eyebrow="آراء عميلاتنا" title="محبوبة من آلاف العميلات" />
      <div className="container rating-summary">
        <b>4.8</b>
        <Stars value={5} />
        <span className="muted">بناءً على 3,142 تقييم</span>
      </div>
      <div className="container reviews-grid">
        {reviews.map((r) => (
          <figure key={r.name} className="review">
            <Stars value={r.rating} />
            <blockquote>"{r.text}"</blockquote>
            <figcaption>
              <b>{r.name}</b> <span className="muted">— {r.city}</span>
              <small className="muted">{r.product} · {r.date}</small>
            </figcaption>
          </figure>
        ))}
      </div>
    </section>
  );
}
