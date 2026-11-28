<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            LaundryDataSeeder::class,
        ]);
    }
}

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin utama
        User::updateOrCreate(
            ['email' => 'admin@laundrycare.test'],
            [
                'name' => 'Admin LaundryCare',
                'email' => 'admin@laundrycare.test',
                'phone' => '081234567890',
                'address' => 'Kantor LaundryCare, Jakarta',
                'role' => 'admin',
                'password' => password_hash('admin123', PASSWORD_BCRYPT),
                'email_verified_at' => now(),
            ]
        );

        // User sample
        User::updateOrCreate(
            ['email' => 'user@laundrycare.test'],
            [
                'name' => 'Budi Santoso',
                'email' => 'user@laundrycare.test',
                'phone' => '081234567891',
                'address' => 'Jl. Merdeka No. 17, Bandung',
                'role' => 'user',
                'password' => password_hash('user123', PASSWORD_BCRYPT),
                'email_verified_at' => now(),
            ]
        );

        // User sample kedua
        User::updateOrCreate(
            ['email' => 'siti@laundrycare.test'],
            [
                'name' => 'Siti Aminah',
                'email' => 'siti@laundrycare.test',
                'phone' => '081234567892',
                'address' => 'Jl. Diponegoro No. 8, Surabaya',
                'role' => 'user',
                'password' => password_hash('user123', PASSWORD_BCRYPT),
                'email_verified_at' => now(),
            ]
        );
    }
}

class LaundryDataSeeder extends Seeder
{
    public function run(): void
    {
        // ===== Kategori Layanan =====
        $categories = [
            ['name' => 'Cuci Kering', 'description' => 'Layanan cuci kering tanpa setrika', 'icon' => 'dryer'],
            ['name' => 'Cuci Setrika', 'description' => 'Layanan cuci lengkap dengan setrika', 'icon' => 'iron'],
            ['name' => 'Setrika Saja', 'description' => 'Layanan setrika untuk cucian yang sudah dicuci', 'icon' => 'iron-board'],
            ['name' => 'Express', 'description' => 'Layanan laundry cepat 6 jam', 'icon' => 'lightning'],
            ['name' => 'Premium', 'description' => 'Layanan premium dengan produk khusus', 'icon' => 'crown'],
            ['name' => 'Special Care', 'description' => 'Perawatan khusus untuk pakaian halus', 'icon' => 'heart'],
        ];

        foreach ($categories as $catData) {
            Category::updateOrCreate(
                ['name' => $catData['name']],
                [
                    'slug' => Str::slug($catData['name']),
                    'description' => $catData['description'],
                    'icon' => $catData['icon'],
                    'is_active' => true,
                ]
            );
        }

        // ===== Layanan =====
        $services = [
            // Cuci Kering
            ['category' => 'Cuci Kering', 'name' => 'Cuci Kering Reguler', 'price' => 7000, 'duration' => 48, 'desc' => 'Cuci kering reguler untuk pakaian sehari-hari'],
            ['category' => 'Cuci Kering', 'name' => 'Cuci Kering Premium', 'price' => 12000, 'duration' => 48, 'desc' => 'Cuci kering dengan deterjen premium'],
            // Cuci Setrika
            ['category' => 'Cuci Setrika', 'name' => 'Cuci Setrika Reguler', 'price' => 10000, 'duration' => 72, 'desc' => 'Cuci dan setrika lengkap'],
            ['category' => 'Cuci Setrika', 'name' => 'Cuci Setrika Premium', 'price' => 15000, 'duration' => 72, 'desc' => 'Cuci setrika dengan pewangi premium'],
            // Setrika
            ['category' => 'Setrika Saja', 'name' => 'Setrika Reguler', 'price' => 5000, 'duration' => 24, 'desc' => 'Setrika untuk cucian yang sudah dicuci'],
            // Express
            ['category' => 'Express', 'name' => 'Express 6 Jam', 'price' => 25000, 'duration' => 6, 'desc' => 'Selesai dalam 6 jam'],
            ['category' => 'Express', 'name' => 'Express 12 Jam', 'price' => 18000, 'duration' => 12, 'desc' => 'Selesai dalam 12 jam'],
            // Premium
            ['category' => 'Premium', 'name' => 'Dry Cleaning Jas', 'price' => 50000, 'duration' => 72, 'desc' => 'Dry cleaning khusus jas dan blazer'],
            ['category' => 'Premium', 'name' => 'Dry Cleaning Gaun', 'price' => 75000, 'duration' => 96, 'desc' => 'Dry cleaning untuk gaun pesta'],
            // Special Care
            ['category' => 'Special Care', 'name' => 'Cuci Selimut', 'price' => 35000, 'duration' => 96, 'desc' => 'Perawatan khusus selimut'],
            ['category' => 'Special Care', 'name' => 'Cuci Bed Cover', 'price' => 45000, 'duration' => 96, 'desc' => 'Perawatan khusus bed cover'],
            ['category' => 'Special Care', 'name' => 'Cuci Tirai', 'price' => 30000, 'duration' => 72, 'desc' => 'Perawatan khusus tirai'],
        ];

        foreach ($services as $svc) {
            $category = Category::where('name', $svc['category'])->first();
            if ($category) {
                Service::updateOrCreate(
                    ['name' => $svc['name']],
                    [
                        'category_id' => $category->id,
                        'slug' => Str::slug($svc['name']),
                        'description' => $svc['desc'],
                        'price_per_kg' => $svc['price'],
                        'estimated_duration_hours' => $svc['duration'],
                        'unit' => 'kg',
                        'is_available' => true,
                    ]
                );
            }
        }

        // ===== Sample Order =====
        $user = User::where('email', 'user@laundrycare.test')->first();
        $admin = User::where('email', 'admin@laundrycare.test')->first();
        $serviceCuciSetrika = Service::where('name', 'Cuci Setrika Reguler')->first();
        $serviceExpress = Service::where('name', 'Express 6 Jam')->first();

        if ($user && $serviceCuciSetrika && !Order::where('user_id', $user->id)->exists()) {
            $order = Order::create([
                'user_id' => $user->id,
                'admin_id' => $admin->id,
                'status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'pickup_address' => 'Jl. Merdeka No. 17, Bandung',
                'delivery_address' => 'Jl. Merdeka No. 17, Bandung',
                'pickup_at' => now()->subDays(7),
                'estimated_done_at' => now()->subDays(4),
                'completed_at' => now()->subDays(4),
                'delivery_fee' => 10000,
                'discount' => 0,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'service_id' => $serviceCuciSetrika->id,
                'service_name' => $serviceCuciSetrika->name,
                'price_per_kg' => $serviceCuciSetrika->price_per_kg,
                'weight_kg' => 3.5,
                'subtotal' => $serviceCuciSetrika->price_per_kg * 3.5,
            ]);

            $order->recalculateTotal()->save();

            Notification::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'title' => 'Pesanan Selesai',
                'message' => "Pesanan {$order->order_code} telah selesai. Terima kasih!",
                'type' => 'success',
                'is_read' => true,
                'read_at' => now()->subDays(3),
                'data' => [
                    'order_code' => $order->order_code,
                    'status' => 'completed',
                    'total_amount' => (float) $order->total_amount,
                ],
            ]);
        }

        // Pending order untuk demo flow
        if ($user && $serviceExpress && Order::where('user_id', $user->id)->where('status', 'pending')->count() === 0) {
            $orderPending = Order::create([
                'user_id' => $user->id,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'pickup_address' => 'Jl. Merdeka No. 17, Bandung',
                'delivery_address' => 'Jl. Merdeka No. 17, Bandung',
                'pickup_at' => now()->addDay(),
                'user_notes' => 'Mohon dijemput jam 9 pagi',
            ]);

            OrderItem::create([
                'order_id' => $orderPending->id,
                'service_id' => $serviceExpress->id,
                'service_name' => $serviceExpress->name,
                'price_per_kg' => $serviceExpress->price_per_kg,
                'weight_kg' => 2,
                'subtotal' => $serviceExpress->price_per_kg * 2,
            ]);

            $orderPending->recalculateTotal()->save();

            Notification::create([
                'user_id' => $user->id,
                'order_id' => $orderPending->id,
                'title' => 'Pesanan Dibuat',
                'message' => "Pesanan {$orderPending->order_code} menunggu persetujuan admin.",
                'type' => 'info',
                'data' => [
                    'order_code' => $orderPending->order_code,
                    'status' => 'pending',
                    'total_amount' => (float) $orderPending->total_amount,
                ],
            ]);
        }
    }
}
