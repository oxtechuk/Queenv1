/**
 * طبقة الـ API الموحدة
 * ------------------------------------------------------------
 * تتصل بالباك إند عبر VITE_API_URL (أو /api عند التقديم من نفس السيرفر)
 * وتحتفظ بدعم البيانات التجريبية عند تعطيل VITE_API_URL صراحةً.
 */
import { PRODUCTS, REVIEWS } from '../data/products';
import { CATEGORIES, COLORS, MENU, SIZES, ANNOUNCEMENTS } from '../data/categories';
import { STORE } from '../config';

const RAW_API_URL = import.meta.env.VITE_API_URL;
const API_URL = RAW_API_URL === 'demo' ? '' : (RAW_API_URL || '/api');
const TOKEN_KEY = 'qs_token';
const delay = (ms = 150) => new Promise((r) => setTimeout(r, ms));

export function getAuthToken() {
  try {
    return localStorage.getItem(TOKEN_KEY) || '';
  } catch {
    return '';
  }
}

export function setAuthToken(token) {
  try {
    if (token) localStorage.setItem(TOKEN_KEY, token);
    else localStorage.removeItem(TOKEN_KEY);
  } catch {
    /* ignore */
  }
}

async function http(path, options = {}) {
  const token = getAuthToken();
  const headers = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...(options.headers || {}),
  };

  const res = await fetch(`${API_URL}${path}`, { ...options, headers });
  const text = await res.text();
  const data = text ? JSON.parse(text) : null;

  if (!res.ok) {
    const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
    throw new Error(firstErr || data?.message || `API ${res.status}`);
  }
  return data;
}

export async function getCategories() {
  if (API_URL) return http('/categories');
  await delay();
  return CATEGORIES;
}

export async function getProducts(params = {}) {
  if (API_URL) {
    const qs = new URLSearchParams(
      Object.entries(params).filter(([, v]) => v !== undefined && v !== '' && !(Array.isArray(v) && !v.length))
    ).toString();
    return http(`/products?${qs}`);
  }
  await delay();
  const { category, q, sort = 'featured', colors = [], sizes = [], maxPrice, fabric, ids, page = 1, perPage = 12 } = params;
  let list = PRODUCTS.slice();
  if (category === 'sale') list = list.filter((p) => p.compareAt && p.compareAt > p.price);
  else if (category === 'new') list = list.filter((p) => p.isNew);
  else if (category) list = list.filter((p) => p.categories.includes(category));
  if (ids) {
    const idList = (Array.isArray(ids) ? ids : String(ids).split(',')).map(Number);
    list = list.filter((p) => idList.includes(p.id));
  }
  if (q) {
    const s = q.trim().toLowerCase();
    list = list.filter((p) => p.name.toLowerCase().includes(s) || p.code.toLowerCase().includes(s) || p.fabric.includes(s));
  }
  if (fabric) list = list.filter((p) => p.fabric === fabric);
  if (colors.length) list = list.filter((p) => p.colors.some((c) => colors.includes(c.key)));
  if (sizes.length) list = list.filter((p) => p.sizes.some((s) => sizes.includes(s)));
  if (maxPrice) list = list.filter((p) => p.price <= Number(maxPrice));

  const sorters = {
    featured: () => 0,
    best: (a, b) => b.reviews - a.reviews,
    newest: (a, b) => Number(b.isNew) - Number(a.isNew) || b.id - a.id,
    'price-asc': (a, b) => a.price - b.price,
    'price-desc': (a, b) => b.price - a.price,
    'name-asc': (a, b) => a.name.localeCompare(b.name, 'ar'),
  };
  list.sort(sorters[sort] || sorters.featured);

  const total = list.length;
  const start = (page - 1) * perPage;
  return { items: list.slice(start, start + perPage), total, page, perPage, pages: Math.max(1, Math.ceil(total / perPage)) };
}

export async function getProduct(slug) {
  if (API_URL) return http(`/products/${encodeURIComponent(slug)}`);
  await delay();
  return PRODUCTS.find((p) => p.slug === slug) || null;
}

export async function getProductReviews(slug) {
  if (API_URL) return http(`/products/${encodeURIComponent(slug)}/reviews`);
  await delay();
  return REVIEWS;
}

export async function getRelated(product, limit = 4) {
  const { items } = await getProducts({ category: product.categories[0], perPage: 50 });
  return items.filter((p) => p.id !== product.id).slice(0, limit);
}

export async function getReviews() {
  if (API_URL) return http('/reviews');
  await delay();
  return REVIEWS;
}

export async function createOrder(order) {
  if (API_URL) return http('/orders', { method: 'POST', body: JSON.stringify(order) });
  await delay(500);
  return { id: `QS-${Date.now().toString().slice(-6)}`, ...order, status: 'pending', paymentUrl: null };
}

export async function subscribe(email) {
  if (API_URL) return http('/newsletter', { method: 'POST', body: JSON.stringify({ email }) });
  await delay(300);
  return { ok: true };
}

export async function getSettings() {
  if (API_URL) return http('/settings');
  return { ...STORE, announcements: ANNOUNCEMENTS, social: { instagram: '', tiktok: '', snapchat: '' } };
}

export async function getMenu() {
  if (API_URL) return http('/menu');
  return MENU;
}

export async function getBanners() {
  if (API_URL) return http('/banners');
  return [
    { id: 1, image: '/images/hero-1.png', alt: 'يا زين هالطلّة — تصفحي تشكيلتنا من العبايات', link: '/collections/abayas' },
    { id: 2, image: '/images/hero-2.png', alt: 'عبايات تليق بجمالك — تسوقي الآن', link: '/collections/new' },
  ];
}

export async function getReels() {
  if (API_URL) return http('/reels');
  return [];
}

export async function getColors() {
  if (API_URL) return http('/colors');
  return Object.entries(COLORS).map(([key, v]) => ({ key, ...v }));
}

export async function getSizes() {
  if (API_URL) return http('/sizes');
  return SIZES;
}

export const UAE_REGIONS = [
  'دبي', 'أبوظبي', 'الشارقة', 'عجمان', 'أم القيوين', 'رأس الخيمة', 'الفجيرة',
  'العين', 'المناطق البعيدة من العين (الهير / سويحان / القوع / الوقن)',
  'مدينة خليفة', 'مدينة محمد بن زايد', 'بني ياس', 'الشهامة', 'مصفح',
  'جزيرة الريم', 'جزيرة ياس', 'السمحة', 'الظفرة (المنطقة الغربية)', 'الرويس',
  'مدينة زايد', 'غياثي', 'ليوا', 'المرفأ', 'جبل علي', 'حتا',
  'الذيد', 'خورفكان', 'كلباء', 'دبا الحصن', 'المدام', 'مليحة',
  'مصفوت', 'المنامة (عجمان)', 'فلج المعلا',
  'الرمس', 'شعم', 'الجزيرة الحمراء', 'دقداقة',
  'دبا الفجيرة', 'مسافي', 'مربح', 'قدفع',
];

const UAE_REMOTE_50 = new Set([
  'المناطق البعيدة من العين (الهير / سويحان / القوع / الوقن)',
  'الظفرة (المنطقة الغربية)', 'الرويس', 'مدينة زايد', 'غياثي', 'ليوا', 'المرفأ',
]);

export const GCC_REGIONS = [
  { name: 'السعودية — شحن بري (5-7 أيام)', country: 'SA', rate: 75, etaDays: '5-7' },
  { name: 'السعودية — شحن جوي (3-5 أيام)', country: 'SA', rate: 90, etaDays: '3-5' },
  { name: 'الكويت — شحن بري (5-7 أيام)', country: 'KW', rate: 75, etaDays: '5-7' },
  { name: 'الكويت — شحن جوي (3-5 أيام)', country: 'KW', rate: 90, etaDays: '3-5' },
  { name: 'قطر — شحن بري (5-7 أيام)', country: 'QA', rate: 75, etaDays: '5-7' },
  { name: 'قطر — شحن جوي (3-5 أيام)', country: 'QA', rate: 90, etaDays: '3-5' },
  { name: 'البحرين — شحن بري (5-7 أيام)', country: 'BH', rate: 75, etaDays: '5-7' },
  { name: 'البحرين — شحن جوي (3-5 أيام)', country: 'BH', rate: 90, etaDays: '3-5' },
  { name: 'عُمان — شحن بري (5-7 أيام)', country: 'OM', rate: 75, etaDays: '5-7' },
  { name: 'عُمان — شحن جوي (3-5 أيام)', country: 'OM', rate: 90, etaDays: '3-5' },
];

export async function getCities() {
  if (API_URL) return http('/shipping/cities');
  return [
    ...UAE_REGIONS.map((name, i) => ({
      id: i + 1,
      name,
      country: 'AE',
      rate: UAE_REMOTE_50.has(name) ? 50 : 35,
      freeOver: 0,
      etaDays: UAE_REMOTE_50.has(name) ? '1-2' : '1',
    })),
    ...GCC_REGIONS.map((g, i) => ({
      id: UAE_REGIONS.length + i + 1,
      ...g,
      freeOver: 0,
    })),
  ];
}

export async function getOrderStatus(number) {
  if (API_URL) return http(`/orders/${encodeURIComponent(number)}/status`);
  return { id: number, status: 'confirmed', paymentStatus: 'paid', paymentMethod: 'tabby', total: 120, currency: STORE.currency };
}

export async function retryOrderPayment(number) {
  if (API_URL) return http(`/orders/${encodeURIComponent(number)}/pay`, { method: 'POST' });
  return { redirectUrl: null };
}

export async function validateCoupon(code, subtotal) {
  if (API_URL) return http('/coupons/validate', { method: 'POST', body: JSON.stringify({ code, subtotal }) });
  if (String(code).trim().toUpperCase() === 'QUEEN10') {
    return { valid: true, code: 'QUEEN10', type: 'percent', value: 10, discount: Number((subtotal * 0.1).toFixed(2)) };
  }
  return { valid: false, code, discount: 0, message: 'كود الخصم غير صالح' };
}

export async function registerUser(payload) {
  return http('/auth/register', { method: 'POST', body: JSON.stringify(payload) });
}

export async function loginUser(payload) {
  return http('/auth/login', { method: 'POST', body: JSON.stringify(payload) });
}

export async function logoutUser() {
  return http('/auth/logout', { method: 'POST' });
}

export async function getMe() {
  return http('/me');
}

export async function getMyOrders() {
  return http('/me/orders');
}

export async function getWishlistRemote() {
  return http('/me/wishlist');
}

export async function addWishlistRemote(productId) {
  return http('/me/wishlist', { method: 'POST', body: JSON.stringify({ productId }) });
}

export async function removeWishlistRemote(productId) {
  return http(`/me/wishlist/${productId}`, { method: 'DELETE' });
}
