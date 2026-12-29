<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStorageService
{
    public function __construct(
        private OrderValidationService $validation
    ) {}

    public function store(array $data): Order
    {
        $result = $this->validation->validate($data);

        if (!$result['valid']) {
            throw ValidationException::withMessages(
                $result['errors']
            );
        }

        return DB::transaction(function () use ($data) {
            $order = Order::create([
                'supplier' => $data['supplier'],
                'delivery_date' => $data['delivery_date'],
                'notes' => $data['notes'],
            ]);

            $order->items()->createMany($data['items']);

            return $order->load('items');
        });
    }
}
