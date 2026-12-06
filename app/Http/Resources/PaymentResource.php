<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'phone' => $this->maskedPhone(),
            'amount' => $this->amount,
            'currency' => 'KES',
            'account_reference' => $this->account_reference,
            'description' => $this->description,
            'status' => $this->status->value,
            'mpesa_receipt_number' => $this->mpesa_receipt_number,
            'result_code' => $this->result_code,
            'result_desc' => $this->result_desc,
            'checkout_request_id' => $this->checkout_request_id,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function maskedPhone(): string
    {
        // 254712345678 -> 2547****5678
        return substr($this->phone, 0, 4).'****'.substr($this->phone, -4);
    }
}
