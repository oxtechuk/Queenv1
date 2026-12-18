// الأقسام الرئيسية + القوائم الفرعية (الميجا منيو)
export const COLORS = {
  black: { name: 'أسود', hex: '#141414' },
  green: { name: 'زيتي', hex: '#1F3D33' },
  mocha: { name: 'موكا', hex: '#7A6650' },
  maroon: { name: 'عنابي', hex: '#6B1420' },
  beige: { name: 'بيج', hex: '#CDB89A' },
  navy: { name: 'كحلي', hex: '#1C2541' },
  grey: { name: 'رمادي', hex: '#6E6E6E' },
  cream: { name: 'كريمي', hex: '#EFE6D8' },
  plum: { name: 'برقوقي', hex: '#4A2338' },
};

export const SIZES = ['S', 'M', 'L', 'XL', 'XXL', '52', '54', '56', '58', '60'];

/** Size sent with a made-to-measure item; must match OrderItem::CUSTOM_SIZE on the API. */
export const CUSTOM_SIZE = 'مقاس مخصص';

export const CATEGORIES = [
  { slug: 'new', name: 'وصل حديثاً', color: 'green', desc: 'أحدث تصاميم كوين سهيلة، مصنوعة بحب وعناية بأدق التفاصيل.' },
  { slug: 'best-sellers', name: 'الأكثر مبيعاً', color: 'black', desc: 'القطع المفضلة لدى عميلاتنا.' },
  { slug: 'abayas', name: 'العباءات', color: 'mocha', desc: 'تشكيلة عبايات تجمع بين الأناقة الخليجية والراحة اليومية.' },
  { slug: 'embroidered', name: 'عبايات مطرزة', color: 'maroon', desc: 'تطريزات ذهبية يدوية تضيف لمسة ملكية لإطلالتك.' },
  { slug: 'open', name: 'عبايات مفتوحة', color: 'green', desc: 'قصّات مفتوحة عصرية تناسب كل المناسبات.' },
  { slug: 'occasions', name: 'عبايات مناسبات', color: 'plum', desc: 'للأعراس والأعياد والمناسبات الخاصة.' },
  { slug: 'daily', name: 'عبايات يومية', color: 'navy', desc: 'عملية ومريحة للدوام والطلعات اليومية.' },
  { slug: 'hijab', name: 'الطرح والشيلات', color: 'beige', desc: 'شيلات وطرح بخامات فاخرة وألوان متناسقة مع عباياتك.' },
  { slug: 'sets', name: 'الأطقم', color: 'grey', desc: 'أطقم متكاملة: عباية + شيلة + نقاب.' },
  { slug: 'sale', name: 'تخفيضات', color: 'maroon', desc: 'عروض لفترة محدودة على قطع مختارة.' },
];

export const MENU = [
  { label: 'وصل حديثاً', to: '/collections/new' },
  { label: 'الأكثر مبيعاً', to: '/collections/best-sellers' },
  {
    label: 'العباءات',
    to: '/collections/abayas',
    mega: [
      {
        title: 'حسب القصّة',
        links: [
          { label: 'عبايات مفتوحة', to: '/collections/open' },
          { label: 'عبايات مطرزة', to: '/collections/embroidered' },
          { label: 'كل العباءات', to: '/collections/abayas' },
        ],
      },
      {
        title: 'حسب المناسبة',
        links: [
          { label: 'عبايات يومية', to: '/collections/daily' },
          { label: 'عبايات مناسبات', to: '/collections/occasions' },
          { label: 'عبايات العيد', to: '/collections/occasions' },
        ],
      },
      {
        title: 'حسب الخامة',
        links: [
          { label: 'كريب', to: '/collections/abayas?fabric=كريب' },
          { label: 'ندى', to: '/collections/abayas?fabric=ندى' },
          { label: 'حرير', to: '/collections/abayas?fabric=حرير' },
          { label: 'شيفون', to: '/collections/abayas?fabric=شيفون' },
        ],
      },
    ],
  },
  { label: 'الطرح والشيلات', to: '/collections/hijab' },
  { label: 'الأطقم', to: '/collections/sets' },
  { label: 'تخفيضات', to: '/collections/sale', highlight: true },
  { label: 'قصتنا', to: '/about' },
];

export const ANNOUNCEMENTS = [
  'شحن ثابت لجميع إمارات الدولة بـ 20 د.إ',
  'خصم 10% باستخدام كود QUEEN10',
  'مقاسات متوفرة من S إلى XXL ومن 52 إلى 60 — راسلينا على الواتساب للمساعدة',
];
