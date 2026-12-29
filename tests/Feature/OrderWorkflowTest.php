<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderProcessingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.api_key' => 'fake-test-key',
            'services.gemini.model' => 'gemini-3.1-flash-lite',
            'services.gemini.base_url' =>
                'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Http::preventStrayRequests();
    }

    private function order(float|int|null $quantity = 5): array
    {
        return [
            'supplier' => 'Atlas Food',
            'delivery_date' => '2026-12-30',
            'notes' => null,
            'items' => [
                [
                    'product' => 'tomatoes',
                    'quantity' => $quantity,
                    'unit' => 'kg',
                ],
            ],
        ];
    }

    private function geminiResponse(string|array $content): array
    {
        if (is_array($content)) {
            $content = json_encode($content, JSON_THROW_ON_ERROR);
        }

        return [
            'candidates' => [
                [
                    'finishReason' => 'STOP',
                    'content' => [
                        'parts' => [
                            ['text' => $content],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function extraction(
        array $order,
        string $risk = 'none',
        ?string $reason = null
    ): array {
        return $this->geminiResponse([
            'order' => $order,
            'risk' => $risk,
            'risk_reason' => $reason,
        ]);
    }

    public function test_light_agent_saves_valid_order(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' =>
                Http::response($this->extraction($this->order())),
        ]);

        $submission = app(OrderProcessingService::class)
            ->process('light', 'Test order');

        $this->assertSame('saved', $submission->status);
        $this->assertNotNull($submission->order_id);

        $this->assertDatabaseHas('orders', [
            'supplier' => 'Atlas Food',
        ]);

        $this->assertDatabaseHas('order_items', [
            'product' => 'tomatoes',
            'quantity' => 5,
        ]);

        Http::assertSentCount(1);
    }

    public function test_incomplete_order_is_not_saved(): void
    {
        $order = $this->order(null);

        $order['items'][0]['unit'] = null;

        Http::fake([
            'generativelanguage.googleapis.com/*' =>
                Http::response(
                    $this->extraction(
                        $order,
                        'missing',
                        'Missing quantity and unit.'
                    )
                ),
        ]);

        $submission = app(OrderProcessingService::class)
            ->process('light', 'Order tomatoes.');

        $this->assertSame('clarify', $submission->status);
        $this->assertNull($submission->order_id);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_advanced_agent_corrects_extraction(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' =>
                Http::sequence()
                    ->push($this->extraction($this->order(3)))
                    ->push($this->extraction($this->order(7))),
        ]);

        $submission = app(OrderProcessingService::class)
            ->process('advanced', 'Order 7 kg of tomatoes.');

        $this->assertSame('saved', $submission->status);
        $this->assertTrue($submission->result['corrected']);

        $this->assertDatabaseHas('order_items', [
            'product' => 'tomatoes',
            'quantity' => 7,
        ]);

        Http::assertSentCount(2);
    }

    public function test_ambiguous_order_requires_human_approval(): void
    {
        $response = $this->extraction(
            $this->order(null),
            'ambiguous',
            'Quantity is undecided.'
        );

        Http::fake([
            'generativelanguage.googleapis.com/*' =>
                Http::sequence()
                    ->push($response)
                    ->push($response),
        ]);

        $submission = app(OrderProcessingService::class)
            ->process('advanced', '5 or 10 kg of tomatoes.');

        $this->assertSame('review', $submission->status);
        $this->assertNull($submission->order_id);
        $this->assertDatabaseCount('orders', 0);

        // Simulate information confirmed by the supplier.
        $this->post(
            route('submissions.approve', $submission),
            $this->order(10)
        )->assertRedirect(route('submissions.show', $submission));

        $submission->refresh();

        $this->assertSame('approved', $submission->status);

        $this->assertDatabaseHas('order_items', [
            'quantity' => 10,
        ]);
    }

    public function test_human_can_reject_order(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' =>
                Http::response(
                    $this->extraction(
                        $this->order(null),
                        'ambiguous',
                        'Uncertain quantity.'
                    )
                ),
        ]);

        $service = app(OrderProcessingService::class);

        $submission = $service->process(
            'light',
            'Uncertain order.'
        );

        $service->reject($submission);

        $this->assertSame(
            'rejected',
            $submission->fresh()->status
        );

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_api_failure_prevents_storage(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' =>
                Http::response([
                    'error' => [
                        'message' => 'Simulated API error',
                    ],
                ], 400),
        ]);

        $submission = app(OrderProcessingService::class)
            ->process('light', 'Test order');

        $this->assertSame('error', $submission->status);
        $this->assertNull($submission->order_id);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_audio_order_workflow(): void
    {
        $path = base_path('dataset/audio/C21.wav');

        $this->assertFileExists($path);

        $transcript = 'Atlas Food, 2 kg de tomates pour le 10 décembre 2026.';

        $order = $this->order(2);
        $order['delivery_date'] = '2026-12-10';

        Http::fake([
            'generativelanguage.googleapis.com/*' =>
                Http::sequence()
                    ->push($this->geminiResponse($transcript))
                    ->push($this->extraction($order)),
        ]);

        $submission = app(OrderProcessingService::class)
            ->process(
                agent: 'light',
                audioPath: $path
            );

        $this->assertSame('saved', $submission->status);
        $this->assertSame('audio', $submission->source_type);
        $this->assertSame($transcript, $submission->source_text);

        Http::assertSentCount(2);
    }

    public function test_temporary_api_failure_is_retried(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' =>
                Http::sequence()
                    ->push([
                        'error' => [
                            'message' => 'Service unavailable',
                        ],
                    ], 503)
                    ->push($this->extraction($this->order())),
        ]);

        $submission = app(OrderProcessingService::class)
            ->process('light', 'Test order');

        $this->assertSame('saved', $submission->status);

        Http::assertSentCount(2);
    }

    public function test_main_pages_are_accessible(): void
    {
        $this->get(route('dashboard'))->assertOk();

        $this->get(route('submissions.create'))->assertOk();

        $this->get(route('submissions.index'))->assertOk();

        $this->get(route('orders.index'))->assertOk();

        $this->get(route('reviews.index'))->assertOk();
    }
}

