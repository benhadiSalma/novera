<?php

namespace App\Services\Agents;


use App\Services\OrderExtractionService;
use App\Services\OrderValidationService;

class LightAgent
{
    public function __construct(
        private OrderExtractionService $extraction,
        private OrderValidationService $validation
    ) {}

    public function process(
        string $message,
        ?string $referenceDate = null
    ): array {
        $startTime = microtime(true);

        $referenceDate ??= now()->toDateString();

        $result = $this->extraction->extract(
            $message,
            $referenceDate
        );

        $validation = $this->validation->validate(
            $result['order']
        );

        $action = match (true) {
            $result['risk'] === 'ambiguous' => 'review',
            $result['risk'] === 'missing' => 'clarify',
            !$validation['valid'] => 'clarify',
            default => 'save',
        };

        return [
            'agent' => 'light',
            'order' => $result['order'],
            'action' => $action,
            'risk' => $result['risk'],
            'risk_reason' => $result['risk_reason'],
            'validation_errors' => $validation['errors'],
            'processing_time_ms' => round(
                (microtime(true) - $startTime) * 1000,
                2
            ),
        ];
    }
}

