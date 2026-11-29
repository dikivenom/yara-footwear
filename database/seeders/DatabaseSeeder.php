<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {

        $this->call([
        UserSeeder::class,
    ]);
        
        // Sizes
        $sizes = ['35', '36', '37', '38', '39', '40', '41'];
        foreach ($sizes as $size) {
            Size::firstOrCreate(['size' => $size]);
        }

        // Colors
        $colors = ['Black', 'Brown', 'Cream', 'White', 'Pink', 'Nude', 'Navy', 'Red', 'Beige', 'Camel'];
        foreach ($colors as $color) {
            Color::firstOrCreate(['name' => $color]);
        }

        // Categories
        $categories = [
            [
                'name' => 'Flat',
                'slug' => 'flat',
                'icon' => 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=400&h=400&fit=crop',
            ],
            [
                'name' => 'Heels',
                'slug' => 'heels',
                'icon' => 'https://images.unsplash.com/photo-1515347619252-60a4bf4fff4f?w=400&h=400&fit=crop',
            ],
            [
                'name' => 'Sandal',
                'slug' => 'sandal',
                'icon' => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?w=400&h=400&fit=crop',
            ],
            [
                'name' => 'Sneakers',
                'slug' => 'sneakers',
                'icon' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=400&h=400&fit=crop',
            ],
            [
                'name' => 'Boots',
                'slug' => 'boots',
                'icon' => 'https://images.unsplash.com/photo-1608256246200-53e635b5b65f?w=400&h=400&fit=crop',
            ],
            [
                'name' => 'Mules',
                'slug' => 'mules',
                'icon' => 'https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&h=750&fit=crop',
            ],
        ];

        foreach ($categories as $data) {
            Category::firstOrCreate(['slug' => $data['slug']], $data);
        }

        // Products
        $products = [
            // FLAT
            [
                'name'           => 'Hana Mules',
                'slug'           => 'hana-mules',
                'description'    => '<p>Sandal mules elegan dengan bahan kulit sintetis premium. Cocok untuk aktivitas sehari-hari maupun acara semi-formal.</p>',
                'price'          => 175000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=600&h=750&fit=crop',
                'category_slug'  => 'flat',
                'is_best_seller' => true,
                'colors'         => ['Black', 'Brown', 'Cream'],
                'sizes'          => ['36', '37', '38', '39'],
            ],
            [
                'name'           => 'Eloise Flats',
                'slug'           => 'eloise-flats',
                'description'    => '<p>Flat shoes minimalis dengan desain pointed toe yang timeless. Cocok untuk ke kantor atau acara formal.</p>',
                'price'          => 195000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1518049362265-d5b2a6467637?w=600&h=750&fit=crop',
                'category_slug'  => 'flat',
                'is_best_seller' => true,
                'colors'         => ['Black', 'Cream', 'Pink'],
                'sizes'          => ['36', '37', '38', '39', '40'],
            ],
            [
                'name'           => 'Clara Ballet Flats',
                'slug'           => 'clara-ballet-flats',
                'description'    => '<p>Ballet flats klasik dengan sol cushion yang nyaman. Desain simpel yang cocok dipadukan dengan berbagai outfit.</p>',
                'price'          => 155000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1535043934128-cf0b28d52f95?w=600&h=750&fit=crop',
                'category_slug'  => 'flat',
                'is_best_seller' => false,
                'colors'         => ['Nude', 'Black', 'Beige'],
                'sizes'          => ['35', '36', '37', '38'],
            ],

            // HEELS
            [
                'name'           => 'Luna Heels',
                'slug'           => 'luna-heels',
                'description'    => '<p>Heels cantik dengan tinggi 5cm. Nyaman dipakai seharian untuk acara formal maupun casual.</p>',
                'price'          => 225000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1515347619252-60a4bf4fff4f?w=600&h=750&fit=crop',
                'category_slug'  => 'heels',
                'is_best_seller' => true,
                'colors'         => ['Black', 'White', 'Nude'],
                'sizes'          => ['37', '38', '39', '40'],
            ],
            [
                'name'           => 'Vera Block Heels',
                'slug'           => 'vera-block-heels',
                'description'    => '<p>Block heels dengan tinggi 7cm yang tetap nyaman dipakai lama. Tersedia dalam berbagai warna pilihan.</p>',
                'price'          => 245000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1596703263926-eb0762ee17e4?w=600&h=750&fit=crop',
                'category_slug'  => 'heels',
                'is_best_seller' => false,
                'colors'         => ['Black', 'Brown', 'White'],
                'sizes'          => ['37', '38', '39'],
            ],
            [
                'name'           => 'Sofia Stiletto',
                'slug'           => 'sofia-stiletto',
                'description'    => '<p>Stiletto elegan dengan tinggi 9cm. Sempurna untuk acara gala dinner atau pesta pernikahan.</p>',
                'price'          => 285000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1518049362265-d5b2a6467637?w=600&h=750&fit=crop',
                'category_slug'  => 'heels',
                'is_best_seller' => false,
                'colors'         => ['Black', 'Red', 'Nude'],
                'sizes'          => ['36', '37', '38', '39'],
            ],
            [
                'name'           => 'Maya Kitten Heels',
                'slug'           => 'maya-kitten-heels',
                'description'    => '<p>Kitten heels dengan tinggi 3cm. Pilihan sempurna untuk yang ingin tampil elegan tanpa mengorbankan kenyamanan.</p>',
                'price'          => 210000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1583744946564-b52ac1c389c8?w=600&h=750&fit=crop',
                'category_slug'  => 'heels',
                'is_best_seller' => true,
                'colors'         => ['Nude', 'Beige', 'Black'],
                'sizes'          => ['36', '37', '38', '39', '40'],
            ],

            // SANDAL
            [
                'name'           => 'Ara Sandals',
                'slug'           => 'ara-sandals',
                'description'    => '<p>Sandal casual dengan tali anyaman yang stylish. Sempurna untuk liburan atau jalan santai.</p>',
                'price'          => 145000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?w=600&h=750&fit=crop',
                'category_slug'  => 'sandal',
                'is_best_seller' => false,
                'colors'         => ['Brown', 'Cream', 'Pink'],
                'sizes'          => ['36', '37', '38'],
            ],
            [
                'name'           => 'Bali Slide Sandals',
                'slug'           => 'bali-slide-sandals',
                'description'    => '<p>Sandal slide dengan sol tebal yang nyaman. Desain minimalis yang cocok untuk berbagai kesempatan.</p>',
                'price'          => 135000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1562273138-f46be4ebdf33?w=600&h=750&fit=crop',
                'category_slug'  => 'sandal',
                'is_best_seller' => false,
                'colors'         => ['Black', 'White', 'Beige'],
                'sizes'          => ['35', '36', '37', '38', '39'],
            ],
            [
                'name'           => 'Riviera Strappy Sandals',
                'slug'           => 'riviera-strappy-sandals',
                'description'    => '<p>Sandal strappy dengan desain multi-tali yang modis. Tambahkan sentuhan chic pada outfit kasualmu.</p>',
                'price'          => 165000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1582897085656-c636d006a246?w=600&h=750&fit=crop',
                'category_slug'  => 'sandal',
                'is_best_seller' => true,
                'colors'         => ['Brown', 'Camel', 'Black'],
                'sizes'          => ['36', '37', '38', '39'],
            ],

            // SNEAKERS
            [
                'name'           => 'Nova Sneakers',
                'slug'           => 'nova-sneakers',
                'description'    => '<p>Sneakers ringan dengan sol yang nyaman. Ideal untuk aktivitas harian yang aktif.</p>',
                'price'          => 265000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&h=750&fit=crop',
                'category_slug'  => 'sneakers',
                'is_best_seller' => false,
                'colors'         => ['White', 'Black'],
                'sizes'          => ['37', '38', '39', '40'],
            ],
            [
                'name'           => 'Zara Canvas Sneakers',
                'slug'           => 'zara-canvas-sneakers',
                'description'    => '<p>Sneakers canvas dengan desain kasual yang trendy. Cocok dipadukan dengan celana jeans atau rok midi.</p>',
                'price'          => 235000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?w=600&h=750&fit=crop',
                'category_slug'  => 'sneakers',
                'is_best_seller' => false,
                'colors'         => ['White', 'Navy', 'Pink'],
                'sizes'          => ['36', '37', '38', '39', '40'],
            ],

            // BOOTS
            [
                'name'           => 'Chelsea Boots',
                'slug'           => 'chelsea-boots',
                'description'    => '<p>Chelsea boots klasik dengan bahan kulit sintetis berkualitas. Tampil stylish di segala musim.</p>',
                'price'          => 345000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1608256246200-53e635b5b65f?w=600&h=750&fit=crop',
                'category_slug'  => 'boots',
                'is_best_seller' => true,
                'colors'         => ['Black', 'Brown', 'Camel'],
                'sizes'          => ['37', '38', '39', '40'],
            ],
            [
                'name'           => 'Ankle Boots',
                'slug'           => 'ankle-boots',
                'description'    => '<p>Ankle boots dengan zipper samping yang mudah dipakai. Desain modern yang cocok untuk segala outfit.</p>',
                'price'          => 315000,
                'thumbnail'      => 'https://images.unsplash.com/photo-1520639888713-7851133b1ed0?w=600&h=750&fit=crop',
                'category_slug'  => 'boots',
                'is_best_seller' => false,
                'colors'         => ['Black', 'Brown'],
                'sizes'          => ['36', '37', '38', '39'],
            ],

            // MULES
            [
                'name'           => 'Lena Mules',
                'slug'           => 'lena-mules',
                'description'    => '<p>Mules dengan upper bahan suede lembut. Tampilan premium dengan harga yang terjangkau.</p>',
                'price'          => 185000,
                                 'thumbnail'      => 'https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&h=750&fit=crop',
                'category_slug'  => 'mules',
                'is_best_seller' => false,
                'colors'         => ['Nude', 'Brown', 'Black'],
                'sizes'          => ['36', '37', '38', '39'],
            ],
            [
                'name'           => 'Tora Heeled Mules',
                'slug'           => 'tora-heeled-mules',
                'description'    => '<p>Heeled mules dengan tinggi 4cm. Perpaduan sempurna antara kenyamanan mules dan elegan heels.</p>',
                'price'          => 215000,
                 'thumbnail'      => 'https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&h=750&fit=crop',
                'category_slug'  => 'mules',
                'is_best_seller' => true,
                'colors'         => ['Beige', 'Black', 'Camel'],
                'sizes'          => ['36', '37', '38', '39', '40'],
            ],
        ];

        foreach ($products as $data) {
            $category = Category::where('slug', $data['category_slug'])->first();

            $product = Product::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'name'           => $data['name'],
                    'slug'           => $data['slug'],
                    'description'    => $data['description'],
                    'price'          => $data['price'],
                    'thumbnail'      => $data['thumbnail'],
                    'category_id'    => $category->id,
                    'is_best_seller' => $data['is_best_seller'],
                ]
            );

            $sortOrder = 0;
            foreach ($data['colors'] as $colorName) {
                $color = Color::where('name', $colorName)->first();
                foreach ($data['sizes'] as $sizeName) {
                    $size = Size::where('size', $sizeName)->first();
                    ProductVariant::firstOrCreate(
                        [
                            'product_id' => $product->id,
                            'color_id'   => $color->id,
                            'size_id'    => $size->id,
                        ],
                        [
                            'stock'      => rand(5, 30),
                            'sort_order' => $sortOrder++,
                        ]
                    );
                }
            }
        }

        // Jalankan setelah seluruh data produk dan variant tersedia.
        $this->call([
            OrderSeeder::class,
        ]);
    }
}
