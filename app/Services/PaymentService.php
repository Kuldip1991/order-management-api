<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function record(array $data): bool
    {
        return DB::transaction(function () use ($data): bool {
            if (PaymentTransaction::where('transaction_id', $data['transaction_id'])->exists()) {
                return false;
            }

            $order = Order::whereKey($data['order_id'])->lockForUpdate()->firstOrFail();

            if ((int) round((float) $order->total_amount * 100) !== (int) round((float) $data['amount'] * 100)) {
                throw ValidationException::withMessages([
                    'amount' => ['The payment amount does not match the order total.'],
                ]);
            }

            if ($order->status !== OrderStatus::PENDING) {
                throw ValidationException::withMessages([
                    'order_id' => ['Only pending orders can be paid.'],
                ]);
            }

            PaymentTransaction::create([
                'order_id' => $order->id,
                'transaction_id' => $data['transaction_id'],
                'amount' => $data['amount'],
            ]);
            $order->update(['status' => OrderStatus::PAID]);

            return true;
        }, attempts: 3);
    }
}
