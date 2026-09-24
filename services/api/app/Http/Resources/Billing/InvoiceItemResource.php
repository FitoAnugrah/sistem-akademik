<?php

namespace App\Http\Resources\Billing;

use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InvoiceItem
 */
class InvoiceItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'description' => $this->description,
            'quantity' => (int) $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'total' => (float) $this->total,
            'formatted_unit_price' => 'Rp ' . number_format((float) $this->unit_price, 0, ',', '.'),
            'formatted_total' => 'Rp ' . number_format((float) $this->total, 0, ',', '.'),
        ];
    }
}
