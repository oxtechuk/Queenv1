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

export function waUrl(phone = STORE.whatsapp, text = '') {
  const digits = String(phone || STORE.whatsapp).replace(/\D/g, '');
  const base = `https://wa.me/${digits}`;
  return text ? `${base}?text=${encodeURIComponent(text)}` : base;
}

/**
 * The display symbol follows the store settings from the API (set once they load),
 * so changing the currency in the admin panel updates every price on the site.
 */
let currencySymbol = STORE.currency;

export function setCurrencySymbol(symbol) {
  if (symbol) currencySymbol = symbol;
}

export function formatPrice(value) {
  const n = Number(value) || 0;
  const amount = n.toLocaleString('en-US', {
    minimumFractionDigits: Number.isInteger(n) ? 0 : 2,
    maximumFractionDigits: 2,
  });
  return `${amount} ${currencySymbol}`;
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
