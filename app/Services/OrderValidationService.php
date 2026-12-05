<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OrderValidationService
{
    private const ALLOWED_UNITS = [
        'kg', 'g', 'l', 'ml',
        'piece', 'box', 'bottle', 'bag',
    ];

    /**
     * Validate an extracted order before database storage.
     */
    public function validate(array $order): array
    {
        $validator = Validator::make(
            ['order' => $order],
            [
                'order' => [
                    'required',
                    'array:supplier,delivery_date,notes,items',
                ],

                'order.supplier' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'order.delivery_date' => [
                    'required',
                    'string',
                    'date_format:Y-m-d',
                ],

                'order.notes' => [
                    'present',
                    'nullable',
                    'string',
                ],

                'order.items' => [
                    'required',
                    'array',
                    'list',
                    'min:1',
                ],

                'order.items.*' => [
                    'required',
                    'array:product,quantity,unit',
                ],

                'order.items.*.product' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'order.items.*.quantity' => [
                    'bail',
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!is_int($value) && !is_float($value)) {
                            $fail('The quantity must be a number.');
                        }
                    },
                    'numeric',
                    'gt:0',
                    'max:9999999.999',
                    'decimal:0,3',
                ],

                'order.items.*.unit' => [
                    'required',
                    'string',
                    Rule::in(self::ALLOWED_UNITS),
                ],
            ]
        );

        return [
            'valid' => $validator->passes(),
            'errors' => $validator->errors()->toArray(),
        ];
    }
}
