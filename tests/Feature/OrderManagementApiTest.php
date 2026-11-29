<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Jobs\SendOrderConfirmation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_placing_an_order_reduces_product_stock(): void
    {
        Queue::fake();
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['stock_quantity' => 5, 'price' => '12.50']);

        $response = $this->actingAs($customer, 'sanctum')->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.total_amount', '25.00')
            ->assertJsonPath('data.items.0.unit_price', '12.50');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 3]);
        $this->assertDatabaseHas('orders', ['user_id' => $customer->id, 'status' => OrderStatus::PENDING->value]);
        Queue::assertPushed(SendOrderConfirmation::class, fn ($job) => $job->orderId === $response->json('data.id'));
    }

    public function test_ordering_more_than_available_stock_returns_422_without_changing_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['stock_quantity' => 1]);

        $this->actingAs($customer, 'sanctum')->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertUnprocessable();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($customer, 'sanctum')
            ->getJson("/api/orders/{$order->id}")
            ->assertForbidden();
    }

    public function test_payment_webhook_rejects_bad_signatures_and_is_idempotent(): void
    {
        config(['services.payment_webhook.secret' => 'test-webhook-secret']);
        $customer = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'total_amount' => '18.50',
            'status' => OrderStatus::PENDING,
        ]);
        $payload = [
            'order_id' => $order->id,
            'transaction_id' => 'gateway-transaction-1',
            'amount' => '18.50',
        ];
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        $this->call('POST', '/api/webhooks/payment', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => 'invalid',
        ], $body)->assertUnauthorized();

        $signature = hash_hmac('sha256', $body, 'test-webhook-secret');
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => $signature];
        $this->call('POST', '/api/webhooks/payment', [], [], [], $server, $body)->assertOk();
        $this->call('POST', '/api/webhooks/payment', [], [], [], $server, $body)->assertOk();

        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => OrderStatus::PAID->value]);
    }
}
