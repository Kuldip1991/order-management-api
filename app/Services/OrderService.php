<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Jobs\SendOrderConfirmation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function place(User $user, array $requestedItems): Order
    {
        $order = DB::transaction(function () use ($user, $requestedItems): Order {
            $items = collect($requestedItems)->sortBy('product_id');
            $products = [];
            $totalCents = 0;

            foreach ($items as $item) {
                $product = Product::query()
                    ->whereKey($item['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $product || ! $product->status) {
                    throw ValidationException::withMessages([
                        'items' => ['One or more products are unavailable.'],
                    ]);
                }

                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Insufficient stock for product {$product->sku}."],
                    ]);
                }

                $priceCents = (int) round(((float) $product->price) * 100);
                $lineCents = $priceCents * (int) $item['quantity'];
                $totalCents += $lineCents;
                $products[] = [$product, (int) $item['quantity'], $priceCents, $lineCents];
            }

            $order = Order::create([
                'user_id' => $user->id,
                'total_amount' => number_format($totalCents / 100, 2, '.', ''),
                'status' => OrderStatus::PENDING,
            ]);

            foreach ($products as [$product, $quantity, $priceCents, $lineCents]) {
                $product->decrement('stock_quantity', $quantity);
                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => number_format($priceCents / 100, 2, '.', ''),
                    'line_total' => number_format($lineCents / 100, 2, '.', ''),
                ]);
            }

            return $order;
        }, attempts: 3);

        SendOrderConfirmation::dispatch($order->id)->afterCommit();

        return $order->load('items.product');
    }
}
