<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PaymentVerificationController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('payment_method');
            $table->string('payment_status');
            $table->timestamps();
        });

        Schema::create('payment_verification', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('payment_verification');
        Schema::dropIfExists('transactions');

        parent::tearDown();
    }

    public function test_transaction_can_only_be_verified_once(): void
    {
        $transactionId = DB::table('transactions')->insertGetId([
            'payment_method' => 'cashier_payment',
            'payment_status' => 'unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cashier = new User;
        $cashier->setAttribute('id', 42);

        $request = Request::create(
            "/api/payment-verifications/{$transactionId}",
            'POST',
        );
        $request->setUserResolver(static fn () => $cashier);

        $controller = app(PaymentVerificationController::class);
        $firstResponse = $controller->store($request, $transactionId);
        $secondResponse = $controller->store($request, $transactionId);

        $this->assertSame(201, $firstResponse->getStatusCode());
        $this->assertSame(409, $secondResponse->getStatusCode());
        $this->assertDatabaseCount('payment_verification', 1);
        $this->assertDatabaseHas('payment_verification', [
            'transaction_id' => $transactionId,
            'verified_by' => 42,
            'payment_method' => 'cashier_payment',
        ]);
        $this->assertDatabaseHas('transactions', [
            'id' => $transactionId,
            'payment_status' => 'paid',
        ]);
    }
}
