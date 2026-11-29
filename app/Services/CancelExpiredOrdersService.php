<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class CancelExpiredOrdersService
{
    public function cancelExpired(): int
    {
        $cancelled = 0;
        $cutoff = now()->subMinutes(30);

        Order::query()
            ->where('status', OrderStatus::PENDING->value)
            ->where('created_at', '<', $cutoff)
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($orders) use (&$cancelled): void {
                foreach ($orders as $candidate) {
                    $didCancel = DB::transaction(function () use ($candidate): bool {
                        $order = Order::whereKey($candidate->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $order || $order->status !== OrderStatus::PENDING) {
                            return false;
                        }

                        foreach ($order->items as $item) {
                            $product = $item->product()->withTrashed()->lockForUpdate()->first();
                            if ($product) {
                                $product->increment('stock_quantity', $item->quantity);
                            }
                        }

                        $order->update(['status' => OrderStatus::CANCELLED]);

                        return true;
                    }, attempts: 3);

                    $cancelled += (int) $didCancel;
                }
            });

        return $cancelled;
    }
}
