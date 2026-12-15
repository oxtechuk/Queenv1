import { COLORS, SIZES } from './categories';

const c = (...keys) => keys.map((k) => ({ key: k, ...COLORS[k] }));

const CARE = [
  'غسيل يدوي أو غسيل آلي على وضع ناعم بماء بارد',
  'لا تستخدمي المبيض',
  'كيّ على حرارة منخفضة من الداخل',
  'يُنشر في الظل للحفاظ على اللون',
];

// بيانات تجريبية — تُستبدل لاحقاً بالـ API
export const PRODUCTS = [
  {
    id: 1, code: 'QS101', slug: 'abaya-zain-embroidered',
    name: 'عباية زين المطرزة بأكمام ذهبية',
    categories: ['abayas', 'embroidered', 'occasions', 'best-sellers'],
    fabric: 'كريب', price: 389, compareAt: 520, colors: c('green', 'black', 'maroon'),
    trim: true, rating: 4.9, reviews: 214, isNew: false, stock: 12,
    description: 'عباية مفتوحة من الكريب الفاخر بتطريز ذهبي على الأكمام وحواف مزينة بشريط ذهبي رفيع. قصّة واسعة تمنحك الراحة والانسيابية.',
  },
  {
    id: 2, code: 'QS102', slug: 'abaya-tala-classic',
    name: 'عباية طلّة الكلاسيكية بقصّة المظلة',
    categories: ['abayas', 'daily', 'best-sellers'],
    fabric: 'ندى', price: 249, compareAt: 320, colors: c('black', 'mocha', 'navy', 'grey'),
    trim: false, rating: 4.8, reviews: 532, isNew: false, stock: 40,
    description: 'عباية أساسية من قماش الندى الياباني، خفيفة ولا تتجعد. مثالية للاستخدام اليومي والدوام.',
  },
  {
    id: 3, code: 'QS103', slug: 'abaya-mocha-cape',
    name: 'عباية موكا بياقة كاب',
    categories: ['abayas', 'new', 'daily'],
    fabric: 'كريب', price: 299, compareAt: null, colors: c('mocha', 'beige', 'black'),
    trim: false, rating: 4.7, reviews: 87, isNew: true, stock: 18,
    description: 'عباية بياقة كاب أنيقة على الكتفين بلون مختلف، تضيف لمسة عصرية لإطلالتك.',
  },
  {
    id: 4, code: 'QS104', slug: 'abaya-royal-silk',
    name: 'عباية الملكة الحرير بشريط فضي',
    categories: ['abayas', 'occasions', 'new'],
    fabric: 'حرير', price: 459, compareAt: null, colors: c('black', 'navy'),
    trim: true, rating: 5, reviews: 41, isNew: true, stock: 6,
    description: 'عباية سوداء من الحرير الطبيعي مع شريط مزخرف على الأطراف والأكمام، مع حقيبة هدية مميزة.',
  },
  {
    id: 5, code: 'QS105', slug: 'abaya-open-velvet',
    name: 'عباية مفتوحة مخمل بحواف ذهبية',
    categories: ['abayas', 'open', 'occasions', 'new'],
    fabric: 'مخمل', price: 549, compareAt: 690, colors: c('maroon', 'green', 'plum'),
    trim: true, rating: 4.9, reviews: 63, isNew: true, stock: 4,
    description: 'مخمل ناعم بلون عنابي ملكي مع حواف ذهبية، القطعة الأمثل لأمسيات الشتاء والمناسبات.',
  },
  {
    id: 6, code: 'QS106', slug: 'abaya-daily-pockets',
    name: 'عباية يومية بجيوب جانبية',
    categories: ['abayas', 'daily', 'best-sellers'],
    fabric: 'ندى', price: 199, compareAt: 260, colors: c('black', 'grey', 'navy', 'mocha', 'green'),
    trim: false, rating: 4.6, reviews: 389, isNew: false, stock: 55,
    description: 'عباية عملية بجيوب جانبية مخفية، خامة متينة وسهلة العناية.',
  },
  {
    id: 7, code: 'QS107', slug: 'abaya-pleated-sleeves',
    name: 'عباية بأكمام كسرات مطرزة',
    categories: ['abayas', 'embroidered', 'best-sellers'],
    fabric: 'كريب', price: 359, compareAt: null, colors: c('black', 'beige'),
    trim: true, rating: 4.8, reviews: 176, isNew: false, stock: 15,
    description: 'أكمام واسعة بكسرات وتطريز ذهبي ناعم وذيل مزين بنفس التطريز.',
  },
  {
    id: 8, code: 'QS108', slug: 'abaya-chiffon-layer',
    name: 'عباية شيفون بطبقتين',
    categories: ['abayas', 'occasions'],
    fabric: 'شيفون', price: 329, compareAt: 410, colors: c('black', 'plum', 'navy'),
    trim: false, rating: 4.5, reviews: 58, isNew: false, stock: 9,
    description: 'طبقتين من الشيفون الخفيف لإطلالة انسيابية ناعمة.',
  },
  {
    id: 9, code: 'QS109', slug: 'abaya-bisht-gold',
    name: 'عباية بشت بتطريز ذهبي',
    categories: ['abayas', 'open', 'embroidered', 'occasions'],
    fabric: 'كريب', price: 499, compareAt: null, colors: c('cream', 'black', 'mocha'),
    trim: true, rating: 4.9, reviews: 92, isNew: true, stock: 7,
    description: 'قصّة البشت الخليجي مع تطريز ذهبي يدوي على الأطراف.',
  },
  {
    id: 10, code: 'QS110', slug: 'abaya-zoom-basic',
    name: 'عباية زوم الأساسية',
    categories: ['abayas', 'daily', 'sale'],
    fabric: 'زوم', price: 149, compareAt: 229, colors: c('black', 'grey'),
    trim: false, rating: 4.4, reviews: 610, isNew: false, stock: 80,
    description: 'عباية أساسية بسعر مميز، لا غنى عنها في خزانتك.',
  },
  {
    id: 11, code: 'QS111', slug: 'abaya-eid-olive',
    name: 'عباية العيد الزيتية بأكمام مطرزة',
    categories: ['abayas', 'embroidered', 'occasions', 'sale'],
    fabric: 'كريب', price: 299, compareAt: 450, colors: c('green', 'maroon'),
    trim: true, rating: 4.8, reviews: 133, isNew: false, stock: 3,
    description: 'لون زيتي ملكي مع تطريز أوراق ذهبية على الأكمام.',
  },
  {
    id: 12, code: 'QS112', slug: 'abaya-kimono',
    name: 'عباية كيمونو بحزام',
    categories: ['abayas', 'open', 'sale'],
    fabric: 'لينن', price: 219, compareAt: 330, colors: c('beige', 'mocha', 'black'),
    trim: false, rating: 4.6, reviews: 77, isNew: false, stock: 20,
    description: 'قصّة كيمونو مفتوحة مع حزام قابل للإزالة.',
  },
  {
    id: 13, code: 'QSH01', slug: 'shayla-crepe-premium',
    name: 'شيلة كريب فاخرة',
    categories: ['hijab', 'best-sellers'], kind: 'hijab',
    fabric: 'كريب', price: 59, compareAt: 79, colors: c('black', 'beige', 'mocha', 'green', 'maroon', 'navy'),
    trim: false, rating: 4.8, reviews: 920, isNew: false, stock: 200, sizes: ['مقاس واحد'],
    description: 'شيلة كريب لا تنزلق، مقاس 180×70 سم.',
  },
  {
    id: 14, code: 'QSH02', slug: 'shayla-chiffon',
    name: 'طرحة شيفون ناعمة',
    categories: ['hijab', 'new'], kind: 'hijab',
    fabric: 'شيفون', price: 45, compareAt: null, colors: c('black', 'cream', 'plum', 'grey'),
    trim: false, rating: 4.7, reviews: 210, isNew: true, stock: 150, sizes: ['مقاس واحد'],
    description: 'طرحة شيفون خفيفة مثالية للصيف.',
  },
  {
    id: 15, code: 'QSS01', slug: 'set-abaya-shayla-niqab',
    name: 'طقم عباية + شيلة + نقاب',
    categories: ['sets', 'best-sellers'],
    fabric: 'ندى', price: 329, compareAt: 420, colors: c('black', 'navy'),
    trim: false, rating: 4.9, reviews: 301, isNew: false, stock: 25,
    description: 'طقم متكامل بخامة الندى: عباية وشيلة ونقاب بنفس اللون.',
  },
  {
    id: 16, code: 'QSS02', slug: 'set-embroidered-gift',
    name: 'طقم الهدية المطرز مع الحقيبة',
    categories: ['sets', 'embroidered', 'new'],
    fabric: 'كريب', price: 579, compareAt: null, colors: c('black', 'green'),
    trim: true, rating: 5, reviews: 28, isNew: true, stock: 5,
    description: 'عباية مطرزة مع شيلة مطابقة في علبة هدية فاخرة بشعار كوين سهيلة.',
  },
].map((p) => ({ sizes: SIZES, care: CARE, ...p }));

export const REVIEWS = [
  { name: 'نورة العتيبي', city: 'الرياض', rating: 5, date: '2026-11-12', product: 'عباية زين المطرزة', text: 'الخامة فخمة والتطريز أجمل من الصور، والتوصيل كان سريع جداً. أكيد بطلب مرة ثانية.' },
  { name: 'ريم الشمري', city: 'جدة', rating: 5, date: '2026-11-02', product: 'عباية طلّة الكلاسيكية', text: 'المقاس مضبوط والقماش ما يتجعد أبد، صارت عبايتي اليومية.' },
  { name: 'منى القحطاني', city: 'الدمام', rating: 4, date: '2026-10-28', product: 'شيلة كريب فاخرة', text: 'لون الشيلة مطابق للعباية بالضبط، والتغليف راقي.' },
  { name: 'سارة الدوسري', city: 'الكويت', rating: 5, date: '2026-10-20', product: 'عباية مفتوحة مخمل', text: 'لبستها في عرس أختي والكل سأل عنها! يا زين هالطلة فعلاً.' },
];
