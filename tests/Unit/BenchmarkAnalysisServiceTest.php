<?php

namespace Tests\Unit;

use App\Services\BenchmarkAnalysisService;
use PHPUnit\Framework\TestCase;

class BenchmarkAnalysisServiceTest extends TestCase
{
    public function test_benchmark_calculates_statistics(): void
    {
        $order = [
            'supplier' => 'Atlas Food',
            'delivery_date' => '2026-12-10',
            'notes' => null,
            'items' => [
                [
                    'product' => 'tomatoes',
                    'quantity' => 5,
                    'unit' => 'kg',
                ],
            ],
        ];

        $row = [
            'case_id' => 'TEST01',
            'group' => 'standard_text',
            'agent' => 'light',
            'repeat' => 1,
            'status' => 'completed',
            'duration_ms' => 2000,
            'expected_order' => $order,
            'expected_action' => 'save',
            'result' => [
                'order' => $order,
                'action' => 'save',
            ],
        ];

        $path = tempnam(sys_get_temp_dir(), 'novera_');

        try {
            file_put_contents($path, json_encode($row) . PHP_EOL);

            $summary = (new BenchmarkAnalysisService())->summary($path);

            $stats = $summary['groups']['standard']['light'];

            $this->assertEquals(1, $summary['completed']);
            $this->assertEquals(0, $summary['errors']);
            $this->assertEquals(100, $stats['accuracy']);
            $this->assertEquals(6, $stats['correct_fields']);
            $this->assertEquals(6, $stats['total_fields']);
            $this->assertEquals(2, $stats['median']);
            $this->assertEquals(2, $stats['p90']);
            $this->assertEquals(1, $stats['correct_decisions']);
        } finally {
            unlink($path);
        }
    }

    public function test_technical_errors_are_counted_separately(): void
    {
        $row = [
            'case_id' => 'TEST02',
            'group' => 'standard_text',
            'agent' => 'advanced',
            'repeat' => 1,
            'status' => 'error',
            'error_status' => 429,
        ];

        $path = tempnam(sys_get_temp_dir(), 'novera_');

        try {
            file_put_contents($path, json_encode($row) . PHP_EOL);

            $summary = (new BenchmarkAnalysisService())->summary($path);

            $this->assertEquals(1, $summary['total']);
            $this->assertEquals(1, $summary['errors']);
            $this->assertEquals(0, $summary['completed']);
            $this->assertNull(
                $summary['groups']['standard']['advanced']['accuracy']
            );
        } finally {
            unlink($path);
        }
    }
}