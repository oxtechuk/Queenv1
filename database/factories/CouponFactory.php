<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper(fake()->unique()->bothify('QS####')),
            'type' => 'percent',
            'value' => 10,
            'applies_to' => 'all',
            'first_order_only' => false,
            'used_count' => 0,
            'is_active' => true,
        ];
    }

    public function fixed(float $amount = 50): static
    {
        return $this->state(['type' => 'fixed', 'value' => $amount]);
    }

    public function freeShipping(): static
    {
        return $this->state(['type' => 'free_shipping', 'value' => 0]);
    }

    public function expired(): static
    {
        return $this->state(['ends_at' => now()->subDay()]);
    }
}
