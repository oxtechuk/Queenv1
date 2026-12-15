<?php

namespace Database\Factories;

use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name_ar' => 'عرض '.fake()->numberBetween(1, 99),
            'name_en' => 'Offer '.fake()->numberBetween(1, 99),
            'type' => 'percent',
            'value' => 15,
            'applies_to' => 'all',
            'is_flash_sale' => false,
            'combinable_with_coupons' => true,
            'priority' => 0,
            'is_active' => true,
        ];
    }

    public function scheduled(?string $startsAt, ?string $endsAt): static
    {
        return $this->state(['starts_at' => $startsAt, 'ends_at' => $endsAt]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
