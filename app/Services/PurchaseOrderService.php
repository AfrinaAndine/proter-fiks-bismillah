<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PurchaseOrderService
{
    public function create(array $data, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $actor): PurchaseOrder {
            $order = PurchaseOrder::create([
                'supplier_code' => $data['supplier_code'],
                'order_date' => $data['order_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'open',
                'created_by' => $actor->getKey(),
            ]);
            $order->details()->createMany($data['items']);
            return $order->load('supplier', 'details.product');
        });
    }
}
