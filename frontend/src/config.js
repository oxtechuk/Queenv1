export const STORE = {
  name: 'كوين سهيلة',
  nameEn: 'QUEEN SOUHAILA',
  tagline: 'ABAYA',
  currency: 'د.إ',
  currencyCode: 'AED',
  freeShippingOver: 0,
  defaultShippingRate: 20,
  whatsapp: '971500000000',
  email: 'info@queensouhaila.com',
  phone: '+971 50 000 0000',
};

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
