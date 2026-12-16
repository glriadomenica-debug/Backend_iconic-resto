<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\TransactionController;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CashierDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('payment_status');
            $table->decimal('total_price', 10, 2);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('transactions');

        parent::tearDown();
    }

    public function test_daily_summary_separates_verified_and_unpaid_amounts(): void
    {
        $today = Carbon::today(config('app.timezone'));

        foreach ([
            ['paid', 12.50, $today->copy()->setTime(9, 0)],
            ['paid', 7.50, $today->copy()->setTime(10, 0)],
            ['unpaid', 30.00, $today->copy()->setTime(11, 0)],
            ['failed', 5.00, $today->copy()->setTime(12, 0)],
            ['paid', 99.00, $today->copy()->subDay()],
        ] as [$status, $amount, $createdAt]) {
            DB::table('transactions')->insert([
                'payment_status' => $status,
                'total_price' => $amount,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $response = app(TransactionController::class)->cashierDashboard();
        $data = $response->getData(true)['data'];

        $this->assertSame($today->toDateString(), $data['date']);
        $this->assertSame(4, $data['total_orders']);
        $this->assertSame(2, $data['paid']['count']);
        $this->assertEquals(20, $data['paid']['amount']);
        $this->assertSame(2, $data['unpaid']['count']);
        $this->assertEquals(35, $data['unpaid']['amount']);
    }
}
