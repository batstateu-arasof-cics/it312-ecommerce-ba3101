<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSalesReportTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_can_filter_sales_by_date_and_cancelled_orders_are_excluded(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $this->createOrder($customer, Order::PAID, 150, '2026-06-10');
        $this->createOrder($customer, Order::PENDING, 300, '2026-06-01');
        $this->createOrder($customer, Order::CANCELLED, 400, '2026-06-12');

        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.reports.sales', ['from' => '2026-06-05', 'to' => '2026-06-15']))
            ->assertOk()
            ->assertSeeText('Sales report')
            ->assertSee('value="2026-06-05"', false)
            ->assertSee('value="2026-06-15"', false)
            ->assertSeeText('₱150.00')
            ->assertSeeText('1');
    }

    public function test_date_range_bounds_can_be_used_independently(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reports.sales', ['to' => '2026-06-15']))
            ->assertOk();

        $this->get(route('admin.reports.sales', ['from' => '2026-06-05']))
            ->assertOk();
    }

    public function test_end_date_cannot_precede_start_date(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reports.sales', ['from' => '2026-06-15', 'to' => '2026-06-05']))
            ->assertSessionHasErrors('to');
    }

    public function test_only_admins_can_open_the_sales_report(): void
    {
        $this->get(route('admin.reports.sales'))->assertRedirect(route('login'));

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $this->actingAs($customer)
            ->get(route('admin.reports.sales'))
            ->assertForbidden();
    }

    private function createOrder(User $customer, string $status, int $total, string $date): Order
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => $total,
            'total' => $total,
        ]);
        $order->forceFill([
            'created_at' => $date.' 12:00:00',
            'updated_at' => $date.' 12:00:00',
        ])->save();

        return $order;
    }
}
