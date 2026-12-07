<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Store;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. إنشاء مستخدمين للتجربة
        $user1 = User::create([
            'first_name' => 'Ahmed',
            'last_name' => 'Ali',
            'phone_number' => '0912345678',
            'password' => Hash::make('password'),
            'location' => 'Damascus',
        ]);

        $user2 = User::create([
            'first_name' => 'Samer',
            'last_name' => 'Homsi',
            'phone_number' => '0987654321',
            'password' => Hash::make('password'),
            'location' => 'Aleppo',
        ]);

        // 2. إنشاء متاجر
        $stores = collect([
            ['name' => 'Electronics World', 'location' => 'Building A'],
            ['name' => 'Fashion Hub', 'location' => 'Building B'],
            ['name' => 'Home Kitchen', 'location' => 'Building C'],
        ])->map(function ($store) {
            return Store::create($store);
        });

        // 3. إنشاء منتجات لكل متجر
        foreach ($stores as $store) {
            for ($i = 1; $i <= 10; $i++) {
                Product::create([
                    'name' => "Product {$i} from {$store->name}",
                    'description' => "High quality description for product {$i}",
                    'price' => rand(100, 1000),
                    'store_id' => $store->id,
                    'quantity' => rand(50, 200),
                ]);
            }
        }

        // 4. إنشاء طلبات عشوائية لملء جدول order_items (للاختبار الضخم)
        $allProducts = Product::all();

        // سنقوم بإنشاء 50 طلب عشوائي لتجربة الـ Chunking
        for ($o = 1; $o <= 50; $o++) {
            $order = Order::create([
                'user_id' => ($o % 2 == 0) ? $user1->id : $user2->id,
                'total_price' => 0, // سنحدثه لاحقاً أو نتركه للاختبار
                'status' => 'completed',
            ]);

            // إضافة 3 منتجات عشوائية لكل طلب
            $randomProducts = $allProducts->random(3);
            $orderTotal = 0;

            foreach ($randomProducts as $product) {
                $qty = rand(1, 5);
                $price = $product->price;
                
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $price,
                ]);
                
                $orderTotal += ($price * $qty);
            }
            
            $order->update(['total_price' => $orderTotal]);
        }
    }
}