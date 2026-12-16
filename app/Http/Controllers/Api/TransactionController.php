<?php

namespace App\Http\Controllers\Api;

use App\Models\Transactions;
use App\Http\Controllers\Controller;
use App\Helpers\ApiMessage;
use App\Models\Products;
use App\Models\ProductSize;
use App\Models\TransactionDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {

            $transactions = Transactions::with([
                'transactionDetails.product',
                'paymentVerification.user',
            ])->orderBy('created_at', 'desc')
                ->paginate(10);
            return ApiMessage::success('Success get transactions', $transactions, 200);
        } catch (\Throwable $th) {
            return ApiMessage::error($th->getMessage(), 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $request->merge([
                'order_type' => $request->input('order_type', 'dine_in'),
            ]);

            $request->validate([
                'customer_name' => 'required|string|max:100',
                'order_type' => 'required|in:dine_in,takeaway',
                'table_number' => 'required_if:order_type,dine_in|nullable|numeric',
                'payment_method' => 'required|in:cashier_payment,self_payment',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.size_id' => 'required|integer|exists:product_sizes,id',
                'items.*.qty' => 'required|integer|min:1',
            ]);

            $result = DB::transaction(function () use ($request) {

                // check all stock first
                foreach ($request->items as $item) {
                    $product = Products::where('id', $item['product_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$product) {
                        throw new \Exception(
                            "Product with ID {$item['product_id']} not found."
                        );
                    }

                    $size = ProductSize::where('id', $item['size_id'])
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();

                    if (!$size) {
                        throw new \Exception(
                            "Selected size is not available for {$product->product_name}."
                        );
                    }

                    if ($size->stock < $item['qty']) {
                        throw new \Exception(
                            "Only {$size->stock} {$size->size} portions of {$product->product_name} available."
                        );
                    }
                }

                //   Determine queue period
                $now = Carbon::now('Asia/Dili');

                if ($now->hour < 8) {
                    // Before 08:00 → belongs to previous queue day
                    $queueDate = $now->copy()->subDay()->toDateString();
                } else {
                    // 08:00 onwards → belongs to today
                    $queueDate = $now->toDateString();
                }
                //get next queue number
                $lockKey = (int) Carbon::parse($queueDate)->format('Ymd');

                DB::select('SELECT pg_advisory_xact_lock(?)', [$lockKey]);

                $lastQueue = Transactions::whereDate('queue_date', $queueDate)
                    ->max('queue_number');

                $queueNumber = ($lastQueue ?? 0) + 1;
                //create transaction
                $transaction = Transactions::create([
                    'customer_name' => $request->customer_name,
                    'table_number' => $request->order_type === 'dine_in'
                        ? $request->table_number
                        : null,
                    'order_type' => $request->order_type,
                    'total_price' => 0,
                    'payment_method' => $request->payment_method,
                    'payment_status' => 'unpaid',
                    'kitchen_status' => 'pending',
                    // 'status' => 'pending',
                    'customer_token' => $request->customer_token,
                    'queue_number' => $queueNumber,
                    'queue_date' => $queueDate,
                ]);

                $total = 0;

                // create detail + reduce stock
                foreach ($request->items as $item) {

                    $product = Products::where('id', $item['product_id'])
                        ->lockForUpdate()
                        ->first();

                    $size = ProductSize::where('id', $item['size_id'])
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $subtotal = $size->price * $item['qty'];

                    TransactionDetails::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $product->id,
                        'qty' => $item['qty'],
                        'price' => $size->price,
                        'subtotal' => $subtotal,
                    ]);

                    $size->decrement('stock', $item['qty']);
                    $product->decrement('stock', $item['qty']);

                    $total += $subtotal;
                }

                //update total
                $transaction->update([
                    'total_price' => $total,
                ]);

                return $transaction->load('transactionDetails.product');
            });

            return ApiMessage::success(
                'Transaction created successfully',
                $result,
                201
            );
        } catch (\Throwable $th) {

            if (
                str_contains(
                    strtolower($th->getMessage()),
                    'available'
                )
            ) {
                return ApiMessage::error(
                    $th->getMessage(),
                    409
                );
            }

            return ApiMessage::error(
                $th->getMessage(),
                500
            );
        }
    }


    public function show(string $id)
    {
        try {
            $transaction = Transactions::with(['transactionDetails.product'])->find($id);

            if (!$transaction) {
                return ApiMessage::error('Error', 'Transaction not found', 404);
            }
            return ApiMessage::success('Success', $transaction, 200);
        } catch (\Throwable $th) {
            return ApiMessage::error($th->getMessage(), 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $transaction = Transactions::findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'required_without:kitchen_status|string|max:100',
            'kitchen_status' => [
                'required_without:customer_name',
                'in:pending,cooking,ready,served',
            ],
        ]);

        $transaction->update($validated);

        return ApiMessage::success(
            'Transaction updated',
            $transaction,
            200
        );
    }

    public function destroy(string $id)
    {
        try {
            $transaction = Transactions::find($id);
            if (!$transaction) {
                return ApiMessage::error('Error', 'Transaction not found', 404);
            }
            $transaction->delete();

            return ApiMessage::success('Transaction successfully deleted', null, 200);
        } catch (\Throwable $th) {
            return ApiMessage::error($th->getMessage(), 500);
        }
    }

    public function myOrders($token)
    {
        $orders = Transactions::with([
            'transactionDetails.product'
        ])
            ->where('customer_token', $token)
            ->latest()
            ->get();

        return response()->json([
            'message' => 'My Orders',
            'data' => $orders
        ]);
    }


    public function kitchenOrders()
    {
        try {
            $transactions = Transactions::with([
                'transactionDetails.product'
            ])
                ->whereIn('kitchen_status', [
                    'pending',
                    'cooking',
                    'ready',
                ])
                ->orderBy('created_at', 'asc')
                ->get();

            return ApiMessage::success(
                'Success get kitchen orders',
                $transactions,
                200
            );
        } catch (\Throwable $th) {
            return ApiMessage::error(
                $th->getMessage(),
                500
            );
        }
    }

    public function report()
    {
        $transactions = Transactions::with([
            'transactionDetails.product'
        ])->get();

        return response()->json([
            'status' => 'success',
            'data' => $transactions
        ]);
    }

    public function analytics()
    {
        $transactions = Transactions::with('transactionDetails.product')
            ->where('payment_status', 'paid')
            ->get();

        return response()->json([
            'data' => $transactions
        ]);
    }

    public function cashierDashboard(Request $request)
    {
        $validated = $request->validate([
            'date' => 'sometimes|required|date_format:Y-m-d|before_or_equal:today',
        ]);
        $date = $validated['date'] ?? Carbon::today(config('app.timezone'))->toDateString();

        try {
            $totals = Transactions::query()
                ->whereDate('created_at', $date)
                ->selectRaw(
                    'COUNT(*) as total_orders,
                    COALESCE(SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END), 0) as paid_count,
                    COALESCE(SUM(CASE WHEN payment_status = ? THEN total_price ELSE 0 END), 0) as paid_amount,
                    COALESCE(SUM(CASE WHEN payment_status = ? THEN 0 ELSE 1 END), 0) as unpaid_count,
                    COALESCE(SUM(CASE WHEN payment_status = ? THEN 0 ELSE total_price END), 0) as unpaid_amount',
                    ['paid', 'paid', 'paid', 'paid']
                )
                ->first();

            return ApiMessage::success('Success get cashier daily summary', [
                'date' => $date,
                'total_orders' => (int) $totals->total_orders,
                'paid' => [
                    'count' => (int) $totals->paid_count,
                    'amount' => (float) $totals->paid_amount,
                ],
                'unpaid' => [
                    'count' => (int) $totals->unpaid_count,
                    'amount' => (float) $totals->unpaid_amount,
                ],
            ]);
        } catch (\Throwable $th) {
            return ApiMessage::error($th->getMessage(), null, 500);
        }
    }
}
