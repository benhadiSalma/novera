<?php

namespace App\Services;

use App\Models\OrderSubmission;
use App\Services\Agents\LightAgent;
use App\Services\Agents\AdvancedAgent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class OrderProcessingService
{
    public function __construct(
        private LightAgent $light,
        private AdvancedAgent $advanced,
        private TranscriptionService $transcription,
        private OrderStorageService $storage
    ) {}

    public function process(
        string $agent,
        ?string $message = null,
        ?string $audioPath = null,
        ?string $referenceDate = null
    ): OrderSubmission {
        if (!in_array($agent, ['light', 'advanced'], true)) {
            throw new InvalidArgumentException('Invalid agent.');
        }

        if (($message === null) === ($audioPath === null)) {
            throw new InvalidArgumentException(
                'Provide either text or audio.'
            );
        }

        $startTime = microtime(true);

        $submission = OrderSubmission::create([
            'source_type' => $audioPath ? 'audio' : 'text',
            'source_text' => $message,
            'agent' => $agent,
            'status' => 'processing',
        ]);

        try {
            $transcriptionTime = null;

            if ($audioPath !== null) {
                $audio = $this->transcription->transcribe($audioPath);

                $message = $audio['transcript'];
                $transcriptionTime = $audio['transcription_time_ms'];

                $submission->update([
                    'source_text' => $message,
                ]);
            }

            $selectedAgent = $agent === 'light'
                ? $this->light
                : $this->advanced;

            $result = $selectedAgent->process(
                $message,
                $referenceDate
            );

            if (!in_array(
                $result['action'],
                ['save', 'clarify', 'review'],
                true
            )) {
                throw new RuntimeException('Invalid agent decision.');
            }

            $result['transcription_time_ms'] = $transcriptionTime;

            DB::transaction(function () use (
                $submission,
                $result,
                $startTime
            ) {
                $orderId = null;

                if ($result['action'] === 'save') {
                    $order = $this->storage->store($result['order']);
                    $orderId = $order->id;
                }

                $submission->update([
                    'order_id' => $orderId,
                    'status' => $orderId
                        ? 'saved'
                        : $result['action'],
                    'result' => $result,
                    'processing_time_ms' => round(
                        (microtime(true) - $startTime) * 1000,
                        2
                    ),
                ]);
            });

        } catch (Throwable $exception) {
            Log::warning('Novera order processing failed', [
                'submission_id' => $submission->id,
                'exception_type' => get_class($exception),
            ]);

            $submission->update([
                'status' => 'error',
                'error_message' => 'Processing failed. Manual verification required.',
                'processing_time_ms' => round(
                    (microtime(true) - $startTime) * 1000,
                    2
                ),
            ]);
        }

        return $submission->fresh();
    }

    public function approve(
        OrderSubmission $submission,
        array $correctedOrder
    ): OrderSubmission {
        return DB::transaction(function () use (
            $submission,
            $correctedOrder
        ) {
            $claimed = OrderSubmission::whereKey($submission->id)
                ->whereIn('status', ['review', 'clarify'])
                ->update(['status' => 'processing']);

            if ($claimed !== 1) {
                throw new RuntimeException(
                    'This submission cannot be approved.'
                );
            }

            $order = $this->storage->store($correctedOrder);

            $submission->refresh();

            $submission->update([
                'order_id' => $order->id,
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);

            return $submission->fresh();
        });
    }

    public function reject(
        OrderSubmission $submission
    ): OrderSubmission {
        $updated = OrderSubmission::whereKey($submission->id)
            ->whereIn('status', ['review', 'clarify'])
            ->update([
                'status' => 'rejected',
                'reviewed_at' => now(),
            ]);

        if ($updated !== 1) {
            throw new RuntimeException(
                'This submission cannot be rejected.'
            );
        }

        return $submission->fresh();
    }
}

