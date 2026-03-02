<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Database seeder: Seeds demo data for the AI-Powered E-Commerce platform.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Seeding database...');

        // ── 1. Create Demo Tenant ──────────────────────────────────────────
        $tenant = Tenant::create([
            'uuid'                      => Str::uuid(),
            'name'                      => 'TechStore India',
            'slug'                      => 'techstore-india',
            'domain'                    => 'techstore.local',
            'subscription_plan'         => 'professional',
            'subscription_status'       => 'active',
            'subscription_ends_at'      => now()->addYear(),
            'max_products'              => 1000,
            'max_users'                 => 50,
            'max_ai_requests_per_month' => 5000,
            'is_active'                 => true,
            'settings'                  => [
                'currency'     => 'INR',
                'timezone'     => 'Asia/Kolkata',
                'language'     => 'en',
                'tax_rate'     => 18,
                'notifications' => ['email' => true, 'sms' => false],
            ],
        ]);

        $this->command->info("✓ Tenant created: {$tenant->name}");

        // ── 2. Create Subscription Record ─────────────────────────────────
        Subscription::create([
            'tenant_id'              => $tenant->id,
            'plan'                   => 'professional',
            'status'                 => 'active',
            'payment_provider'       => 'stripe',
            'provider_subscription_id' => 'sub_demo_' . Str::random(10),
            'amount'                 => 4999.00,
            'currency'               => 'INR',
            'interval'               => 'monthly',
            'current_period_start'   => now(),
            'current_period_end'     => now()->addMonth(),
        ]);

        // ── 3. Create Users ────────────────────────────────────────────────
        $admin = User::create([
            'tenant_id'         => $tenant->id,
            'uuid'              => Str::uuid(),
            'name'              => 'Admin User',
            'email'             => 'admin@techstore.com',
            'password'          => Hash::make('password'),
            'role'              => 'admin',
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);

        User::create([
            'tenant_id'         => $tenant->id,
            'uuid'              => Str::uuid(),
            'name'              => 'Arjun Sharma',
            'email'             => 'owner@techstore.com',
            'password'          => Hash::make('password'),
            'role'              => 'store_owner',
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);

        User::create([
            'tenant_id'         => $tenant->id,
            'uuid'              => Str::uuid(),
            'name'              => 'Priya Singh',
            'email'             => 'staff@techstore.com',
            'password'          => Hash::make('password'),
            'role'              => 'staff',
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);

        $this->command->info('✓ Users created (admin, store_owner, staff)');

        // ── 4. Create Categories ───────────────────────────────────────────
        $categories = [];
        $categoryData = [
            ['name' => 'Electronics',    'slug' => 'electronics'],
            ['name' => 'Clothing',       'slug' => 'clothing'],
            ['name' => 'Home & Kitchen', 'slug' => 'home-kitchen'],
            ['name' => 'Sports',         'slug' => 'sports'],
            ['name' => 'Books',          'slug' => 'books'],
        ];

        foreach ($categoryData as $data) {
            $categories[] = Category::create([
                'tenant_id'  => $tenant->id,
                'name'       => $data['name'],
                'slug'       => $data['slug'],
                'is_active'  => true,
                'sort_order' => array_search($data, $categoryData) + 1,
            ]);
        }

        $this->command->info('✓ Categories created: ' . count($categories));

        // ── 5. Create Products ─────────────────────────────────────────────
        $productsData = [
            // Electronics
            ['name' => 'ASUS ROG Strix G16 Gaming Laptop',     'category' => 'Electronics', 'price' => 89999, 'sku' => 'ASUS-ROG-G16-001',  'stock' => 15],
            ['name' => 'Sony WH-1000XM5 Wireless Headphones',  'category' => 'Electronics', 'price' => 29990, 'sku' => 'SONY-WH-XM5-001',   'stock' => 42],
            ['name' => 'Apple iPhone 15 Pro Max 256GB',        'category' => 'Electronics', 'price' => 134900,'sku' => 'APPLE-IP15PM-256',   'stock' => 8],
            ['name' => 'Samsung 55" QLED 4K Smart TV',         'category' => 'Electronics', 'price' => 74990, 'sku' => 'SAMSUNG-QLED-55',    'stock' => 5],
            ['name' => 'Logitech MX Master 3S Mouse',          'category' => 'Electronics', 'price' => 9495,  'sku' => 'LOGI-MXM3S-001',    'stock' => 60],
            ['name' => 'Dell XPS 15 Laptop Core i9',           'category' => 'Electronics', 'price' => 159990,'sku' => 'DELL-XPS15-I9',     'stock' => 6],
            ['name' => 'Realme Buds Air 5 Pro TWS',            'category' => 'Electronics', 'price' => 5999,  'sku' => 'REALME-BAP5-001',   'stock' => 120],
            // Clothing
            ['name' => 'Nike Air Max 270 Running Shoes',       'category' => 'Clothing',    'price' => 10795, 'sku' => 'NIKE-AM270-001',    'stock' => 30],
            ['name' => 'Levi\'s 511 Slim Fit Jeans Dark Blue', 'category' => 'Clothing',    'price' => 3299,  'sku' => 'LEVIS-511-DB-001',  'stock' => 50],
            ['name' => 'Allen Solly Formal Shirt White L',     'category' => 'Clothing',    'price' => 1299,  'sku' => 'ASOLLY-FSW-L',      'stock' => 35],
            // Home & Kitchen
            ['name' => 'Instant Pot Duo 7-in-1 Pressure Cooker', 'category' => 'Home & Kitchen', 'price' => 8999, 'sku' => 'IPOT-DUO7-001', 'stock' => 25],
            ['name' => 'Philips Air Fryer HD9200',             'category' => 'Home & Kitchen', 'price' => 5999, 'sku' => 'PHIL-AF-HD9200',  'stock' => 18],
            ['name' => 'Milton Thermosteel Flask 1L',          'category' => 'Home & Kitchen', 'price' => 699,  'sku' => 'MILT-TSF-1L',     'stock' => 200],
            // Sports
            ['name' => 'Cosco Volleyball Size 4',              'category' => 'Sports',      'price' => 799,   'sku' => 'COSCO-VB-S4',      'stock' => 45],
            ['name' => 'Decathlon Yoga Mat 6mm',               'category' => 'Sports',      'price' => 999,   'sku' => 'DECA-YM-6MM',      'stock' => 80],
            ['name' => 'Nivia Storm Football Size 5',          'category' => 'Sports',      'price' => 899,   'sku' => 'NIVIA-SF-S5',      'stock' => 40],
            // Books
            ['name' => 'Clean Code by Robert C. Martin',       'category' => 'Books',       'price' => 699,   'sku' => 'BOOK-CC-RCM',      'stock' => 100],
            ['name' => 'Atomic Habits by James Clear',         'category' => 'Books',       'price' => 449,   'sku' => 'BOOK-AH-JC',       'stock' => 150],
            ['name' => 'The Lean Startup by Eric Ries',        'category' => 'Books',       'price' => 499,   'sku' => 'BOOK-LS-ER',       'stock' => 90],
            ['name' => 'System Design Interview Vol 2',        'category' => 'Books',       'price' => 1299,  'sku' => 'BOOK-SDI-V2',      'stock' => 60],
        ];

        $categoryMap = collect($categories)->keyBy('name');
        $products = [];

        foreach ($productsData as $index => $data) {
            $category = $categoryMap->get($data['category']);
            $product = Product::create([
                'tenant_id'   => $tenant->id,
                'category_id' => $category?->id,
                'uuid'        => Str::uuid(),
                'sku'         => $data['sku'],
                'name'        => $data['name'],
                'slug'        => Str::slug($data['name']) . '-' . ($index + 1),
                'description' => "High-quality {$data['name']} available at the best price.",
                'price'       => $data['price'],
                'cost_price'  => $data['price'] * 0.6,
                'is_active'   => true,
                'is_featured' => $index < 4,
                'sort_order'  => $index + 1,
                'tags'        => [$data['category'], Str::slug($data['name'])],
            ]);

            // Create inventory
            Inventory::create([
                'product_id'       => $product->id,
                'tenant_id'        => $tenant->id,
                'quantity'         => $data['stock'],
                'reserved_quantity'=> 0,
                'reorder_level'    => max(5, (int)($data['stock'] * 0.2)),
                'reorder_quantity' => max(10, (int)($data['stock'] * 0.5)),
            ]);

            $products[] = $product;
        }

        $this->command->info('✓ Products created: ' . count($products));

        // ── 6. Create Orders ───────────────────────────────────────────────
        $statuses    = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        $payStatuses = ['paid', 'paid', 'paid', 'pending', 'failed'];
        $customers   = [
            ['Rahul Verma',    'rahul.verma@email.com'],
            ['Sneha Patel',    'sneha.patel@email.com'],
            ['Amit Kumar',     'amit.kumar@email.com'],
            ['Kavya Reddy',    'kavya.reddy@email.com'],
            ['Ravi Shankar',   'ravi.shankar@email.com'],
            ['Pooja Mehta',    'pooja.mehta@email.com'],
            ['Suresh Nair',    'suresh.nair@email.com'],
            ['Divya Rao',      'divya.rao@email.com'],
            ['Vikram Singh',   'vikram.singh@email.com'],
            ['Ananya Gupta',   'ananya.gupta@email.com'],
        ];

        for ($i = 1; $i <= 50; $i++) {
            $customer     = $customers[($i - 1) % 10];
            $statusIndex  = array_rand($statuses);
            $status       = $statuses[$statusIndex];
            $payStatus    = $payStatuses[$statusIndex];
            $orderedAt    = now()->subDays(rand(1, 90));

            $order = Order::create([
                'tenant_id'       => $tenant->id,
                'uuid'            => Str::uuid(),
                'order_number'    => 'ORD-' . date('Y') . '-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'customer_name'   => $customer[0],
                'customer_email'  => $customer[1],
                'customer_phone'  => '+91' . rand(7000000000, 9999999999),
                'shipping_address'=> [
                    'street'  => rand(1, 500) . ' ' . 'Main Street',
                    'city'    => 'Mumbai',
                    'state'   => 'Maharashtra',
                    'pincode' => '400001',
                    'country' => 'India',
                ],
                'billing_address' => [
                    'street'  => rand(1, 500) . ' ' . 'Main Street',
                    'city'    => 'Mumbai',
                    'state'   => 'Maharashtra',
                    'pincode' => '400001',
                    'country' => 'India',
                ],
                'status'          => $status,
                'payment_method'  => ['credit_card', 'upi', 'net_banking'][rand(0, 2)],
                'payment_status'  => $payStatus,
                'payment_reference'=> 'PAY-' . Str::random(12),
                'tax_amount'      => 0,
                'shipping_amount' => rand(0, 1) ? 0 : 99,
                'discount_amount' => 0,
                'subtotal'        => 0,
                'total_amount'    => 0,
                'ordered_at'      => $orderedAt,
                'shipped_at'      => in_array($status, ['shipped', 'delivered']) ? $orderedAt->addDays(1) : null,
                'delivered_at'    => $status === 'delivered' ? $orderedAt->addDays(5) : null,
            ]);

            // Create order items (1-3 products per order)
            $selectedProducts = collect($products)->random(rand(1, 3));
            $subtotal = 0;

            foreach ($selectedProducts as $product) {
                $qty        = rand(1, 3);
                $unitPrice  = $product->price;
                $totalPrice = $qty * $unitPrice;
                $subtotal  += $totalPrice;

                OrderItem::create([
                    'order_id'     => $order->id,
                    'product_id'   => $product->id,
                    'tenant_id'    => $tenant->id,
                    'product_name' => $product->name,
                    'product_sku'  => $product->sku,
                    'quantity'     => $qty,
                    'unit_price'   => $unitPrice,
                    'total_price'  => $totalPrice,
                ]);
            }

            $taxAmount   = round($subtotal * 0.18, 2);
            $totalAmount = $subtotal + $taxAmount + $order->shipping_amount;
            $order->update([
                'subtotal'     => $subtotal,
                'tax_amount'   => $taxAmount,
                'total_amount' => $totalAmount,
            ]);
        }

        $this->command->info('✓ Orders created: 50');
        $this->command->info('');
        $this->command->info('🎉 Database seeded successfully!');
        $this->command->info('');
        $this->command->info('  Admin:      admin@techstore.com   / password');
        $this->command->info('  Owner:      owner@techstore.com   / password');
        $this->command->info('  Staff:      staff@techstore.com   / password');
    }
}
