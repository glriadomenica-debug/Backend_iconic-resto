<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\TransactionController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KitchenOrdersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('kitchen_status');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->string('image')->nullable();
            $table->timestamps();
        });

        Schema::create('transaction_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('qty');
            $table->decimal('price', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('transaction_details');
        Schema::dropIfExists('products');
        Schema::dropIfExists('transactions');

        parent::tearDown();
    }

    public function test_kitchen_orders_include_ready_to_serve_but_exclude_served(): void
    {
        foreach (['pending', 'cooking', 'ready', 'served'] as $status) {
            DB::table('transactions')->insert([
                'kitchen_status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = app(TransactionController::class)->kitchenOrders();
        $statuses = array_column($response->getData(true)['data'], 'kitchen_status');

        $this->assertSame(['pending', 'cooking', 'ready'], $statuses);
    }

    public function test_ready_order_can_be_marked_as_served(): void
    {
        $transactionId = DB::table('transactions')->insertGetId([
            'kitchen_status' => 'ready',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request = Request::create(
            "/api/transactions/{$transactionId}",
            'PUT',
            ['kitchen_status' => 'served'],
        );
        $response = app(TransactionController::class)->update(
            $request,
            $transactionId,
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseHas('transactions', [
            'id' => $transactionId,
            'kitchen_status' => 'served',
        ]);
    }
}
