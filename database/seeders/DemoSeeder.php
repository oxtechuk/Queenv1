<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Fabric;
use App\Models\MenuItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Setting;
use App\Models\ShippingCity;
use App\Models\Size;
use App\Models\User;
use App\Services\AdminPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        AdminPermissions::sync();

        User::firstOrCreate(
            ['email' => 'admin@queensouhaila.com'],
            [
                'name' => 'إدارة كوين سهيلة',
                'phone' => '0500000001',
                'role' => 'admin',
                'password' => Hash::make('password'),
            ]
        )->assignRole(AdminPermissions::SUPER_ADMIN);

        User::firstOrCreate(
            ['email' => 'customer@queensouhaila.com'],
            [
                'name' => 'سارة العميلة',
                'phone' => '0500000000',
                'role' => 'customer',
                'password' => Hash::make('password'),
            ]
        );

        $colorsData = [
            ['key' => 'black', 'name_ar' => 'أسود', 'hex' => '#141414'],
            ['key' => 'green', 'name_ar' => 'زيتي', 'hex' => '#1F3D33'],
            ['key' => 'mocha', 'name_ar' => 'موكا', 'hex' => '#7A6650'],
            ['key' => 'maroon', 'name_ar' => 'عنابي', 'hex' => '#6B1420'],
            ['key' => 'beige', 'name_ar' => 'بيج', 'hex' => '#CDB89A'],
            ['key' => 'navy', 'name_ar' => 'كحلي', 'hex' => '#1C2541'],
            ['key' => 'grey', 'name_ar' => 'رمادي', 'hex' => '#6E6E6E'],
            ['key' => 'cream', 'name_ar' => 'كريمي', 'hex' => '#EFE6D8'],
            ['key' => 'plum', 'name_ar' => 'برقوقي', 'hex' => '#4A2338'],
        ];

        $colorMap = [];
        foreach ($colorsData as $idx => $c) {
            $colorMap[$c['key']] = Color::updateOrCreate(
                ['key' => $c['key']],
                ['name_ar' => $c['name_ar'], 'hex' => $c['hex'], 'sort_order' => $idx + 1]
            );
        }

        $sizesList = ['S', 'M', 'L', 'XL', '2XL', '3XL', 'مقاس واحد'];
        $sizeMap = [];
        foreach ($sizesList as $idx => $label) {
            $sizeMap[$label] = Size::updateOrCreate(
                ['label' => $label],
                ['sort_order' => $idx + 1]
            );
        }

        $fabricsList = ['كريب', 'ندى', 'حرير', 'مخمل', 'شيفون', 'زوم', 'لينن'];
        $fabricMap = [];
        foreach ($fabricsList as $name) {
            $fabricMap[$name] = Fabric::firstOrCreate(['name_ar' => $name]);
        }

        $categoriesData = [
            ['slug' => 'new', 'name_ar' => 'وصل حديثاً', 'color_key' => 'green', 'description' => 'أحدث تصاميم كوين سهيلة، مصنوعة بحب وعناية بأدق التفاصيل.'],
            ['slug' => 'best-sellers', 'name_ar' => 'الأكثر مبيعاً', 'color_key' => 'black', 'description' => 'القطع المفضلة لدى عميلاتنا.'],
            ['slug' => 'abayas', 'name_ar' => 'العباءات', 'color_key' => 'mocha', 'description' => 'تشكيلة عبايات تجمع بين الأناقة الخليجية والراحة اليومية.'],
            ['slug' => 'embroidered', 'name_ar' => 'عبايات مطرزة', 'color_key' => 'maroon', 'description' => 'تطريزات ذهبية يدوية تضيف لمسة ملكية لإطلالتك.'],
            ['slug' => 'open', 'name_ar' => 'عبايات مفتوحة', 'color_key' => 'green', 'description' => 'قصّات مفتوحة عصرية تناسب كل المناسبات.'],
            ['slug' => 'occasions', 'name_ar' => 'عبايات مناسبات', 'color_key' => 'plum', 'description' => 'للأعراس والأعياد والمناسبات الخاصة.'],
            ['slug' => 'daily', 'name_ar' => 'عبايات يومية', 'color_key' => 'navy', 'description' => 'عملية ومريحة للدوام والطلعات اليومية.'],
            ['slug' => 'hijab', 'name_ar' => 'الطرح والشيلات', 'color_key' => 'beige', 'description' => 'شيلات وطرح بخامات فاخرة وألوان متناسقة مع عباياتك.'],
            ['slug' => 'sets', 'name_ar' => 'الأطقم', 'color_key' => 'grey', 'description' => 'أطقم متكاملة: عباية + شيلة + نقاب.'],
            ['slug' => 'sale', 'name_ar' => 'تخفيضات', 'color_key' => 'maroon', 'description' => 'عروض لفترة محدودة على قطع مختارة.'],
        ];

        $categoryMap = [];
        foreach ($categoriesData as $idx => $cat) {
            $categoryMap[$cat['slug']] = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name_ar' => $cat['name_ar'],
                    'color_key' => $cat['color_key'],
                    'description' => $cat['description'],
                    'sort_order' => $idx + 1,
                    'show_in_menu' => true,
                    'is_active' => true,
                ]
            );
        }

        $defaultCare = [
            'غسيل يدوي أو غسيل آلي على وضع ناعم بماء بارد',
            'لا تستخدمي المبيض',
            'كيّ على حرارة منخفضة من الداخل',
            'يُنشر في الظل للحفاظ على اللون',
        ];
        $defaultSizes = ['S', 'M', 'L', 'XL', '2XL', '3XL'];

        $productsData = [
            [
                'code' => 'QS101', 'slug' => 'abaya-zain-embroidered',
                'name' => 'عباية زين المطرزة بأكمام ذهبية',
                'categories' => ['abayas', 'embroidered', 'occasions', 'best-sellers'],
                'kind' => 'abaya', 'fabric' => 'كريب', 'price' => 389, 'compareAt' => 520,
                'colors' => ['green', 'black', 'maroon'], 'trim' => true, 'rating' => 4.9, 'reviews' => 214,
                'isNew' => false, 'stock' => 12,
                'description' => 'عباية مفتوحة من الكريب الفاخر بتطريز ذهبي على الأكمام وحواف مزينة بشريط ذهبي رفيع. قصّة واسعة تمنحك الراحة والانسيابية.',
            ],
            [
                'code' => 'QS102', 'slug' => 'abaya-tala-classic',
                'name' => 'عباية طلّة الكلاسيكية بقصّة المظلة',
                'categories' => ['abayas', 'daily', 'best-sellers'],
                'kind' => 'abaya', 'fabric' => 'ندى', 'price' => 249, 'compareAt' => 320,
                'colors' => ['black', 'mocha', 'navy', 'grey'], 'trim' => false, 'rating' => 4.8, 'reviews' => 532,
                'isNew' => false, 'stock' => 40,
                'description' => 'عباية أساسية من قماش الندى الياباني، خفيفة ولا تتجعد. مثالية للاستخدام اليومي والدوام.',
            ],
            [
                'code' => 'QS103', 'slug' => 'abaya-mocha-cape',
                'name' => 'عباية موكا بياقة كاب',
                'categories' => ['abayas', 'new', 'daily'],
                'kind' => 'abaya', 'fabric' => 'كريب', 'price' => 299, 'compareAt' => null,
                'colors' => ['mocha', 'beige', 'black'], 'trim' => false, 'rating' => 4.7, 'reviews' => 87,
                'isNew' => true, 'stock' => 18,
                'description' => 'عباية بياقة كاب أنيقة على الكتفين بلون مختلف، تضيف لمسة عصرية لإطلالتك.',
            ],
            [
                'code' => 'QS104', 'slug' => 'abaya-royal-silk',
                'name' => 'عباية الملكة الحرير بشريط فضي',
                'categories' => ['abayas', 'occasions', 'new'],
                'kind' => 'abaya', 'fabric' => 'حرير', 'price' => 459, 'compareAt' => null,
                'colors' => ['black', 'navy'], 'trim' => true, 'rating' => 5.0, 'reviews' => 41,
                'isNew' => true, 'stock' => 6,
                'description' => 'عباية سوداء من الحرير الطبيعي مع شريط مزخرف على الأطراف والأكمام، مع حقيبة هدية مميزة.',
            ],
            [
                'code' => 'QS105', 'slug' => 'abaya-open-velvet',
                'name' => 'عباية مفتوحة مخمل بحواف ذهبية',
                'categories' => ['abayas', 'open', 'occasions', 'new'],
                'kind' => 'abaya', 'fabric' => 'مخمل', 'price' => 549, 'compareAt' => 690,
                'colors' => ['maroon', 'green', 'plum'], 'trim' => true, 'rating' => 4.9, 'reviews' => 63,
                'isNew' => true, 'stock' => 4,
                'description' => 'مخمل ناعم بلون عنابي ملكي مع حواف ذهبية، القطعة الأمثل لأمسيات الشتاء والمناسبات.',
            ],
            [
                'code' => 'QS106', 'slug' => 'abaya-daily-pockets',
                'name' => 'عباية يومية بجيوب جانبية',
                'categories' => ['abayas', 'daily', 'best-sellers'],
                'kind' => 'abaya', 'fabric' => 'ندى', 'price' => 199, 'compareAt' => 260,
                'colors' => ['black', 'grey', 'navy', 'mocha', 'green'], 'trim' => false, 'rating' => 4.6, 'reviews' => 389,
                'isNew' => false, 'stock' => 55,
                'description' => 'عباية عملية بجيوب جانبية مخفية، خامة متينة وسهلة العناية.',
            ],
            [
                'code' => 'QS107', 'slug' => 'abaya-pleated-sleeves',
                'name' => 'عباية بأكمام كسرات مطرزة',
                'categories' => ['abayas', 'embroidered', 'best-sellers'],
                'kind' => 'abaya', 'fabric' => 'كريب', 'price' => 359, 'compareAt' => null,
                'colors' => ['black', 'beige'], 'trim' => true, 'rating' => 4.8, 'reviews' => 176,
                'isNew' => false, 'stock' => 15,
                'description' => 'أكمام واسعة بكسرات وتطريز ذهبي ناعم وذيل مزين بنفس التطريز.',
            ],
            [
                'code' => 'QS108', 'slug' => 'abaya-chiffon-layer',
                'name' => 'عباية شيفون بطبقتين',
                'categories' => ['abayas', 'occasions'],
                'kind' => 'abaya', 'fabric' => 'شيفون', 'price' => 329, 'compareAt' => 410,
                'colors' => ['black', 'plum', 'navy'], 'trim' => false, 'rating' => 4.5, 'reviews' => 58,
                'isNew' => false, 'stock' => 9,
                'description' => 'طبقتين من الشيفون الخفيف لإطلالة انسيابية ناعمة.',
            ],
            [
                'code' => 'QS109', 'slug' => 'abaya-bisht-gold',
                'name' => 'عباية بشت بتطريز ذهبي',
                'categories' => ['abayas', 'open', 'embroidered', 'occasions'],
                'kind' => 'abaya', 'fabric' => 'كريب', 'price' => 499, 'compareAt' => null,
                'colors' => ['cream', 'black', 'mocha'], 'trim' => true, 'rating' => 4.9, 'reviews' => 92,
                'isNew' => true, 'stock' => 7,
                'description' => 'قصّة البشت الخليجي مع تطريز ذهبي يدوي على الأطراف.',
            ],
            [
                'code' => 'QS110', 'slug' => 'abaya-zoom-basic',
                'name' => 'عباية زوم الأساسية',
                'categories' => ['abayas', 'daily', 'sale'],
                'kind' => 'abaya', 'fabric' => 'زوم', 'price' => 149, 'compareAt' => 229,
                'colors' => ['black', 'grey'], 'trim' => false, 'rating' => 4.4, 'reviews' => 610,
                'isNew' => false, 'stock' => 80,
                'description' => 'عباية أساسية بسعر مميز، لا غنى عنها في خزانتك.',
            ],
            [
                'code' => 'QS111', 'slug' => 'abaya-eid-olive',
                'name' => 'عباية العيد الزيتية بأكمام مطرزة',
                'categories' => ['abayas', 'embroidered', 'occasions', 'sale'],
                'kind' => 'abaya', 'fabric' => 'كريب', 'price' => 299, 'compareAt' => 450,
                'colors' => ['green', 'maroon'], 'trim' => true, 'rating' => 4.8, 'reviews' => 133,
                'isNew' => false, 'stock' => 3,
                'description' => 'لون زيتي ملكي مع تطريز أوراق ذهبية على الأكمام.',
            ],
            [
                'code' => 'QS112', 'slug' => 'abaya-kimono',
                'name' => 'عباية كيمونو بحزام',
                'categories' => ['abayas', 'open', 'sale'],
                'kind' => 'abaya', 'fabric' => 'لينن', 'price' => 219, 'compareAt' => 330,
                'colors' => ['beige', 'mocha', 'black'], 'trim' => false, 'rating' => 4.6, 'reviews' => 77,
                'isNew' => false, 'stock' => 20,
                'description' => 'قصّة كيمونو مفتوحة مع حزام قابل للإزالة.',
            ],
            [
                'code' => 'QSH01', 'slug' => 'shayla-crepe-premium',
                'name' => 'شيلة كريب فاخرة',
                'categories' => ['hijab', 'best-sellers'],
                'kind' => 'hijab', 'fabric' => 'كريب', 'price' => 59, 'compareAt' => 79,
                'colors' => ['black', 'beige', 'mocha', 'green', 'maroon', 'navy'], 'sizes' => ['مقاس واحد'],
                'trim' => false, 'rating' => 4.8, 'reviews' => 920, 'isNew' => false, 'stock' => 200,
                'description' => 'شيلة كريب لا تنزلق، مقاس 180×70 سم.',
            ],
            [
                'code' => 'QSH02', 'slug' => 'shayla-chiffon',
                'name' => 'طرحة شيفون ناعمة',
                'categories' => ['hijab', 'new'],
                'kind' => 'hijab', 'fabric' => 'شيفون', 'price' => 45, 'compareAt' => null,
                'colors' => ['black', 'cream', 'plum', 'grey'], 'sizes' => ['مقاس واحد'],
                'trim' => false, 'rating' => 4.7, 'reviews' => 210, 'isNew' => true, 'stock' => 150,
                'description' => 'طرحة شيفون خفيفة مثالية للصيف.',
            ],
            [
                'code' => 'QSS01', 'slug' => 'set-abaya-shayla-niqab',
                'name' => 'طقم عباية + شيلة + نقاب',
                'categories' => ['sets', 'best-sellers'],
                'kind' => 'set', 'fabric' => 'ندى', 'price' => 329, 'compareAt' => 420,
                'colors' => ['black', 'navy'], 'trim' => false, 'rating' => 4.9, 'reviews' => 301,
                'isNew' => false, 'stock' => 25,
                'description' => 'طقم متكامل بخامة الندى: عباية وشيلة ونقاب بنفس اللون.',
            ],
            [
                'code' => 'QSS02', 'slug' => 'set-embroidered-gift',
                'name' => 'طقم الهدية المطرز مع الحقيبة',
                'categories' => ['sets', 'embroidered', 'new'],
                'kind' => 'set', 'fabric' => 'كريب', 'price' => 579, 'compareAt' => null,
                'colors' => ['black', 'green'], 'trim' => true, 'rating' => 5.0, 'reviews' => 28,
                'isNew' => true, 'stock' => 5,
                'description' => 'عباية مطرزة مع شيلة مطابقة في علبة هدية فاخرة بشعار كوين سهيلة.',
            ],
        ];

        $productByCode = [];
        foreach ($productsData as $idx => $p) {
            $product = Product::updateOrCreate(
                ['code' => $p['code']],
                [
                    'slug' => $p['slug'],
                    'name_ar' => $p['name'],
                    'description' => $p['description'],
                    'care' => $defaultCare,
                    'kind' => $p['kind'],
                    'fabric_id' => $fabricMap[$p['fabric']]->id,
                    'price' => $p['price'],
                    'compare_at_price' => $p['compareAt'],
                    'has_trim' => $p['trim'],
                    'is_new' => $p['isNew'],
                    'featured_order' => $idx + 1,
                    'sales_count' => $p['reviews'],
                    'rating_avg' => $p['rating'],
                    'reviews_count' => $p['reviews'],
                    'status' => 'active',
                ]
            );

            $product->categories()->sync(
                collect($p['categories'])->map(fn ($slug) => $categoryMap[$slug]->id)->all()
            );

            $sizes = $p['sizes'] ?? $defaultSizes;
            $combos = [];
            foreach ($p['colors'] as $cKey) {
                foreach ($sizes as $sLabel) {
                    $combos[] = [$cKey, $sLabel];
                }
            }

            $totalStock = $p['stock'];
            $comboCount = count($combos);
            $base = intdiv($totalStock, $comboCount);
            $rem = $totalStock % $comboCount;

            foreach ($combos as $cIdx => [$cKey, $sLabel]) {
                $qty = $base + ($cIdx < $rem ? 1 : 0);
                $sku = strtoupper($p['code'].'-'.$cKey.'-'.($sLabel === 'مقاس واحد' ? 'OS' : $sLabel));
                ProductVariant::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'color_id' => $colorMap[$cKey]->id,
                        'size_id' => $sizeMap[$sLabel]->id,
                    ],
                    [
                        'sku' => $sku,
                        'stock' => $qty,
                    ]
                );
            }

            $productByCode[$p['code']] = $product;
        }

        $reviewsData = [
            ['code' => 'QS101', 'name' => 'نورة العتيبي', 'city' => 'الرياض', 'rating' => 5, 'date' => '2026-11-12', 'text' => 'الخامة فخمة والتطريز أجمل من الصور، والتوصيل كان سريع جداً. أكيد بطلب مرة ثانية.'],
            ['code' => 'QS102', 'name' => 'ريم الشمري', 'city' => 'جدة', 'rating' => 5, 'date' => '2026-11-02', 'text' => 'المقاس مضبوط والقماش ما يتجعد أبد، صارت عبايتي اليومية.'],
            ['code' => 'QSH01', 'name' => 'منى القحطاني', 'city' => 'الدمام', 'rating' => 4, 'date' => '2026-10-28', 'text' => 'لون الشيلة مطابق للعباية بالضبط، والتغليف راقي.'],
            ['code' => 'QS105', 'name' => 'سارة الدوسري', 'city' => 'الكويت', 'rating' => 5, 'date' => '2026-10-20', 'text' => 'لبستها في عرس أختي والكل سأل عنها! يا زين هالطلة فعلاً.'],
        ];

        Review::withoutEvents(function () use ($reviewsData, $productByCode) {
            foreach ($reviewsData as $r) {
                $prod = $productByCode[$r['code']];
                Review::updateOrCreate(
                    ['product_id' => $prod->id, 'name' => $r['name']],
                    [
                        'city' => $r['city'],
                        'rating' => $r['rating'],
                        'body' => $r['text'],
                        'is_approved' => true,
                        'created_at' => $r['date'].' 12:00:00',
                        'updated_at' => $r['date'].' 12:00:00',
                    ]
                );
            }
        });

        foreach (ShippingCity::uaeDefaults() as $city) {
            ShippingCity::updateOrCreate(
                ['name_ar' => $city['name_ar']],
                array_merge($city, ['is_active' => true])
            );
        }

        Coupon::updateOrCreate(
            ['code' => 'QUEEN10'],
            [
                'type' => 'percent',
                'value' => 10,
                'min_subtotal' => 200,
                'max_uses' => 500,
                'is_active' => true,
            ]
        );

        Banner::query()->delete();
        Banner::insert([
            [
                'image' => '/images/hero-1.jpg',
                'image_mobile' => '/images/hero-1.jpg',
                'alt' => 'يا زين هالطلّة — تصفحي تشكيلتنا من العبايات',
                'link' => '/collections/abayas',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'image' => '/images/hero-2.jpg',
                'image_mobile' => '/images/hero-2.jpg',
                'alt' => 'عبايات تليق بجمالك — تسوقي الآن',
                'link' => '/collections/new',
                'sort_order' => 2,
                'is_active' => true,
            ],
        ]);

        MenuItem::query()->delete();
        MenuItem::create(['label' => 'وصل حديثاً', 'url' => '/collections/new', 'sort_order' => 1]);
        MenuItem::create(['label' => 'الأكثر مبيعاً', 'url' => '/collections/best-sellers', 'sort_order' => 2]);
        $abayasMenu = MenuItem::create(['label' => 'العباءات', 'url' => '/collections/abayas', 'sort_order' => 3]);
        $megaLinks = [
            ['column_title' => 'حسب القصّة', 'label' => 'عبايات مفتوحة', 'url' => '/collections/open', 'sort_order' => 1],
            ['column_title' => 'حسب القصّة', 'label' => 'عبايات مطرزة', 'url' => '/collections/embroidered', 'sort_order' => 2],
            ['column_title' => 'حسب القصّة', 'label' => 'كل العباءات', 'url' => '/collections/abayas', 'sort_order' => 3],
            ['column_title' => 'حسب المناسبة', 'label' => 'عبايات يومية', 'url' => '/collections/daily', 'sort_order' => 4],
            ['column_title' => 'حسب المناسبة', 'label' => 'عبايات مناسبات', 'url' => '/collections/occasions', 'sort_order' => 5],
            ['column_title' => 'حسب المناسبة', 'label' => 'عبايات العيد', 'url' => '/collections/occasions', 'sort_order' => 6],
            ['column_title' => 'حسب الخامة', 'label' => 'كريب', 'url' => '/collections/abayas?fabric=كريب', 'sort_order' => 7],
            ['column_title' => 'حسب الخامة', 'label' => 'ندى', 'url' => '/collections/abayas?fabric=ندى', 'sort_order' => 8],
            ['column_title' => 'حسب الخامة', 'label' => 'حرير', 'url' => '/collections/abayas?fabric=حرير', 'sort_order' => 9],
            ['column_title' => 'حسب الخامة', 'label' => 'شيفون', 'url' => '/collections/abayas?fabric=شيفون', 'sort_order' => 10],
        ];
        foreach ($megaLinks as $link) {
            MenuItem::create(array_merge($link, ['parent_id' => $abayasMenu->id]));
        }
        MenuItem::create(['label' => 'الطرح والشيلات', 'url' => '/collections/hijab', 'sort_order' => 4]);
        MenuItem::create(['label' => 'الأطقم', 'url' => '/collections/sets', 'sort_order' => 5]);
        MenuItem::create(['label' => 'تخفيضات', 'url' => '/collections/sale', 'highlight' => true, 'sort_order' => 6]);
        MenuItem::create(['label' => 'قصتنا', 'url' => '/about', 'sort_order' => 7]);

        Setting::updateOrCreate(['key' => 'store'], [
            'value' => [
                'name' => 'كوين سهيلة',
                'nameEn' => 'QUEEN SOUHAILA',
                'tagline' => 'ABAYA',
                'currency' => 'د.إ',
                'freeShippingOver' => 500,
                'defaultShippingRate' => 35,
                'whatsapp' => '966500000000',
                'email' => 'info@queensouhaila.com',
                'phone' => '+966 50 000 0000',
                'announcements' => [
                    'شحن مجاني للطلبات فوق 500 د.إ',
                    'شيلة هدية مع كل طلب يتجاوز 3 عبايات',
                    'غير متأكدة من مقاسك؟ راسلينا على الواتساب',
                ],
                'social' => [
                    'instagram' => '',
                    'tiktok' => '',
                    'snapchat' => '',
                ],
            ],
        ]);
    }
}
