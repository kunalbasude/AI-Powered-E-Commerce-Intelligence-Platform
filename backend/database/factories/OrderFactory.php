<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal       = $this->faker->randomFloat(2, 499, 99999);
        $taxAmount      = round($subtotal * 0.18, 2);
        $shippingAmount = $this->faker->boolean(60) ? 0 : 99;
        $totalAmount    = $subtotal + $taxAmount + $shippingAmount;
        $orderedAt      = $this->faker->dateTimeBetween('-90 days', 'now');

        $status     = $this->faker->randomElement(['pending', 'processing', 'shipped', 'delivered', 'cancelled']);
        $payStatus  = match ($status) {
            'delivered', 'shipped' => 'paid',
            'cancelled'            => $this->faker->randomElement(['paid', 'refunded', 'failed']),
            default                => $this->faker->randomElement(['pending', 'paid']),
        };

        return [
            'tenant_id'         => Tenant::factory(),
            'uuid'              => Str::uuid(),
            'order_number'      => 'ORD-' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT),
            'customer_name'     => $this->faker->name(),
            'customer_email'    => $this->faker->safeEmail(),
            'customer_phone'    => '+91' . rand(7000000000, 9999999999),
            'shipping_address'  => [
                'street'  => $this->faker->streetAddress(),
                'city'    => $this->faker->city(),
                'state'   => $this->faker->state(),
                'pincode' => $this->faker->numerify('######'),
                'country' => 'India',
            ],
            'billing_address'   => [
                'street'  => $this->faker->streetAddress(),
                'city'    => $this->faker->city(),
                'state'   => $this->faker->state(),
                'pincode' => $this->faker->numerify('######'),
                'country' => 'India',
            ],
            'status'            => $status,
            'payment_method'    => $this->faker->randomElement(['credit_card', 'upi', 'net_banking', 'cash_on_delivery']),
            'payment_status'    => $payStatus,
            'payment_reference' => 'PAY-' . Str::random(12),
            'subtotal'          => $subtotal,
            'tax_amount'        => $taxAmount,
            'shipping_amount'   => $shippingAmount,
            'discount_amount'   => 0,
            'total_amount'      => $totalAmount,
            'ordered_at'        => $orderedAt,
            'shipped_at'        => in_array($status, ['shipped', 'delivered'])
                ? (clone $orderedAt)->modify('+1 day')
                : null,
            'delivered_at'      => $status === 'delivered'
                ? (clone $orderedAt)->modify('+5 days')
                : null,
        ];
    }

    /**
     * State: pending order.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'         => 'pending',
            'payment_status' => 'pending',
        ]);
    }

    /**
     * State: delivered order.
     */
    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'         => 'delivered',
            'payment_status' => 'paid',
            'shipped_at'     => now()->subDays(5),
            'delivered_at'   => now()->subDays(1),
        ]);
    }

    /**
     * Assign order to specific tenant.
     */
    public function forTenant(Tenant $tenant): static
    {
        return $this->state(fn (array $attributes) => ['tenant_id' => $tenant->id]);
    }
}
