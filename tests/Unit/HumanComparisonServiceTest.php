<?php

namespace Tests\Unit;

use App\Services\HumanComparisonService;
use PHPUnit\Framework\TestCase;

class HumanComparisonServiceTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . '/novera-' . bin2hex(random_bytes(8));

        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);

        parent::tearDown();
    }

    public function test_comparison_includes_human_review(): void
    {
        file_put_contents(
            $this->directory . '/human-manual-v1.csv',
            "case_id;manual_seconds\nC01;100\nC02;100\n"
        );

        file_put_contents(
            $this->directory . '/human-review-v1.csv',
            "case_id;light_review_seconds;advanced_review_seconds\nC01;0;5\n"
        );

        $rows = [
            $this->makeBenchmarkRow('C01', 'light', 10000, 'save'),
            $this->makeBenchmarkRow('C01', 'advanced', 20000, 'review'),
            $this->makeBenchmarkRow('C02', 'light', 5000, 'save'),
        ];

        file_put_contents(
            $this->directory . '/study-v1.jsonl',
            implode("\n", array_map(
                fn ($row) => json_encode($row),
                $rows
            ))
        );

        $summary = (new HumanComparisonService())
            ->summary($this->directory);

        $this->assertSame(1, $summary['count']);

        $this->assertSame(100.0, $summary['manual_seconds']);

        $this->assertSame(10.0, $summary['light']['total_seconds']);

        $this->assertSame(25.0, $summary['advanced']['total_seconds']);

        $this->assertSame(90.0, $summary['light']['time_saved_percent']);

        $this->assertSame(75.0, $summary['advanced']['time_saved_percent']);
    }

    public function test_missing_data_returns_empty_comparison(): void
    {
        $summary = (new HumanComparisonService())
            ->summary($this->directory);

        $this->assertSame(0, $summary['count']);

        $this->assertNull($summary['light']['time_saved_percent']);

        $this->assertNull($summary['advanced']['time_saved_percent']);
    }

    private function makeBenchmarkRow(
        string $case,
        string $agent,
        int $duration,
        string $action
    ): array {
        return [
            'case_id' => $case,
            'agent' => $agent,
            'repeat' => 1,
            'status' => 'completed',
            'duration_ms' => $duration,
            'result' => [
                'action' => $action,
            ],
        ];
    }
}