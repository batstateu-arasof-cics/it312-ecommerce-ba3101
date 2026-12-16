<?php

namespace Tests\Feature\Dashboard;

use App\Contracts\ReportServiceInterface;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStretchTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_filtered_sales_report_exports_as_csv(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $this->createOrder($customer, Order::PAID, 150, '2026-06-10');
        $this->createOrder($customer, Order::CANCELLED, 400, '2026-06-12');

        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $response = $this->actingAs($admin)
            ->get(route('admin.reports.sales.export', [
                'from' => '2026-06-05',
                'to' => '2026-06-15',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition', 'attachment; filename="sales-report.csv"');

        $this->assertSame(
            "From,To,\"Total sales\",\"Order count\"\n2026-06-05,2026-06-15,150.00,1\n",
            $response->getContent()
        );
    }

    public function test_admin_menu_is_shared_and_customers_cannot_access_admin_pages(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
        $this->get(route('admin.reports.sales.export'))
            ->assertForbidden();

        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Dashboard')
            ->assertSeeText('Sales report')
            ->assertSee(route('admin.dashboard'), false)
            ->assertSee(route('admin.reports.sales'), false);

        $this->get(route('admin.reports.sales', [
            'from' => '2026-06-05',
            'to' => '2026-06-15',
        ]))
            ->assertOk()
            ->assertSeeText('Dashboard')
            ->assertSeeText('Sales report')
            ->assertSee('from=2026-06-05&amp;to=2026-06-15', false);
    }

    public function test_dashboard_figures_match_non_cancelled_orders(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $this->createOrder($customer, Order::PAID, 125, '2026-06-10');
        $this->createOrder($customer, Order::CANCELLED, 400, '2026-06-12');

        $summary = app(ReportServiceInterface::class)->salesSummary();
        $this->assertSame(125.0, $summary['total_sales']);
        $this->assertSame(1, $summary['order_count']);

        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('₱125.00')
            ->assertSeeInOrder(['Orders', '1', 'Low stock']);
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
