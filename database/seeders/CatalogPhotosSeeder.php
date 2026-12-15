<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Color;
use App\Models\Fabric;
use App\Models\Product;
use App\Models\Size;
use App\Services\ProductVariantGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Temporary catalogue built from placeholder photos in database/seeders/catalog-photos.
 *
 * Every product is created as a DRAFT so it never reaches customers until it is
 * reviewed and published from the admin panel. Re-running only adds what is
 * missing: existing products (and any edits made to them in the panel, or their
 * published status) and categories that already have an image are left alone.
 */
class CatalogPhotosSeeder extends Seeder
{
    public const PHOTO_DIRECTORY = __DIR__.'/catalog-photos';

    public const STORAGE_DIRECTORY = 'products/catalog';

    public const STOCK_PER_SIZE = 5;

    /**
     * Colours used by these products that the demo palette does not have yet.
     *
     * @var array<string, array{name_ar: string, name_en: string, hex: string}>
     */
    protected const COLORS = [
        'black' => ['name_ar' => 'أسود', 'name_en' => 'Black', 'hex' => '#141414'],
        'green' => ['name_ar' => 'زيتي', 'name_en' => 'Deep Green', 'hex' => '#1F3D33'],
        'beige' => ['name_ar' => 'بيج', 'name_en' => 'Beige', 'hex' => '#CDB89A'],
        'navy' => ['name_ar' => 'كحلي', 'name_en' => 'Navy', 'hex' => '#1C2541'],
        'grey' => ['name_ar' => 'رمادي', 'name_en' => 'Grey', 'hex' => '#6E6E6E'],
        'plum' => ['name_ar' => 'برقوقي', 'name_en' => 'Plum', 'hex' => '#4A2338'],
        'mint' => ['name_ar' => 'نعناعي', 'name_en' => 'Mint', 'hex' => '#8FB2AA'],
        'sage' => ['name_ar' => 'أخضر مريمي', 'name_en' => 'Sage', 'hex' => '#9DB2A2'],
        'olive' => ['name_ar' => 'زيتوني', 'name_en' => 'Olive', 'hex' => '#5B6431'],
        'white' => ['name_ar' => 'أبيض', 'name_en' => 'White', 'hex' => '#F8F6F1'],
    ];

    /**
     * Categories these products use; created only when missing.
     *
     * @var array<string, array{name_ar: string, name_en: string}>
     */
    protected const CATEGORIES = [
        'new' => ['name_ar' => 'وصل حديثاً', 'name_en' => 'New In'],
        'best-sellers' => ['name_ar' => 'الأكثر مبيعاً', 'name_en' => 'Best Sellers'],
        'abayas' => ['name_ar' => 'العباءات', 'name_en' => 'Abayas'],
        'embroidered' => ['name_ar' => 'عبايات مطرزة', 'name_en' => 'Embroidered Abayas'],
        'open' => ['name_ar' => 'عبايات مفتوحة', 'name_en' => 'Open Abayas'],
        'occasions' => ['name_ar' => 'عبايات مناسبات', 'name_en' => 'Occasion Abayas'],
        'daily' => ['name_ar' => 'عبايات يومية', 'name_en' => 'Everyday Abayas'],
        'hijab' => ['name_ar' => 'الطرح والشيلات', 'name_en' => 'Hijabs & Shawls'],
        'sets' => ['name_ar' => 'الأطقم', 'name_en' => 'Sets'],
        'sale' => ['name_ar' => 'تخفيضات', 'name_en' => 'Sale'],
    ];

    /**
     * The product photo used as each category's image (only when it has none yet).
     *
     * @var array<string, string>
     */
    public const CATEGORY_IMAGES = [
        'new' => 'mint-pearl-batwing-abaya',
        'best-sellers' => 'umbrella-pocket-abaya',
        'abayas' => 'beige-pearl-open-abaya',
        'embroidered' => 'burgundy-rose-embroidered-abaya',
        'open' => 'sage-zoom-tie-abaya',
        'occasions' => 'crystal-evening-gown',
        'daily' => 'navy-turtleneck-abaya',
        'hijab' => 'double-chiffon-khimar',
        'sets' => 'satin-crystal-kaftan-set',
        'sale' => 'red-petals-tulle-abaya',
    ];

    /**
     * @var list<string>
     */
    protected const SIZES = ['S', 'M', 'L', 'XL', '2XL', '3XL', 'مقاس واحد'];

    /**
     * @return list<array{photo: string, code: string, name_ar: string, name_en: string, description: string, description_en: string, kind: string, color: string, fabric: string, categories: list<string>, price: int, has_trim?: bool, is_new?: bool}>
     */
    public static function products(): array
    {
        return [
            [
                'photo' => 'mint-pearl-batwing-abaya', 'code' => 'QS201',
                'name_ar' => 'عباية لؤلؤة النعناع بأكمام منسدلة', 'name_en' => 'Mint Pearl Floral Batwing Abaya',
                'description' => 'عباية بلون النعناع الهادئ من الشيفون المنسدل، مطرزة بزهور بارزة وحبات لؤلؤ مع ياقة مزينة، وأكمام خفاش واسعة تمنحك حضوراً ناعماً في المناسبات.',
                'description_en' => 'Flowing mint chiffon abaya with raised floral embroidery, pearl details, an embellished neckline and wide draped batwing sleeves.',
                'kind' => 'abaya', 'color' => 'mint', 'fabric' => 'شيفون', 'categories' => ['abayas', 'embroidered', 'occasions', 'new'],
                'price' => 649, 'has_trim' => true, 'is_new' => true,
            ],
            [
                'photo' => 'olive-branch-linen-set', 'code' => 'QS202',
                'name_ar' => 'طقم غصن الزيتون المطرز من اللينن', 'name_en' => 'Olive Branch Embroidered Linen Set',
                'description' => 'طقم من اللينن بلون زيتوني دافئ: عباية بتطريز أغصان وزهور بيضاء على الأكمام، مع حزام مطابق وطرحة مطرزة.',
                'description_en' => 'Warm olive linen set: an abaya with white branch-and-blossom embroidery on the sleeves, a matching belt and an embroidered shawl.',
                'kind' => 'set', 'color' => 'olive', 'fabric' => 'لينن', 'categories' => ['sets', 'embroidered', 'abayas', 'new'],
                'price' => 459, 'has_trim' => true, 'is_new' => true,
            ],
            [
                'photo' => 'beige-pearl-open-abaya', 'code' => 'QS203',
                'name_ar' => 'عباية بيج مفتوحة بحبات اللؤلؤ', 'name_en' => 'Beige Pearl-Trimmed Open Abaya',
                'description' => 'عباية مفتوحة بلون البيج مزينة بخط من حبات اللؤلؤ على الأطراف وزهور صغيرة على الأكمام الواسعة، مع حزام للخصر.',
                'description_en' => 'Open beige abaya edged with a line of pearls, small blossoms on the wide sleeves and a waist tie.',
                'kind' => 'abaya', 'color' => 'beige', 'fabric' => 'كريب', 'categories' => ['abayas', 'open', 'occasions'],
                'price' => 399, 'has_trim' => true,
            ],
            [
                'photo' => 'satin-niqab-khimar-set', 'code' => 'QS204',
                'name_ar' => 'طقم عباية ساتان مع خمار ونقاب', 'name_en' => 'Satin Abaya Set with Khimar & Niqab',
                'description' => 'طقم متكامل من الساتان الأسود: عباية بأكمام منفوخة وجيوب جانبية، مع خمار طويل ونقاب مطابق.',
                'description_en' => 'Complete black satin set: an abaya with gathered sleeves and side pockets, a long khimar and a matching niqab.',
                'kind' => 'set', 'color' => 'black', 'fabric' => 'ساتان', 'categories' => ['sets', 'abayas'],
                'price' => 429,
            ],
            [
                'photo' => 'casual-hoodie-abaya', 'code' => 'QS205',
                'name_ar' => 'عباية هودي كاجوال بجيب أمامي', 'name_en' => 'Casual Hoodie Abaya Dress',
                'description' => 'عباية قطعة واحدة بتصميم هودي رياضي وتنورة واسعة، مع جيب أمامي وغطاء رأس. مريحة للطلعات اليومية.',
                'description_en' => 'One-piece hoodie-style abaya with a full skirt, front pocket and hood, made for relaxed everyday outings.',
                'kind' => 'abaya', 'color' => 'black', 'fabric' => 'قطن', 'categories' => ['abayas', 'daily', 'new'],
                'price' => 279, 'is_new' => true,
            ],
            [
                'photo' => 'umbrella-pocket-abaya', 'code' => 'QS206',
                'name_ar' => 'عباية المظلة الأساسية بجيوب', 'name_en' => 'Essential Umbrella-Cut Pocket Abaya',
                'description' => 'عباية بقصّة المظلة الواسعة من قماش الندى المطفي، بأكمام مطاطية عند المعصم وجيوب جانبية مخفية.',
                'description_en' => 'Matte nida abaya in a wide umbrella cut with elasticated cuffs and hidden side pockets.',
                'kind' => 'abaya', 'color' => 'black', 'fabric' => 'ندى', 'categories' => ['abayas', 'daily', 'best-sellers'],
                'price' => 299,
            ],
            [
                'photo' => 'sage-zoom-tie-abaya', 'code' => 'QS207',
                'name_ar' => 'عباية زوم مفتوحة بربطة أمامية', 'name_en' => 'Sage Zoom Open-Front Tie Abaya',
                'description' => 'عباية مفتوحة من قماش الزوم الانسيابي بلون أخضر مريمي، تُغلق بربطة رفيعة عند الصدر ومزودة بجيوب جانبية.',
                'description_en' => 'Fluid sage zoom abaya that closes with a slim tie at the chest, with side pockets.',
                'kind' => 'abaya', 'color' => 'sage', 'fabric' => 'زوم', 'categories' => ['abayas', 'open', 'daily', 'new'],
                'price' => 319, 'is_new' => true,
            ],
            [
                'photo' => 'navy-turtleneck-abaya', 'code' => 'QS208',
                'name_ar' => 'عباية كريب يومية برقبة عالية', 'name_en' => 'Everyday Crepe Turtleneck Abaya',
                'description' => 'عباية يومية من الكريب الناعم بلون كحلي، برقبة عالية وقصة واسعة مريحة وجيوب جانبية، مناسبة لكل الفصول.',
                'description_en' => 'Soft navy crepe abaya with a turtleneck, relaxed fit and side pockets, made for every season.',
                'kind' => 'abaya', 'color' => 'navy', 'fabric' => 'كريب', 'categories' => ['abayas', 'daily'],
                'price' => 289,
            ],
            [
                'photo' => 'satin-crystal-kaftan-set', 'code' => 'QS209',
                'name_ar' => 'طقم قفطان ساتان مرصع بالكريستال', 'name_en' => 'Crystal-Trim Satin Kaftan Set',
                'description' => 'طقم من قطعتين من الساتان الأسود اللامع: قفطان بأكمام خفاش واسعة مرصع بالكريستال عند الرقبة والأكمام، مع طرحة مطابقة.',
                'description_en' => 'Two-piece glossy black satin set: a batwing-sleeve kaftan with crystal trim at the neck and cuffs, plus a matching shawl.',
                'kind' => 'set', 'color' => 'black', 'fabric' => 'ساتان', 'categories' => ['sets', 'occasions', 'embroidered'],
                'price' => 549, 'has_trim' => true,
            ],
            [
                'photo' => 'mint-kimono-3-piece-set', 'code' => 'QS210',
                'name_ar' => 'طقم كيمونو مفتوح ثلاث قطع', 'name_en' => 'Kimono Open Abaya 3-Piece Set',
                'description' => 'طقم من ثلاث قطع بلون نعناعي: عباية كيمونو مفتوحة بأكمام واسعة متدرجة، فستان داخلي مطابق، وطرحة.',
                'description_en' => 'Three-piece mint set: an open kimono abaya with tiered wide sleeves, a matching inner dress and a shawl.',
                'kind' => 'set', 'color' => 'mint', 'fabric' => 'كريب', 'categories' => ['sets', 'open', 'occasions'],
                'price' => 529,
            ],
            [
                'photo' => 'layered-waist-maxi-dress', 'code' => 'QS211',
                'name_ar' => 'فستان زوم طويل بخصر مطوي', 'name_en' => 'Layered-Waist Zoom Maxi Dress',
                'description' => 'فستان طويل محتشم من الزوم بلون أخضر داكن، برقبة عالية وأكمام منفوخة وطيات متدرجة عند الخصر تمنح قواماً أنيقاً.',
                'description_en' => 'Modest dark green zoom maxi dress with a high neck, puffed sleeves and layered pleats at the waist.',
                'kind' => 'abaya', 'color' => 'green', 'fabric' => 'زوم', 'categories' => ['occasions', 'daily', 'new'],
                'price' => 349, 'is_new' => true,
            ],
            [
                'photo' => 'burgundy-rose-embroidered-abaya', 'code' => 'QS212',
                'name_ar' => 'عباية الورد العنابي المطرزة', 'name_en' => 'Burgundy Rose 3D Embroidered Abaya',
                'description' => 'عباية مفتوحة فاخرة من التول مطرزة بورود عنابية بارزة وترتر وخرز لامع فوق فستان أسود. قطعة مميزة للأعراس والأعياد.',
                'description_en' => 'Luxurious open tulle abaya with raised burgundy roses, sequins and beads over a black dress, made for weddings and Eid.',
                'kind' => 'abaya', 'color' => 'black', 'fabric' => 'تول', 'categories' => ['abayas', 'embroidered', 'occasions'],
                'price' => 799, 'has_trim' => true,
            ],
            [
                'photo' => 'lace-cuff-nida-abaya', 'code' => 'QS213',
                'name_ar' => 'عباية ندى بأكمام دانتيل', 'name_en' => 'Nida Abaya with Lace Cuffs',
                'description' => 'عباية من الندى الأسود بقصة المظلة، مزينة بشريط دانتيل أبيض على الكتف وأطراف أكمام من الدانتيل الأسود.',
                'description_en' => 'Black nida umbrella-cut abaya with a white lace band across the shoulder and black lace cuffs.',
                'kind' => 'abaya', 'color' => 'black', 'fabric' => 'ندى', 'categories' => ['abayas', 'embroidered'],
                'price' => 369, 'has_trim' => true,
            ],
            [
                'photo' => 'nida-khimar-with-niqab', 'code' => 'QS214',
                'name_ar' => 'خمار ندى بنقاب مدمج', 'name_en' => 'Nida Khimar with Attached Niqab',
                'description' => 'خمار طويل طبقة واحدة من قماش الندى بنقاب مدمج، يغطي الظهر بالكامل ويثبت بسهولة.',
                'description_en' => 'Long single-layer nida khimar with an attached niqab that covers the back fully and stays in place.',
                'kind' => 'hijab', 'color' => 'black', 'fabric' => 'ندى', 'categories' => ['hijab'],
                'price' => 119,
            ],
            [
                'photo' => 'double-chiffon-khimar', 'code' => 'QS215',
                'name_ar' => 'خمار شيفون طبقتين', 'name_en' => 'Double-Layer Chiffon Khimar',
                'description' => 'خمار شيفون طويل بطبقتين أمامية وخلفية، خفيف وناعم ومناسب للصلاة والمناسبات.',
                'description_en' => 'Long chiffon khimar with front and back layers, light and soft for prayer and occasions.',
                'kind' => 'hijab', 'color' => 'white', 'fabric' => 'شيفون', 'categories' => ['hijab'],
                'price' => 99,
            ],
            [
                'photo' => 'nida-longline-tunic', 'code' => 'QS216',
                'name_ar' => 'توبيك ندى طويل بفتحة جانبية', 'name_en' => 'Nida Longline Tunic',
                'description' => 'توبيك طويل من الندى الأسود بقصة مستقيمة وفتحة جانبية تكشف طبقة بيضاء، يُلبس فوق البنطال أو الفستان.',
                'description_en' => 'Black nida longline tunic with a straight cut and a side slit revealing a white layer; wear it over trousers or a dress.',
                'kind' => 'abaya', 'color' => 'black', 'fabric' => 'ندى', 'categories' => ['daily', 'new'],
                'price' => 239, 'is_new' => true,
            ],
            [
                'photo' => 'knit-3-piece-set', 'code' => 'QS217',
                'name_ar' => 'طقم تريكو ثلاث قطع', 'name_en' => 'Knit 3-Piece Sweater Set',
                'description' => 'طقم تريكو دافئ من ثلاث قطع: كارديغان طويل مفتوح، وصدرية بدون أكمام برقبة عالية، وبنطال واسع.',
                'description_en' => 'Warm three-piece knit set: a long open cardigan, a sleeveless high-neck vest and wide-leg trousers.',
                'kind' => 'set', 'color' => 'black', 'fabric' => 'تريكو', 'categories' => ['sets', 'daily'],
                'price' => 389,
            ],
            [
                'photo' => 'soft-crepe-khimar', 'code' => 'QS218',
                'name_ar' => 'خمار كريب ناعم طبقة واحدة', 'name_en' => 'Soft Crepe Khimar',
                'description' => 'خمار طويل من الكريب الناعم بطبقة واحدة، ينسدل بخفة ولا ينزلق.',
                'description_en' => 'Long single-layer soft crepe khimar that drapes lightly and does not slip.',
                'kind' => 'hijab', 'color' => 'grey', 'fabric' => 'كريب', 'categories' => ['hijab'],
                'price' => 89,
            ],
            [
                'photo' => 'keffiyeh-abaya-set', 'code' => 'QS219',
                'name_ar' => 'عباية بنقشة الكوفية مع حقيبة', 'name_en' => 'Keffiyeh-Inspired Abaya with Crossbody Bag',
                'description' => 'عباية سوداء بأطراف أكمام بنقشة الكوفية التراثية، مع طرحة وحقيبة كروس مطابقة.',
                'description_en' => 'Black abaya with heritage keffiyeh-pattern cuffs, a matching shawl and a crossbody bag.',
                'kind' => 'set', 'color' => 'black', 'fabric' => 'كريب', 'categories' => ['abayas', 'sets', 'new'],
                'price' => 389, 'is_new' => true,
            ],
            [
                'photo' => 'plum-ribbon-4-piece-set', 'code' => 'QS220',
                'name_ar' => 'طقم الربطة أربع قطع', 'name_en' => 'Ribbon 4-Piece Open Abaya Set',
                'description' => 'طقم من أربع قطع بلون برقوقي: عباية مفتوحة بربطة خصر، فستان داخلي أبيض، طرحة مطابقة، وحزام.',
                'description_en' => 'Four-piece plum set: an open abaya with a waist tie, a white inner dress, a matching shawl and a belt.',
                'kind' => 'set', 'color' => 'plum', 'fabric' => 'كريب', 'categories' => ['sets', 'open'],
                'price' => 499,
            ],
            [
                'photo' => 'crystal-evening-gown', 'code' => 'QS221',
                'name_ar' => 'فستان سهرة مرصع بالكريستال', 'name_en' => 'Crystal-Embellished Evening Gown',
                'description' => 'فستان سهرة محتشم من الشيفون الأسود بتنورة واسعة متعددة الطبقات وأكمام منسدلة، مرصع بالكريستال عند الصدر والخصر.',
                'description_en' => 'Modest black chiffon evening gown with a full layered skirt, draped sleeves and crystal detailing at the bodice and waist.',
                'kind' => 'abaya', 'color' => 'black', 'fabric' => 'شيفون', 'categories' => ['occasions', 'new'],
                'price' => 699, 'has_trim' => true, 'is_new' => true,
            ],
            [
                'photo' => 'red-petals-tulle-abaya', 'code' => 'QS222',
                'name_ar' => 'عباية بتلات الورد المطرزة', 'name_en' => 'Red Petals Embroidered Tulle Abaya',
                'description' => 'عباية مفتوحة من التول الشفاف مطرزة بورود حمراء كبيرة وحبات لامعة، فوق فستان أسود داخلي.',
                'description_en' => 'Sheer open tulle abaya embroidered with large red roses and sparkling beads over a black inner dress.',
                'kind' => 'abaya', 'color' => 'black', 'fabric' => 'تول', 'categories' => ['abayas', 'embroidered', 'occasions'],
                'price' => 749, 'has_trim' => true,
            ],
        ];
    }

    public function run(ProductVariantGenerator $variants): void
    {
        DB::transaction(function () use ($variants): void {
            foreach (self::COLORS as $key => $color) {
                Color::query()->firstOrCreate(['key' => $key], [...$color, 'sort_order' => (int) Color::query()->max('sort_order') + 1]);
            }

            foreach (self::CATEGORIES as $slug => $category) {
                Category::query()->firstOrCreate(['slug' => $slug], [
                    ...$category,
                    'sort_order' => (int) Category::query()->max('sort_order') + 1,
                    'show_in_menu' => true,
                    'is_active' => true,
                ]);
            }

            foreach (self::CATEGORY_IMAGES as $slug => $photo) {
                $category = Category::query()->where('slug', $slug)->first();

                if ($category === null || filled($category->image)) {
                    continue;
                }

                $path = 'categories/'.$slug.'.webp';
                Storage::disk('public')->put($path, file_get_contents(self::PHOTO_DIRECTORY.'/'.$photo.'.webp'));
                $category->update(['image' => $path]);
            }

            foreach (self::SIZES as $index => $label) {
                Size::query()->firstOrCreate(['label' => $label], ['sort_order' => $index + 1]);
            }

            $abayaSizes = Size::query()->whereIn('label', array_slice(self::SIZES, 0, 6))->pluck('id')->all();
            $oneSize = Size::query()->where('label', 'مقاس واحد')->value('id');

            foreach (self::products() as $data) {
                if (Product::withTrashed()->where('code', $data['code'])->exists()) {
                    continue;
                }

                $product = Product::query()->create([
                    'code' => $data['code'],
                    'slug' => $data['photo'],
                    'name_ar' => $data['name_ar'],
                    'name_en' => $data['name_en'],
                    'description' => $data['description'],
                    'description_en' => $data['description_en'],
                    'kind' => $data['kind'],
                    'fabric_id' => Fabric::query()->firstOrCreate(['name_ar' => $data['fabric']])->id,
                    'price' => $data['price'],
                    'has_trim' => $data['has_trim'] ?? false,
                    'is_new' => $data['is_new'] ?? false,
                    'status' => 'draft',
                ]);

                $product->categories()->sync(Category::query()->whereIn('slug', $data['categories'])->pluck('id'));

                $color = Color::query()->where('key', $data['color'])->firstOrFail();
                $sizes = $data['kind'] === 'hijab' ? [$oneSize] : $abayaSizes;
                $variants->generate($product, [$color->id], $sizes, self::STOCK_PER_SIZE);

                $path = self::STORAGE_DIRECTORY.'/'.$data['photo'].'.webp';
                Storage::disk('public')->put($path, file_get_contents(self::PHOTO_DIRECTORY.'/'.$data['photo'].'.webp'));

                $product->images()->getQuery()->delete();
                $product->images()->create([
                    'path' => $path,
                    'color_id' => $color->id,
                    'type' => 'front',
                    'alt' => $data['name_ar'],
                    'sort_order' => 0,
                ]);
            }
        });
    }
}
