<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        $secret = (string) config('services.payment_webhook.secret');
        $signature = (string) $this->header('X-Signature');

        abort_if($secret === '' || $signature === '', 401, 'Invalid payment signature.');

        $expected = hash_hmac('sha256', $this->getContent(), $secret);
        abort_unless(hash_equals($expected, $signature), 401, 'Invalid payment signature.');

        return true;
    }

    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'transaction_id' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ];
    }
}
