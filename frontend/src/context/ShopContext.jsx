import { createContext, useContext, useEffect, useMemo, useState } from 'react';
import {
  addWishlistRemote,
  getAuthToken,
  getCategories,
  getColors,
  getMe,
  getMenu,
  getProducts,
  getSettings,
  getSizes,
  getWishlistRemote,
  loginUser,
  logoutUser,
  registerUser,
  removeWishlistRemote,
  setAuthToken,
  validateCoupon,
} from '../api';
import { ANNOUNCEMENTS, CATEGORIES, COLORS, CUSTOM_SIZE, MENU, SIZES } from '../data/categories';
import { STORE, CURRENCIES, setActiveCurrency, setActiveLang, setCurrencySymbol } from '../config';
import { t as translate, localizeEntity, localizeText } from '../i18n';

const ShopContext = createContext(null);

function load(key, fallback) {
  try {
    const v = localStorage.getItem(key);
    return v ? JSON.parse(v) : fallback;
  } catch {
    return fallback;
  }
}
function save(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch {
    /* ignore */
  }
}

const DEFAULT_COLORS = Object.entries(COLORS).map(([key, v]) => ({ key, ...v }));
const DEFAULT_SETTINGS = { ...STORE, announcements: ANNOUNCEMENTS, social: { instagram: '', tiktok: '', snapchat: '' } };

function getInitialBootstrap() {
  return typeof window !== 'undefined' ? window.__BOOTSTRAP__ || null : null;
}

export function ShopProvider({ children }) {
  const initialBoot = useMemo(() => getInitialBootstrap(), []);
  const [cart, setCart] = useState(() => load('qs_cart', []));
  const [wishlist, setWishlist] = useState(() => load('qs_wishlist', []));
  const [cartOpen, setCartOpen] = useState(false);
  const [toast, setToast] = useState(null);
  const [coupon, setCoupon] = useState(null);
  const [user, setUser] = useState(null);
  const [lang, setLang] = useState(() => {
    const saved = load('qs_lang', 'ar');
    const initial = saved === 'en' ? 'en' : 'ar';
    setActiveLang(initial);
    return initial;
  });
  const [currency, setCurrency] = useState(() => {
    const saved = load('qs_currency', STORE.currencyCode);
    const initial = CURRENCIES.some((c) => c.code === saved) ? saved : STORE.currencyCode;
    setActiveCurrency(initial);
    return initial;
  });

  const [settings, setSettings] = useState(() => {
    if (initialBoot?.settings) {
      setCurrencySymbol(initialBoot.settings.currency);
      return { ...DEFAULT_SETTINGS, ...initialBoot.settings };
    }
    return DEFAULT_SETTINGS;
  });
  const [categories, setCategories] = useState(() => (
    Array.isArray(initialBoot?.categories) && initialBoot.categories.length ? initialBoot.categories : CATEGORIES
  ));
  const [menu, setMenu] = useState(() => (
    Array.isArray(initialBoot?.menu) && initialBoot.menu.length ? initialBoot.menu : MENU
  ));
  const [colors, setColors] = useState(() => (
    Array.isArray(initialBoot?.colors) && initialBoot.colors.length ? initialBoot.colors : DEFAULT_COLORS
  ));
  const [sizes, setSizes] = useState(() => (
    Array.isArray(initialBoot?.sizes) && initialBoot.sizes.length ? initialBoot.sizes : SIZES
  ));
  const [catalogLoading, setCatalogLoading] = useState(() => !initialBoot);

  useEffect(() => {
    save('qs_cart', cart);
  }, [cart]);
  useEffect(() => {
    save('qs_wishlist', wishlist);
  }, [wishlist]);
  useEffect(() => {
    save('qs_lang', lang);
    setActiveLang(lang);
    document.documentElement.lang = lang;
    document.documentElement.dir = lang === 'en' ? 'ltr' : 'rtl';
    document.title = translate(lang, 'siteTitle');
  }, [lang]);
  useEffect(() => {
    save('qs_currency', currency);
    setActiveCurrency(currency);
  }, [currency]);

  useEffect(() => {
    if (!toast) return;
    const t = setTimeout(() => setToast(null), 2500);
    return () => clearTimeout(t);
  }, [toast]);

  useEffect(() => {
    if (initialBoot) return undefined;
    let active = true;
    Promise.allSettled([getSettings(), getCategories(), getMenu(), getColors(), getSizes()]).then(([s, c, m, col, sz]) => {
      if (!active) return;
      if (s.status === 'fulfilled' && s.value) {
        setCurrencySymbol(s.value.currency);
        setSettings((prev) => ({ ...prev, ...s.value }));
      }
      if (c.status === 'fulfilled' && Array.isArray(c.value) && c.value.length) setCategories(c.value);
      if (m.status === 'fulfilled' && Array.isArray(m.value) && m.value.length) setMenu(m.value);
      if (col.status === 'fulfilled' && Array.isArray(col.value) && col.value.length) setColors(col.value);
      if (sz.status === 'fulfilled' && Array.isArray(sz.value) && sz.value.length) setSizes(sz.value);
      setCatalogLoading(false);
    });
    return () => {
      active = false;
    };
  }, [initialBoot]);

  // Prune stale localStorage cart items that no longer exist or whose sizes changed.
  useEffect(() => {
    if (!cart.length) return undefined;
    let active = true;
    const ids = Array.from(new Set(cart.map((i) => i.id).filter(Boolean)));
    if (!ids.length) return undefined;

    getProducts({ ids: ids.join(','), perPage: 100 })
      .then((res) => {
        if (!active || !Array.isArray(res?.items)) return;
        const byId = Object.fromEntries(res.items.map((p) => [p.id, p]));
        let changed = false;
        const next = [];
        for (const item of cart) {
          const prod = byId[item.id];
          const colorKey = item.color?.key || item.color;
          const hasSize = item.size === CUSTOM_SIZE || prod?.sizes?.includes(item.size);
          const hasColor = prod?.colors?.some((c) => c.key === colorKey);
          if (!prod || !hasSize || !hasColor) {
            changed = true;
            continue;
          }
          const variant = prod.variants?.find((v) => v.color === colorKey && v.size === item.size);
          if (variant && variant.stock <= 0) {
            changed = true;
            continue;
          }
          const unitPrice = variant?.price ?? prod.price;
          const thumb = prod.images?.find((img) => !img.color || img.color === colorKey)?.url || item.image;
          if (unitPrice !== item.price || thumb !== item.image) changed = true;
          next.push({ ...item, price: unitPrice, image: thumb });
        }
        if (changed) {
          setCart(next);
          setToast('تم تحديث السلة حسب المنتجات والمقاسات المتوفرة');
        }
      })
      .catch(() => {});

    return () => {
      active = false;
    };
    // Run once on mount for persisted cart items.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  useEffect(() => {
    if (!getAuthToken()) return;
    let active = true;
    getMe()
      .then((u) => {
        if (!active) return;
        setUser(u);
        return getWishlistRemote().then((items) => {
          if (active && Array.isArray(items) && items.length) {
            setWishlist((prev) => Array.from(new Set([...prev, ...items.map((p) => p.id)])));
          }
        });
      })
      .catch(() => {
        setAuthToken('');
      });
    return () => {
      active = false;
    };
  }, []);

  const value = useMemo(() => {
    const subtotal = cart.reduce((s, i) => s + i.qty * i.price, 0);
    const cartCount = cart.reduce((s, i) => s + i.qty, 0);

    const addToCart = (product, { color, size, qty = 1, customDetails = '' } = {}) => {
      const col = color || product.colors[0];
      const availableSize = size || product.variants?.find((v) => v.color === col.key && v.stock > 0)?.size || product.sizes[0];
      const isCustom = availableSize === CUSTOM_SIZE;
      const variant = isCustom ? null : product.variants?.find((v) => v.color === col.key && v.size === availableSize);
      const unitPrice = variant?.price ?? product.price;
      const thumb = product.images?.find((img) => !img.color || img.color === col.key)?.url || null;
      // Each made-to-measure request stays its own line, since its measurements differ.
      const key = isCustom ? `${product.id}-${col.key}-custom-${Date.now()}` : `${product.id}-${col.key}-${availableSize}`;
      setCart((items) => {
        const found = items.find((i) => i.key === key);
        if (found) return items.map((i) => (i.key === key ? { ...i, qty: i.qty + qty } : i));
        return [
          ...items,
          {
            key,
            id: product.id,
            slug: product.slug,
            name: product.name,
            code: product.code,
            price: unitPrice,
            kind: product.kind,
            trim: product.trim,
            image: thumb,
            color: col,
            size: availableSize,
            ...(isCustom ? { customDetails: customDetails.trim() } : {}),
            qty,
          },
        ];
      });
      setCartOpen(true);
    };

    const updateQty = (key, qty) =>
      setCart((items) => (qty <= 0 ? items.filter((i) => i.key !== key) : items.map((i) => (i.key === key ? { ...i, qty } : i))));
    const removeFromCart = (key) => setCart((items) => items.filter((i) => i.key !== key));
    const clearCart = () => {
      setCart([]);
      setCoupon(null);
    };

    const toggleWishlist = (id) => {
      const has = wishlist.includes(id);
      setToast(has ? 'تمت الإزالة من المفضلة' : 'تمت الإضافة إلى المفضلة');
      setWishlist((ids) => (ids.includes(id) ? ids.filter((x) => x !== id) : [...ids, id]));
      if (getAuthToken()) {
        (has ? removeWishlistRemote(id) : addWishlistRemote(id)).catch(() => {});
      }
    };

    const applyCoupon = async (code) => {
      const res = await validateCoupon(code, subtotal);
      if (res.valid) {
        setCoupon(res);
        setToast(`تم تطبيق كود الخصم ${res.code}`);
      } else {
        setCoupon(null);
      }
      return res;
    };

    const clearCoupon = () => setCoupon(null);

    const authLogin = async (payload) => {
      const res = await loginUser(payload);
      setAuthToken(res.token);
      setUser(res.user);
      setToast(`أهلاً بكِ ${res.user.name}`);
      return res;
    };

    const authRegister = async (payload) => {
      const res = await registerUser(payload);
      setAuthToken(res.token);
      setUser(res.user);
      setToast(`تم إنشاء حسابكِ بنجاح ${res.user.name}`);
      return res;
    };

    const authLogout = async () => {
      try {
        await logoutUser();
      } catch {
        /* ignore */
      }
      setAuthToken('');
      setUser(null);
      setToast('تم تسجيل الخروج');
    };

    const toggleLang = () => setLang((cur) => (cur === 'ar' ? 'en' : 'ar'));
    const t = (key, vars) => translate(lang, key, vars);

    return {
      cart,
      cartCount,
      subtotal,
      addToCart,
      updateQty,
      removeFromCart,
      clearCart,
      wishlist,
      toggleWishlist,
      inWishlist: (id) => wishlist.includes(id),
      cartOpen,
      setCartOpen,
      toast,
      setToast,
      coupon,
      applyCoupon,
      clearCoupon,
      user,
      authLogin,
      authRegister,
      authLogout,
      settings,
      categories,
      menu,
      colors,
      sizes,
      catalogLoading,
      lang,
      setLang,
      toggleLang,
      isRtl: lang !== 'en',
      currency,
      setCurrency,
      t,
      localize: (item, field) => localizeEntity(item, lang, field),
      localizeText: (txt) => localizeText(txt, lang),
    };
  }, [cart, wishlist, cartOpen, toast, coupon, user, settings, categories, menu, colors, sizes, catalogLoading, lang, currency]);

  return <ShopContext.Provider value={value}>{children}</ShopContext.Provider>;
}

export const useShop = () => useContext(ShopContext);
