<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendOrderConfirmation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $orderId)
    {
    }

    public function handle(): void
    {
        $order = Order::with('user', 'items.product')->findOrFail($this->orderId);

        Mail::raw(
            "Your order #{$order->id} has been received. Total: {$order->total_amount}.",
            function ($message) use ($order): void {
                $message->to($order->user->email)
                    ->subject("Order confirmation #{$order->id}");
            }
        );
    }
}
