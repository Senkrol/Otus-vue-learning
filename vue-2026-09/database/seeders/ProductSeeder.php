<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the catalog with demo products.
     */
    public function run(): void
    {
        $products = [
            [
                'name' => 'Ноутбук Aurora 15',
                'description' => 'Лёгкий алюминиевый корпус, 16 ГБ оперативной памяти и SSD на 512 ГБ.',
                'category' => 'Электроника',
                'price' => 74990,
            ],
            [
                'name' => 'Смартфон Nova X',
                'description' => 'Экран 6,7 дюйма 120 Гц, тройная камера и батарея на 5000 мА·ч.',
                'category' => 'Электроника',
                'price' => 42990,
            ],
            [
                'name' => 'Наушники BassLine Pro',
                'description' => 'Беспроводные наушники с активным шумоподавлением до 30 часов работы.',
                'category' => 'Электроника',
                'price' => 8990,
            ],
            [
                'name' => 'Механическая клавиатура KeyMaster 87',
                'description' => 'Компактный формат TKL, переключатели с горячей заменой, RGB-подсветка.',
                'category' => 'Аксессуары',
                'price' => 6490,
            ],
            [
                'name' => 'Монитор Vision 27',
                'description' => 'IPS-матрица 2560×1440, частота 165 Гц, тонкие рамки и USB-хаб.',
                'category' => 'Электроника',
                'price' => 24990,
            ],
            [
                'name' => 'Мышь GlideLight',
                'description' => 'Беспроводная мышь 60 г, сенсор 26000 DPI, зарядка USB-C.',
                'category' => 'Аксессуары',
                'price' => 3990,
            ],
            [
                'name' => 'Рюкзак UrbanPack 20',
                'description' => 'Водоотталкивающая ткань, отделение для ноутбука 16 дюймов.',
                'category' => 'Аксессуары',
                'price' => 4590,
            ],
            [
                'name' => 'Кофемашина AromaOne',
                'description' => 'Рожковая кофемашина с капучинатором и встроенной кофемолкой.',
                'category' => 'Бытовая техника',
                'price' => 18990,
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['name' => $product['name']], $product);
        }
    }
}
