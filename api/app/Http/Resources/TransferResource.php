<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'customerId'  => $this->customer_id,
            'recipientId' => $this->recipient_id,
            'amount'      => $this->amount,
            'fee'         => $this->fee,
            'total'       => $this->total,
            'currency'    => 'USD',
            'status'      => $this->status,
            'createdAt'   => $this->created_at?->toIso8601String(),
            'updatedAt'   => $this->updated_at?->toIso8601String(),
        ];
    }
}