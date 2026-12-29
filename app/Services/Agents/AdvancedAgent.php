<?php

namespace App\Services\Agents;

use App\Services\OrderExtractionService;
use App\Services\OrderValidationService;

class AdvancedAgent
{
    public function __construct(
        private LightAgent $lightAgent,
        private OrderExtractionService $extraction,
        private OrderValidationService $validation
    ) {}

    public function process(
        string $message,
        ?string $referenceDate = null
    ): array {
        $startTime = microtime(true);

        $referenceDate ??= now()->toDateString();

        $initial = $this->lightAgent->process(
            $message,
            $referenceDate
        );

        $reviewed = $this->extraction->review(
            $message,
            $referenceDate,
            [
                'order' => $initial['order'],
                'risk' => $initial['risk'],
                'risk_reason' => $initial['risk_reason'],
            ]
        );

        $validation = $this->validation->validate(
            $reviewed['order']
        );

        $action = match (true) {
            $reviewed['risk'] === 'ambiguous' => 'review',
            $initial['risk'] === 'ambiguous'
                && $reviewed['risk'] === 'none' => 'review',
            $reviewed['risk'] === 'missing' => 'clarify',
            !$validation['valid'] => 'clarify',
            default => 'save',
        };

        $reason = $reviewed['risk_reason'];

        if (
            $initial['risk'] === 'ambiguous'
            && $reviewed['risk'] === 'none'
        ) {
            $reason = 'The two analyses disagree about ambiguity.';
        }

        return [
            'agent' => 'advanced',
            'order' => $reviewed['order'],
            'action' => $action,
            'risk' => $action === 'review'
                ? 'ambiguous'
                : $reviewed['risk'],
            'risk_reason' => $reason,
            'validation_errors' => $validation['errors'],
            'initial_order' => $initial['order'],
            'initial_action' => $initial['action'],
            'corrected' => $initial['order'] != $reviewed['order'],
            'processing_time_ms' => round(
                (microtime(true) - $startTime) * 1000,
                2
            ),
        ];
    }
}

