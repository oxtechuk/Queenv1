<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 150, 1500);

        return [
            'number' => 'QS-'.Str::upper(fake()->unique()->bothify('######')),
            'customer_name' => fake()->name(),
            'phone' => '05'.fake()->numerify('########'),
            'email' => fake()->safeEmail(),
            'city_name' => 'الرياض',
            'address' => fake()->streetAddress(),
            'payment_method' => 'card',
            'payment_status' => 'pending',
            'status' => 'pending',
            'subtotal' => $subtotal,
            'discount' => 0,
            'shipping' => 35,
            'total' => $subtotal + 35,
            'currency' => 'د.إ',
        ];
    }

    public function paid(): static
    {
        return $this->state(['payment_status' => 'paid', 'status' => 'confirmed']);
    }
}
