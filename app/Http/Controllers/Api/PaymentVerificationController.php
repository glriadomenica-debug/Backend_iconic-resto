<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentVerification;
use App\Models\Transactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentVerificationController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, $transactionId)
    {
        $paymentVerification = DB::transaction(function () use ($request, $transactionId) {
            $transaction = Transactions::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            if (
                $transaction->payment_status === 'paid'
                || $transaction->paymentVerification()->exists()
            ) {
                return null;
            }

            $paymentVerification = PaymentVerification::create([
                'transaction_id' => $transaction->id,
                'verified_by' => $request->user()?->getAuthIdentifier(),
                'verified_at' => now(),
                'payment_method' => $transaction->payment_method,
            ]);

            $transaction->update([
                'payment_status' => 'paid',
            ]);

            return $paymentVerification;
        });

        if ($paymentVerification === null) {
            return response()->json([
                'message' => 'Payment already verified',
            ], 409);
        }

        return response()->json([
            'message' => 'Payment verified successfully',
            'data' => $paymentVerification,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($transactionId)
    {
        $paymentVerification = PaymentVerification::where('transaction_id', $transactionId)->first();

        if (!$paymentVerification) {
            return response()->json([
                'message' => 'Payment verification not found'
            ], 404);
        }

        return response()->json($paymentVerification);
    }
}
