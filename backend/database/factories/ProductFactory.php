<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name  = $this->faker->unique()->words(3, true);
        $price = $this->faker->randomFloat(2, 199, 149999);

        return [
            'tenant_id'       => Tenant::factory(),
            'category_id'     => null,
            'uuid'            => Str::uuid(),
            'sku'             => strtoupper(Str::random(4)) . '-' . rand(1000, 9999),
            'name'            => ucwords($name),
            'slug'            => Str::slug($name) . '-' . Str::random(4),
            'description'     => $this->faker->paragraph(3),
            'ai_description'  => null,
            'price'           => $price,
            'compare_price'   => $price * 1.2,
            'cost_price'      => $price * 0.6,
            'images'          => [],
            'tags'            => $this->faker->words(3),
            'attributes'      => [],
            'seo_title'       => ucwords($name) . ' | Best Price',
            'seo_description' => $this->faker->sentence(15),
            'seo_keywords'    => implode(', ', $this->faker->words(5)),
            'is_active'       => true,
            'is_featured'     => $this->faker->boolean(20),
            'sort_order'      => rand(1, 100),
        ];
    }

    /**
     * Indicate that the product is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    /**
     * Indicate that the product is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => ['is_featured' => true]);
    }

    /**
     * Assign product to an existing tenant.
     */
    public function forTenant(Tenant $tenant): static
    {
        return $this->state(fn (array $attributes) => ['tenant_id' => $tenant->id]);
    }
}
