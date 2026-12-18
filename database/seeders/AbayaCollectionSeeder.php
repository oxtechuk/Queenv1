<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Fabric;
use App\Models\Product;
use App\Models\Review;
use App\Models\ShippingCity;
use App\Models\Size;
use App\Services\ProductVariantGenerator;
use App\Services\StoreSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AbayaCollectionSeeder extends Seeder
{
    public const PHOTO_DIRECTORY = __DIR__.'/abaya-collection-photos';

    public const STORAGE_DIRECTORY = 'products/collection';

    /**
     * @return list<string>
     */
    public static function abayaSizes(): array
    {
        return ['S', 'M', 'L', 'XL', 'XXL', '52', '54', '56', '58', '60'];
    }

    /**
     * Create the abaya sizes that are missing and put all of them in display order.
     *
     * @return list<int>
     */
    public static function configureAbayaSizes(): array
    {
        $sizeIds = [];
        foreach (self::abayaSizes() as $index => $label) {
            $size = Size::query()->updateOrCreate(
                ['label' => $label],
                ['sort_order' => $index + 1]
            );
            $sizeIds[] = $size->id;
        }

        return $sizeIds;
    }

    /**
     * Give every abaya and set every abaya size in each color it is already sold in.
     *
     * Only missing color/size variants are created. Existing variants, stock, prices, images
     * and product details are never changed.
     *
     * @return int Number of variants created.
     */
    public static function attachAbayaSizesToProducts(int $stockPerNewVariant = 10): int
    {
        $sizeIds = self::configureAbayaSizes();
        $generator = app(ProductVariantGenerator::class);
        $created = 0;

        Product::query()
            ->whereIn('kind', ['abaya', 'set'])
            ->with('variants:id,product_id,color_id')
            ->each(function (Product $product) use ($generator, $sizeIds, $stockPerNewVariant, &$created): void {
                $colorIds = $product->variants->pluck('color_id')->unique()->values()->all();
                if ($colorIds === []) {
                    return;
                }

                $created += $generator->generate($product, $colorIds, $sizeIds, $stockPerNewVariant);
            });

        return $created;
    }

    /**
     * @return list<string>
     */
    public static function abayaCareAr(): array
    {
        return [
            'غسيل يدوي لطيف بماء بارد أو فاتر (لا يتجاوز 30 درجة مئوية)',
            'استخدام شامبو مخصص للعبايات والابتعاد تماماً عن المبيّضات والكلور',
            'عدم العصر بقوة أو استخدام المجفف الحراري (النشافة)',
            'تُعلّق على علاقة مبطنة وتُجفف في الظل بعيداً عن أشعة الشمس المباشرة',
            'كيّ بالبخار أو على درجة حرارة منخفضة من الجهة الداخلية للحفاظ على الخامة والتطريز',
        ];
    }

    /**
     * @return list<string>
     */
    public static function abayaCareEn(): array
    {
        return [
            'Gentle hand wash in cold or lukewarm water (max 30°C)',
            'Use mild abaya detergent; do not bleach or use chlorine',
            'Do not wring harshly or tumble dry',
            'Hang dry on a padded hanger in the shade away from direct sunlight',
            'Steam or iron inside out on low heat to protect fabric and embroidery',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function products(): array
    {
        return [
            [
                'code' => 'QS301',
                'slug' => 'burgundy-jacquard-abaya',
                'name_ar' => 'عباية عنابية جاكار بنقشة كلاسيكية',
                'name_en' => 'Burgundy Textured Jacquard Abaya',
                'description' => 'عباية مفتوحة أنيقة من قماش الجاكار العنابي الفاخر بنقشة ناعمة بارزة، مزينة بشريط حريري متناغم على الأطراف والأكمام، مع فستان داخلي وشيلة مطابقة.',
                'description_en' => 'Elegant open burgundy jacquard abaya with textured weave, tonal piping along the front and cuffs, matching inner dress and shayla.',
                'color' => 'maroon',
                'fabric' => 'كريب جاكار',
                'categories' => ['abayas', 'open', 'new', 'best-sellers', 'occasions'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'burgundy-1.jpg', 'type' => 'front'],
                    ['file' => 'burgundy-2.jpg', 'type' => 'other'],
                    ['file' => 'burgundy-3.jpg', 'type' => 'other'],
                    ['file' => 'burgundy-4.jpg', 'type' => 'detail'],
                    ['file' => 'burgundy-5.jpg', 'type' => 'back'],
                ],
            ],
            [
                'code' => 'QS302',
                'slug' => 'grey-gold-silk-abaya',
                'name_ar' => 'عباية رمادية حريرية بلمسة ذهبية',
                'name_en' => 'Grey & Gold Silk Jacquard Abaya',
                'description' => 'عباية راقية بلون رمادي لؤلؤي مزدانة بنقوش ذهبية ناعمة، مع زر أمامي مغلف وشيلة شيفون متناسقة تمنحك إطلالة مشرقة للمناسبات والاستقبال.',
                'description_en' => 'Pearl-grey silk jacquard abaya accented with metallic gold motifs, covered front button and matching chiffon shayla.',
                'color' => 'grey',
                'fabric' => 'حرير',
                'categories' => ['abayas', 'new', 'best-sellers', 'occasions'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'grey-gold-1.jpg', 'type' => 'front'],
                    ['file' => 'grey-gold-2.jpg', 'type' => 'other'],
                    ['file' => 'grey-gold-3.jpg', 'type' => 'other'],
                    ['file' => 'grey-gold-4.jpg', 'type' => 'detail'],
                ],
            ],
            [
                'code' => 'QS303',
                'slug' => 'mocha-floral-velvet-abaya',
                'name_ar' => 'عباية موكا مشجرة بحواف مخمل أسود',
                'name_en' => 'Mocha Floral Abaya with Black Velvet Trim',
                'description' => 'عباية دافئة بلون موكا ممزوج بنقشة زهور سوداء ناعمة، مع أساور وحواف أمامية من المخمل الأسود الفاخر وشيلة سوداء مطابقة.',
                'description_en' => 'Warm mocha floral abaya finished with plush black velvet cuffs and front trim, paired with a matching black shayla.',
                'color' => 'mocha',
                'fabric' => 'مخمل',
                'categories' => ['abayas', 'open', 'new', 'daily', 'best-sellers'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'mocha-velvet-1.jpg', 'type' => 'front'],
                    ['file' => 'mocha-velvet-2.jpg', 'type' => 'other'],
                    ['file' => 'mocha-velvet-3.jpg', 'type' => 'other'],
                    ['file' => 'mocha-velvet-4.jpg', 'type' => 'other'],
                    ['file' => 'mocha-velvet-5.jpg', 'type' => 'other'],
                    ['file' => 'mocha-velvet-6.jpg', 'type' => 'detail'],
                    ['file' => 'mocha-velvet-7.jpg', 'type' => 'back'],
                ],
            ],
            [
                'code' => 'QS304',
                'slug' => 'cream-lace-open-abaya',
                'name_ar' => 'عباية كريمية مطرزة بدانتيل مقصوص ليزر',
                'name_en' => 'Ivory Cream Lace-Trimmed Open Abaya',
                'description' => 'عباية مفتوحة بلون كريمي عاجي ناعم، مزينة بتطريز دانتيل مفرغ على الأكمام الواسعة والجوانب بلمسة أنثوية مثالية للأعياد والمناسبات.',
                'description_en' => 'Soft ivory cream open abaya adorned with scalloped cutwork lace embroidery along the wide sleeves and side panels.',
                'color' => 'cream',
                'fabric' => 'كريب',
                'categories' => ['abayas', 'open', 'embroidered', 'occasions', 'new'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'cream-lace-1.jpg', 'type' => 'front'],
                    ['file' => 'cream-lace-2.jpg', 'type' => 'other'],
                    ['file' => 'cream-lace-3.jpg', 'type' => 'other'],
                    ['file' => 'cream-lace-4.jpg', 'type' => 'other'],
                    ['file' => 'cream-lace-5.jpg', 'type' => 'detail'],
                ],
            ],
            [
                'code' => 'QS305',
                'slug' => 'mauve-gold-silk-abaya',
                'name_ar' => 'عباية موف حريرية بنقشة ذهبية',
                'name_en' => 'Mauve & Gold Silk Jacquard Abaya',
                'description' => 'عباية حريرية بلون موف هادئ ممزوج بنقشات ذهبية فاخرة، مع زر أمامي أنيق وشيلة شيفون بنفس الدرجة لإطلالة ناعمة.',
                'description_en' => 'Dusty mauve silk jacquard abaya with gold botanical detailing, covered button closure and matching chiffon shayla.',
                'color' => 'plum',
                'fabric' => 'حرير',
                'categories' => ['abayas', 'new', 'occasions'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'mauve-gold-1.jpg', 'type' => 'front'],
                ],
            ],
            [
                'code' => 'QS306',
                'slug' => 'black-velvet-floral-abaya',
                'name_ar' => 'عباية مخمل أسود وتول مشجر بتحديد أبيض',
                'name_en' => 'Black Velvet & Floral Organza Panel Abaya',
                'description' => 'عباية فاخرة تجمع بين المخمل الأسود وتول الزهور الناعم من الجانبين والخلف، مع تحديد أبيض رفيع يبرز جمال القصّة الواسعة.',
                'description_en' => 'Statement black velvet abaya featuring sheer floral organza panels and crisp white piping along the front and back seams.',
                'color' => 'black',
                'fabric' => 'مخمل',
                'categories' => ['abayas', 'open', 'embroidered', 'occasions', 'best-sellers'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'black-velvet-1.jpg', 'type' => 'front'],
                    ['file' => 'black-velvet-2.jpg', 'type' => 'other'],
                    ['file' => 'black-velvet-3.jpg', 'type' => 'other'],
                    ['file' => 'black-velvet-4.jpg', 'type' => 'other'],
                    ['file' => 'black-velvet-5.jpg', 'type' => 'back'],
                ],
            ],
            [
                'code' => 'QS307',
                'slug' => 'black-navy-beaded-abaya',
                'name_ar' => 'عباية سوداء فاخرة بتطريز ورود كحلي وخرز',
                'name_en' => 'Black Crepe Abaya with Navy Beaded Floral Back',
                'description' => 'عباية سوداء انسيابية من الكريب الناعم مع ظهر وجوانب من التول المطرز بورود كحلية بارزة وخرز لامع، لإطلالة سهرة ملكية.',
                'description_en' => 'Fluid black crepe abaya featuring a richly beaded navy floral tulle back and side panels for evening elegance.',
                'color' => 'black',
                'fabric' => 'تول',
                'categories' => ['abayas', 'embroidered', 'occasions', 'new', 'best-sellers'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'navy-beaded-1.jpg', 'type' => 'front'],
                    ['file' => 'navy-beaded-2.jpg', 'type' => 'detail'],
                    ['file' => 'navy-beaded-3.jpg', 'type' => 'other'],
                    ['file' => 'navy-beaded-4.jpg', 'type' => 'back'],
                    ['file' => 'navy-beaded-5.jpg', 'type' => 'other'],
                ],
            ],
            [
                'code' => 'QS308',
                'slug' => 'lilac-lace-open-abaya',
                'name_ar' => 'عباية ليلكي ناعمة بتفاصيل دانتيل أسود على الجوانب والأكمام',
                'name_en' => 'Lilac Grey Crepe Abaya with Black Lace Trim',
                'description' => 'عباية ليلكي فاتح من الكريب الانسيابي، مزينة بدانتيل أسود فاخر على الجوانب والأكمام والحافة السفلية مع شيلة متطابقة.',
                'description_en' => 'Soft lilac-grey crepe abaya framed with intricate black floral lace along the sides, cuffs, and hem, complete with a matching shayla.',
                'color' => 'lilac',
                'fabric' => 'كريب فاخر',
                'categories' => ['abayas', 'open', 'embroidered', 'new', 'occasions'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'lilac-lace-1.jpg', 'type' => 'front'],
                    ['file' => 'lilac-lace-2.jpg', 'type' => 'other'],
                    ['file' => 'lilac-lace-3.jpg', 'type' => 'detail'],
                ],
            ],
            [
                'code' => 'QS309',
                'slug' => 'black-multicolor-velvet-cuff-abaya',
                'name_ar' => 'عباية سوداء مفتوحة بأكمام مخمل عنابي ونقشة ملونة',
                'name_en' => 'Black Abaya with Printed Silk & Burgundy Velvet Cuffs',
                'description' => 'عباية سوداء عملية وأنيقة بتحديد مخملي عنابي ناعم وأكمام مطوية بقماش حريري مشجر، مثالية للإطلالات اليومية والمناسبات.',
                'description_en' => 'Classic black open abaya with burgundy velvet piping and fold-over cuffs accented in vibrant printed satin silk.',
                'color' => 'black',
                'fabric' => 'حرير ناعم',
                'categories' => ['abayas', 'open', 'daily', 'new', 'best-sellers'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'black-cuff-1.jpg', 'type' => 'front'],
                    ['file' => 'black-cuff-2.jpg', 'type' => 'detail'],
                    ['file' => 'black-cuff-3.jpg', 'type' => 'other'],
                    ['file' => 'black-cuff-4.jpg', 'type' => 'back'],
                ],
            ],
            [
                'code' => 'QS310',
                'slug' => 'smoky-jacquard-beaded-cuff-abaya',
                'name_ar' => 'عباية موكا جاكار فاخرة بتطريز خرز على الأكمام',
                'name_en' => 'Smoky Mocha Jacquard Abaya with Beaded Floral Cuffs',
                'description' => 'عباية من الجاكار الدخاني الفاخر بقصة واسعة مريحة وياقة مخملية سوداء، تتألق بأساور مطرزة بالورود والخرز اليدوي.',
                'description_en' => 'Flowing smoky mocha jacquard abaya finished with a black lapel collar and hand-beaded floral embroidered cuffs.',
                'color' => 'mocha',
                'fabric' => 'كريب جاكار',
                'categories' => ['abayas', 'embroidered', 'occasions', 'new'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'smoky-jacquard-1.jpg', 'type' => 'front'],
                    ['file' => 'smoky-jacquard-2.jpg', 'type' => 'back'],
                ],
            ],
            [
                'code' => 'QS311',
                'slug' => 'black-floral-jacquard-lace-abaya',
                'name_ar' => 'عباية جاكار أسود مزينة بدانتيل مطرز ملون',
                'name_en' => 'Black Textured Jacquard Abaya with Embroidered Floral Lace',
                'description' => 'عباية سوداء من الجاكار البارز بنقشة زهور داكنة، محاطة بشريط دانتيل مطرز بألوان هادئة وخرز ناعم على الصدر والأكمام.',
                'description_en' => 'Textured black botanical jacquard abaya embellished along the open front and cuffs with vibrant floral lace embroidery.',
                'color' => 'black',
                'fabric' => 'كريب جاكار',
                'categories' => ['abayas', 'open', 'embroidered', 'occasions', 'new', 'best-sellers'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'black-floral-1.jpg', 'type' => 'front'],
                    ['file' => 'black-floral-2.jpg', 'type' => 'other'],
                    ['file' => 'black-floral-3.jpg', 'type' => 'detail'],
                    ['file' => 'black-floral-4.jpg', 'type' => 'other'],
                ],
            ],
            [
                'code' => 'QS312',
                'slug' => 'navy-black-panelled-crepe-abaya',
                'name_ar' => 'عباية كحلي وأسود كلاسيكية بياقة بليزر',
                'name_en' => 'Two-Tone Navy & Black Panelled Crepe Abaya',
                'description' => 'عباية عصرية بلونين كحلي وأسود متداخلين طولياً بقصة مرتبة وياقة بليزر أنيقة تناسب الدوام والمشاوير اليومية.',
                'description_en' => 'Tailored two-tone crepe abaya combining deep navy and black vertical panels with a structured shawl lapel.',
                'color' => 'navy',
                'fabric' => 'كريب فاخر',
                'categories' => ['abayas', 'daily', 'new', 'best-sellers'],
                'has_trim' => false,
                'is_new' => true,
                'images' => [
                    ['file' => 'navy-panel-1.jpg', 'type' => 'front'],
                    ['file' => 'navy-panel-2.jpg', 'type' => 'detail'],
                    ['file' => 'navy-panel-3.jpg', 'type' => 'other'],
                    ['file' => 'navy-panel-4.jpg', 'type' => 'other'],
                ],
            ],
            [
                'code' => 'QS313',
                'slug' => 'camel-navy-trench-abaya',
                'name_ar' => 'عباية كمل بقصة ترنش وأزرار مع تحديد كحلي',
                'name_en' => 'Camel Trench-Style Abaya with Navy Lapel Trim',
                'description' => 'عباية كمل أنيقة مستوحاة من قصة البليزر والترنش، مزينة بياقة وأطراف أكمام كحلي وثلاثة أزرار أمامية وتفصيل حرف V من الخلف.',
                'description_en' => 'Structured camel crepe trench-style abaya featuring contrast navy lapel trim, covered front buttons, pocket flaps, and a V-accent back.',
                'color' => 'camel',
                'fabric' => 'كريب فاخر',
                'categories' => ['abayas', 'daily', 'open', 'new', 'best-sellers'],
                'has_trim' => true,
                'is_new' => true,
                'images' => [
                    ['file' => 'camel-trench-1.jpg', 'type' => 'front'],
                    ['file' => 'camel-trench-2.jpg', 'type' => 'detail'],
                    ['file' => 'camel-trench-3.jpg', 'type' => 'other'],
                    ['file' => 'camel-trench-4.jpg', 'type' => 'other'],
                    ['file' => 'camel-trench-5.jpg', 'type' => 'other'],
                    ['file' => 'camel-trench-6.jpg', 'type' => 'back'],
                    ['file' => 'camel-trench-7.jpg', 'type' => 'other'],
                ],
            ],
        ];
    }

    public function run(ProductVariantGenerator $variants): void
    {
        DB::transaction(function () use ($variants): void {
            $colors = [
                'black' => ['name_ar' => 'أسود', 'name_en' => 'Black', 'hex' => '#141414'],
                'maroon' => ['name_ar' => 'عنابي', 'name_en' => 'Burgundy', 'hex' => '#6B1420'],
                'mocha' => ['name_ar' => 'موكا', 'name_en' => 'Mocha', 'hex' => '#7A6650'],
                'grey' => ['name_ar' => 'رمادي', 'name_en' => 'Grey', 'hex' => '#6E6E6E'],
                'cream' => ['name_ar' => 'كريمي', 'name_en' => 'Cream', 'hex' => '#EFE6D8'],
                'plum' => ['name_ar' => 'موف', 'name_en' => 'Mauve', 'hex' => '#7D5B6E'],
                'navy' => ['name_ar' => 'كحلي', 'name_en' => 'Navy', 'hex' => '#1C2541'],
                'camel' => ['name_ar' => 'كمل', 'name_en' => 'Camel', 'hex' => '#9B7653'],
                'lilac' => ['name_ar' => 'ليلكي', 'name_en' => 'Lilac Grey', 'hex' => '#A89DA4'],
            ];

            $colorMap = [];
            foreach ($colors as $key => $c) {
                $colorMap[$key] = Color::query()->updateOrCreate(
                    ['key' => $key],
                    [...$c, 'sort_order' => (int) (Color::query()->where('key', $key)->value('sort_order') ?: Color::query()->max('sort_order') + 1)]
                );
            }

            $categories = [
                'new' => ['name_ar' => 'وصل حديثاً', 'name_en' => 'New In', 'color_key' => 'maroon', 'image' => 'mint-pearl-batwing-abaya.webp'],
                'best-sellers' => ['name_ar' => 'الأكثر مبيعاً', 'name_en' => 'Best Sellers', 'color_key' => 'black', 'image' => 'umbrella-pocket-abaya.webp'],
                'abayas' => ['name_ar' => 'العباءات', 'name_en' => 'Abayas', 'color_key' => 'mocha', 'image' => 'beige-pearl-open-abaya.webp'],
                'embroidered' => ['name_ar' => 'عبايات مطرزة', 'name_en' => 'Embroidered Abayas', 'color_key' => 'cream', 'image' => 'burgundy-rose-embroidered-abaya.webp'],
                'open' => ['name_ar' => 'عبايات مفتوحة', 'name_en' => 'Open Abayas', 'color_key' => 'plum', 'image' => 'sage-zoom-tie-abaya.webp'],
                'occasions' => ['name_ar' => 'عبايات مناسبات', 'name_en' => 'Occasion Abayas', 'color_key' => 'maroon', 'image' => 'crystal-evening-gown.webp'],
                'daily' => ['name_ar' => 'عبايات يومية', 'name_en' => 'Everyday Abayas', 'color_key' => 'grey', 'image' => 'navy-turtleneck-abaya.webp'],
                'hijab' => ['name_ar' => 'الطرح والشيلات', 'name_en' => 'Hijabs & Shawls', 'color_key' => 'black', 'image' => 'double-chiffon-khimar.webp'],
                'sets' => ['name_ar' => 'الأطقم', 'name_en' => 'Sets', 'color_key' => 'maroon', 'image' => 'satin-crystal-kaftan-set.webp'],
                'sale' => ['name_ar' => 'تخفيضات', 'name_en' => 'Sale', 'color_key' => 'black', 'image' => 'red-petals-tulle-abaya.webp'],
            ];

            foreach ($categories as $slug => $cat) {
                $storagePath = CatalogPhotosSeeder::STORAGE_DIRECTORY.'/'.$cat['image'];
                $sourcePath = CatalogPhotosSeeder::PHOTO_DIRECTORY.'/'.$cat['image'];
                if (is_file($sourcePath) && ! Storage::disk('public')->exists($storagePath)) {
                    Storage::disk('public')->put($storagePath, (string) file_get_contents($sourcePath));
                }

                $category = Category::query()->firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name_ar' => $cat['name_ar'],
                        'name_en' => $cat['name_en'],
                        'color_key' => $cat['color_key'],
                        'image' => $storagePath,
                        'sort_order' => (int) Category::query()->max('sort_order') + 1,
                        'show_in_menu' => true,
                        'is_active' => true,
                    ]
                );

                if (
                    ! $category->image
                    || $category->image === 'categories/'.$slug.'.webp'
                    || str_starts_with($category->image, self::STORAGE_DIRECTORY.'/')
                    || ! Storage::disk('public')->exists($category->image)
                ) {
                    $category->update(['image' => $storagePath]);
                }
            }

            // Do not delete or overwrite existing products edited in production; only seed missing products.
            // Configure abaya sizes S to XXL and 52 to 60.
            $sizeIds = self::configureAbayaSizes();
            Size::query()
                ->whereNotIn('label', self::abayaSizes())
                ->whereDoesntHave('variants')
                ->delete();

            $careAr = self::abayaCareAr();
            $careEn = self::abayaCareEn();

            foreach (self::products() as $idx => $data) {
                if (Product::withTrashed()->where('code', $data['code'])->exists()) {
                    continue;
                }

                $fabric = Fabric::query()->firstOrCreate(['name_ar' => $data['fabric']]);
                $color = $colorMap[$data['color']];

                $product = Product::query()->create([
                    'code' => $data['code'],
                    'slug' => $data['slug'],
                    'name_ar' => $data['name_ar'],
                    'name_en' => $data['name_en'],
                    'description' => $data['description'],
                    'description_en' => $data['description_en'],
                    'care' => $careAr,
                    'care_en' => $careEn,
                    'kind' => 'abaya',
                    'fabric_id' => $fabric->id,
                    'price' => 500,
                    'compare_at_price' => null,
                    'sale_price' => null,
                    'sale_starts_at' => null,
                    'sale_ends_at' => null,
                    'has_trim' => $data['has_trim'],
                    'is_new' => $data['is_new'],
                    'featured_order' => $idx + 1,
                    'status' => 'active',
                ]);

                $product->categories()->sync(
                    Category::query()->whereIn('slug', $data['categories'])->pluck('id')
                );

                $variants->generate($product, [$color->id], $sizeIds, 10);

                foreach ($data['images'] as $sort => $img) {
                    $storagePath = self::STORAGE_DIRECTORY.'/'.$img['file'];
                    $sourcePath = self::PHOTO_DIRECTORY.'/'.$img['file'];
                    if (is_file($sourcePath) && ! Storage::disk('public')->exists($storagePath)) {
                        Storage::disk('public')->put($storagePath, (string) file_get_contents($sourcePath));
                    }

                    $product->images()->create([
                        'path' => $storagePath,
                        'color_id' => $color->id,
                        'type' => $img['type'],
                        'alt' => $data['name_ar'],
                        'sort_order' => $sort,
                    ]);
                }
            }

            // 10% discount coupon: QUEEN10 (no minimum subtotal so it applies cleanly to all orders).
            Coupon::query()->updateOrCreate(
                ['code' => 'QUEEN10'],
                [
                    'type' => 'percent',
                    'value' => 10,
                    'min_subtotal' => null,
                    'max_discount' => null,
                    'max_uses' => null,
                    'per_customer_limit' => null,
                    'first_order_only' => false,
                    'applies_to' => 'all',
                    'starts_at' => null,
                    'ends_at' => null,
                    'is_active' => true,
                ]
            );

            // UAE daily shipping (35 AED, 50 AED Western Region & remote Al Ain) + GCC Land/Air shipping.
            foreach (ShippingCity::allDefaults() as $city) {
                ShippingCity::query()->updateOrCreate(
                    ['name_ar' => $city['name_ar']],
                    [...$city, 'is_active' => true]
                );
            }

            StoreSettings::save([
                'currency' => 'د.إ',
                'defaultShippingRate' => 35,
                'freeShippingOver' => 0,
                'whatsapp' => '971506130103',
                'phone' => '+971 50 613 0103',
                'social' => array_replace(StoreSettings::get()['social'] ?? [], [
                    'instagram' => 'https://www.instagram.com/queen99991114',
                ]),
                'announcements' => [
                    'توصيل يومي داخل الإمارات بـ 35 د.إ (50 د.إ للمنطقة الغربية وبعيدة العين)',
                    'شحن لدول الخليج من الباب للباب: بري 75 د.إ (5-7 أيام) · جوي 90 د.إ (3-5 أيام)',
                    'خصم 10% على جميع العبايات بكود QUEEN10',
                ],
                'paymentMethods' => StoreSettings::PAYMENT_METHODS,
            ]);

            $reviewsData = [
                [
                    'code' => 'QS301',
                    'name' => 'ميرة المنصوري',
                    'city' => 'دبي',
                    'rating' => 5,
                    'date' => '2026-12-10',
                    'body' => 'العباية العنابية على الطبيعة أفخم من الصور بكثير، قماش الجاكار ثقيل وراقي ومقاس 54 طلع مضبوط بالملّي.',
                ],
                [
                    'code' => 'QS302',
                    'name' => 'علياء الشامسي',
                    'city' => 'أبوظبي',
                    'rating' => 5,
                    'date' => '2026-12-11',
                    'body' => 'اللون الرمادي مع اللمسة الذهبية يجنن في المناسبات والاستقبال، والخامة ناعمة جداً وما تتكرمش.',
                ],
                [
                    'code' => 'QS303',
                    'name' => 'شمة المهيري',
                    'city' => 'الشارقة',
                    'rating' => 5,
                    'date' => '2026-12-12',
                    'body' => 'حواف المخمل الأسود مع البني المشجر عطت العباية فخامة مو طبيعية، والشحن وصلني ثاني يوم بـ 20 درهم بس.',
                ],
                [
                    'code' => 'QS304',
                    'name' => 'حصة الكعبي',
                    'city' => 'العين',
                    'rating' => 5,
                    'date' => '2026-12-12',
                    'body' => 'الكريمي بالدانتيل المقصوص ليزر خيالي! لبستها في جمعة الأهل والكل سألني من وين، أكيد مو آخر طلب.',
                ],
                [
                    'code' => 'QS305',
                    'name' => 'موزة النعيمي',
                    'city' => 'عجمان',
                    'rating' => 4,
                    'date' => '2026-12-13',
                    'body' => 'لونها الموف هادي وذرب جداً وخامة الحرير باردة ومريحة في اللبس، التغليف وصل مرتب وأنيق.',
                ],
                [
                    'code' => 'QS306',
                    'name' => 'روضة القاسمي',
                    'city' => 'رأس الخيمة',
                    'rating' => 5,
                    'date' => '2026-12-14',
                    'body' => 'المخمل الأسود مع التول والتحديد الأبيض قصتها تجنن وتطوّل الجسم، والخامة والتفصيل يستاهلون كل درهم.',
                ],
                [
                    'code' => 'QS307',
                    'name' => 'لطيفة الظاهري',
                    'city' => 'الفجيرة',
                    'rating' => 5,
                    'date' => '2026-12-14',
                    'body' => 'تطريز الورود الكحلي والخرز من الخلف فخم جداً ومرتب، أخذت مقاس 56 وجاني الطول مثالي.',
                ],
                [
                    'code' => 'QS301',
                    'name' => 'ندى السويدي',
                    'city' => 'دبي',
                    'rating' => 5,
                    'date' => '2026-12-15',
                    'body' => 'طلبت ثلاث عبايات واستخدمت كود QUEEN10، الجودة ممتازة والتوصيل سريع وخدمة العملاء راقية.',
                ],
            ];

            foreach ($reviewsData as $r) {
                $product = Product::query()->where('code', $r['code'])->first();
                if (! $product) {
                    continue;
                }

                Review::query()->updateOrCreate(
                    ['product_id' => $product->id, 'name' => $r['name']],
                    [
                        'city' => $r['city'],
                        'rating' => $r['rating'],
                        'body' => $r['body'],
                        'is_approved' => true,
                        'created_at' => $r['date'].' 14:00:00',
                        'updated_at' => $r['date'].' 14:00:00',
                    ]
                );
            }
        });
    }
}
