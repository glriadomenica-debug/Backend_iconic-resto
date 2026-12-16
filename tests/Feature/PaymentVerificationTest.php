<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PaymentVerificationController;
use App\Http\Controllers\Api\UserController;
use App\Models\Transactions;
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

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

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
        Schema::dropIfExists('users');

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

    public function test_transaction_can_load_the_name_of_its_payment_verifier(): void
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Cashier One',
        ]);
        $transactionId = DB::table('transactions')->insertGetId([
            'payment_method' => 'cashier_payment',
            'payment_status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('payment_verification')->insert([
            'transaction_id' => $transactionId,
            'verified_by' => $userId,
            'verified_at' => now(),
            'payment_method' => 'cashier_payment',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $transaction = Transactions::with('paymentVerification.user')
            ->findOrFail($transactionId);

        $this->assertSame(
            'Cashier One',
            $transaction->paymentVerification->user->name,
        );
    }

    public function test_user_with_verified_payments_cannot_be_deleted(): void
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Cashier One',
        ]);
        $transactionId = DB::table('transactions')->insertGetId([
            'payment_method' => 'cashier_payment',
            'payment_status' => 'paid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('payment_verification')->insert([
            'transaction_id' => $transactionId,
            'verified_by' => $userId,
            'verified_at' => now(),
            'payment_method' => 'cashier_payment',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = app(UserController::class)->destroy((string) $userId);

        $this->assertSame(409, $response->getStatusCode());
        $this->assertDatabaseHas('users', ['id' => $userId]);
    }
}
