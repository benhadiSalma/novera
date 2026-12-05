<?php

namespace Tests\Feature;

use App\Services\OrderValidationService;
use Tests\TestCase;

class OrderValidationServiceTest extends TestCase
{
    private function validOrder(): array
    {
        return [
            'supplier' => 'Atlas Food',
            'delivery_date' => '2026-12-10',
            'notes' => null,
            'items' => [
                [
                    'product' => 'tomatoes',
                    'quantity' => 15,
                    'unit' => 'kg',
                ],
            ],
        ];
    }

    public function test_valid_order_is_accepted(): void
    {
        $service = new OrderValidationService();

        $result = $service->validate($this->validOrder());

        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
    }

    public function test_missing_supplier_is_rejected(): void
    {
        $order = $this->validOrder();
        $order['supplier'] = null;

        $result = (new OrderValidationService())->validate($order);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey(
            'order.supplier',
            $result['errors']
        );
    }

    public function test_invalid_date_is_rejected(): void
    {
        $order = $this->validOrder();
        $order['delivery_date'] = '2026-02-30';

        $result = (new OrderValidationService())->validate($order);

        $this->assertFalse($result['valid']);
    }

    public function test_negative_quantity_is_rejected(): void
    {
        $order = $this->validOrder();
        $order['items'][0]['quantity'] = -5;

        $result = (new OrderValidationService())->validate($order);

        $this->assertFalse($result['valid']);
    }

    public function test_invalid_unit_is_rejected(): void
    {
        $order = $this->validOrder();
        $order['items'][0]['unit'] = 'unknown';

        $result = (new OrderValidationService())->validate($order);

        $this->assertFalse($result['valid']);
    }

    public function test_empty_items_are_rejected(): void
    {
        $order = $this->validOrder();
        $order['items'] = [];

        $result = (new OrderValidationService())->validate($order);

        $this->assertFalse($result['valid']);
    }

    public function test_decimal_quantity_is_accepted(): void
    {
        $order = $this->validOrder();
        $order['items'][0]['quantity'] = 2.5;

        $result = (new OrderValidationService())->validate($order);

        $this->assertTrue($result['valid']);
    }

    public function test_ground_truth_dataset(): void
    {
        $cases = json_decode(
            file_get_contents(base_path('dataset/ground_truth.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertCount(30, $cases);

        $service = new OrderValidationService();

        foreach ($cases as $case) {
            $result = $service->validate($case['expected_order']);

            $this->assertSame(
                $case['expected_action'] === 'save',
                $result['valid'],
                'Validation failed for case ' . $case['id']
            );
        }
    }
}
