export const STORE = {
  name: 'كوين سهيلة',
  nameEn: 'QUEEN SOUHAILA',
  tagline: 'ABAYA',
  currency: 'د.إ',
  currencyCode: 'AED',
  freeShippingOver: 0,
  defaultShippingRate: 35,
  whatsapp: '971506130103',
  email: 'info@queensouhaila.com',
  phone: '+971 50 613 0103',
  instagram: 'https://www.instagram.com/queen99991114',
};

export const CURRENCIES = [
  { code: 'AED', symbolAr: 'د.إ', symbolEn: 'AED', nameAr: 'درهم إماراتي', nameEn: 'UAE Dirham', flag: '🇦🇪', rate: 1, decimals: 0 },
  { code: 'SAR', symbolAr: 'ر.س', symbolEn: 'SAR', nameAr: 'ريال سعودي', nameEn: 'Saudi Riyal', flag: '🇸🇦', rate: 1.02, decimals: 0 },
  { code: 'KWD', symbolAr: 'د.ك', symbolEn: 'KWD', nameAr: 'دينار كويتي', nameEn: 'Kuwaiti Dinar', flag: '🇰🇼', rate: 0.084, decimals: 2 },
  { code: 'QAR', symbolAr: 'ر.ق', symbolEn: 'QAR', nameAr: 'ريال قطري', nameEn: 'Qatari Riyal', flag: '🇶🇦', rate: 0.99, decimals: 0 },
  { code: 'BHD', symbolAr: 'د.ب', symbolEn: 'BHD', nameAr: 'دينار بحريني', nameEn: 'Bahraini Dinar', flag: '🇧🇭', rate: 0.103, decimals: 2 },
  { code: 'OMR', symbolAr: 'ر.ع', symbolEn: 'OMR', nameAr: 'ريال عماني', nameEn: 'Omani Rial', flag: '🇴🇲', rate: 0.105, decimals: 2 },
  { code: 'USD', symbolAr: '$', symbolEn: '$', nameAr: 'دولار أمريكي', nameEn: 'US Dollar', flag: '🇺🇸', rate: 0.2723, decimals: 2 },
];

export function waUrl(phone = STORE.whatsapp, text = '') {
  const digits = String(phone || STORE.whatsapp).replace(/\D/g, '');
  const base = `https://wa.me/${digits}`;
  return text ? `${base}?text=${encodeURIComponent(text)}` : base;
}

let aedSymbolAr = STORE.currency;
let activeCurrencyCode = STORE.currencyCode;
let activeLang = 'ar';

export function setCurrencySymbol(symbol) {
  if (symbol) aedSymbolAr = symbol;
}

export function setActiveCurrency(code) {
  if (CURRENCIES.some((c) => c.code === code)) {
    activeCurrencyCode = code;
  }
}

export function getCurrencyMeta(code = activeCurrencyCode) {
  const found = CURRENCIES.find((c) => c.code === code) || CURRENCIES[0];
  if (found.code === 'AED') {
    return { ...found, symbolAr: aedSymbolAr || found.symbolAr };
  }
  return found;
}

export function setActiveLang(lang) {
  activeLang = lang === 'en' ? 'en' : 'ar';
}

export function convertPrice(valueInAed, code = activeCurrencyCode) {
  const meta = getCurrencyMeta(code);
  const raw = (Number(valueInAed) || 0) * meta.rate;
  if (meta.rate === 1) return raw;
  return meta.decimals === 0 ? Math.round(raw) : Math.round(raw * 100) / 100;
}

export function formatPrice(valueInAed, code = activeCurrencyCode, lang = activeLang) {
  const meta = getCurrencyMeta(code);
  const converted = convertPrice(valueInAed, code);
  const isInt = Number.isInteger(converted);
  const fracDigits = meta.rate === 1 ? (isInt ? 0 : 2) : meta.decimals;
  const amount = converted.toLocaleString('en-US', {
    minimumFractionDigits: fracDigits,
    maximumFractionDigits: fracDigits,
  });
  const symbol = lang === 'en' ? meta.symbolEn : meta.symbolAr;
  if (meta.code === 'USD' && lang === 'en') {
    return `${symbol}${amount}`;
  }
  return `${amount} ${symbol}`;
}

export function discountPercent(price, compareAt) {
  if (!compareAt || compareAt <= price) return 0;
  return Math.round(((compareAt - price) / compareAt) * 100);
}

export function estimateWeightKg(totalQty = 1) {
  return Math.max(1, Math.ceil(Math.max(1, Number(totalQty) || 1) * 0.5));
}

export function calculateShippingCost(cityObj, totalQty, discountedSubtotal, settings) {
  const freeOver = cityObj?.freeOver ?? settings?.freeShippingOver ?? STORE.freeShippingOver;
  if (freeOver > 0 && discountedSubtotal >= freeOver) return 0;
  const baseRate = Number(cityObj?.rate ?? settings?.defaultShippingRate ?? STORE.defaultShippingRate);
  if (cityObj && cityObj.country && cityObj.country !== 'AE') {
    const extraKg = Math.max(0, estimateWeightKg(totalQty) - 1);
    const perExtraKg = cityObj.etaDays === '3-5' || String(cityObj.name || '').includes('جوي') ? 55 : 25;
    return baseRate + extraKg * perExtraKg;
  }
  return baseRate;
}
