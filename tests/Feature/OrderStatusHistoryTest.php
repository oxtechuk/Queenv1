<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStatusHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_and_payment_changes_are_recorded_with_the_acting_admin(): void
    {
        $order = Order::factory()->create();
        $admin = User::factory()->staff()->create();

        $this->actingAs($admin);
        $order->update(['status' => 'confirmed', 'payment_status' => 'paid']);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $admin->id,
            'field' => 'status',
            'from_value' => 'pending',
            'to_value' => 'confirmed',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $admin->id,
            'field' => 'payment_status',
            'from_value' => 'pending',
            'to_value' => 'paid',
        ]);
    }

    public function test_unrelated_order_updates_add_no_history(): void
    {
        $order = Order::factory()->create();

        $order->update(['tracking_number' => 'SMSA123']);

        $this->assertSame(1, $order->statusHistory()->count());
    }
}
