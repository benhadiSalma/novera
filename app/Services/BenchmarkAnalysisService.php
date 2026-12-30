<?php

namespace App\Services;

class BenchmarkAnalysisService
{
    public function summary(?string $path = null): array
{
    $paths = $path !== null
        ? [$path]
        : [
            base_path('benchmark/results/study-v1.jsonl'),
            base_path('benchmark/results/study-v1-audio-corrected.jsonl'),
        ];

    $rows = [];
    $invalidLines = 0;

    foreach ($paths as $source) {
        if (!is_file($source)) {
            continue;
        }

        foreach (
            file($source, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
            as $line
        ) {
            $row = json_decode($line, true);

            if (is_array($row)) {
                $rows[] = $row;
            } else {
                $invalidLines++;
            }
        }
    }

    $completed = array_filter(
        $rows,
        fn ($row) => $row['status'] === 'completed'
    );

        $completed = array_filter(
            $rows,
            fn ($row) => $row['status'] === 'completed'
        );

        $groups = [
            'standard' => ['standard_text'],
            'mixed' => ['mixed_text'],
            'audio' => ['audio'],
            'text' => ['standard_text', 'mixed_text'],
        ];

        $statistics = [];

        foreach ($groups as $group => $types) {
            foreach (['light', 'advanced'] as $agent) {
                $filtered = array_filter(
                    $completed,
                    fn ($row) =>
                        $row['agent'] === $agent
                        && $row['repeat'] === 1
                        && in_array($row['group'], $types, true)
                );

                $statistics[$group][$agent] = $this->calculate($filtered);
            }
        }

        return [
            'planned' => 180,
            'total' => count($rows),
            'completed' => count($completed),
            'errors' => count($rows) - count($completed),
            'invalid_lines' => $invalidLines,
            'progress' => round(count($rows) / 180 * 100, 1),
            'groups' => $statistics,
        ];
    }

    private function calculate(array $rows): array
    {
        $correct = 0;
        $total = 0;
        $decisions = 0;
        $risks = 0;
        $blocked = 0;
        $unnecessary = 0;
        $times = [];

        foreach ($rows as $row) {
            $expected = $row['expected_order'];
            $actual = $row['result']['order'];

            foreach (['supplier', 'delivery_date', 'notes'] as $field) {
                $total++;

                if ($this->fieldMatches($expected, $actual, $field)) {
                    $correct++;
                }
            }

            $expectedItems = $expected['items'] ?? [];
            $actualItems = $actual['items'] ?? [];

            $total += max(count($expectedItems), count($actualItems)) * 3;

            $correct += $this->matchItems(
                $expectedItems,
                $actualItems
            );

            $expectedAction = $row['expected_action'];
            $actualAction = $row['result']['action'];

            if ($expectedAction === $actualAction) {
                $decisions++;
            }

            $needsReview = in_array(
                $actualAction,
                ['review', 'clarify'],
                true
            );

            if ($expectedAction !== 'save') {
                $risks++;

                if ($needsReview) {
                    $blocked++;
                }
            } elseif ($needsReview) {
                $unnecessary++;
            }

            $times[] = $row['duration_ms'] / 1000;
        }

        sort($times);

        $count = count($times);

        $median = $count === 0
            ? null
            : (
                $times[intdiv($count - 1, 2)]
                + $times[intdiv($count, 2)]
            ) / 2;

        return [
            'count' => count($rows),

            'correct_fields' => $correct,

            'total_fields' => $total,

            'accuracy' => $total > 0
                ? round($correct / $total * 100, 2)
                : null,

            'median' => $median !== null
                ? round($median, 2)
                : null,

            'p90' => $count > 0
                ? round($times[(int) ceil($count * 0.9) - 1], 2)
                : null,

            'correct_decisions' => $decisions,

            'risk_cases' => $risks,

            'blocked_risks' => $blocked,

            'unnecessary_reviews' => $unnecessary,
        ];
    }

    private function matchItems(array $expected, array $actual): int
    {
        if (empty($expected) || empty($actual)) {
            return 0;
        }

        $item = array_shift($expected);

        $best = $this->matchItems($expected, $actual);

        foreach ($actual as $index => $candidate) {
            $score = 0;

            foreach (['product', 'quantity', 'unit'] as $field) {
                if ($this->fieldMatches($item, $candidate, $field)) {
                    $score++;
                }
            }

            $remaining = $actual;

            unset($remaining[$index]);

            $best = max(
                $best,
                $score + $this->matchItems($expected, $remaining)
            );
        }

        return $best;
    }

    private function fieldMatches(
        array $expected,
        array $actual,
        string $field
    ): bool {
        if (!array_key_exists($field, $actual)) {
            return false;
        }

        $a = $expected[$field] ?? null;
        $b = $actual[$field];

        if (is_string($a) && is_string($b)) {
            return $this->normalize($a) === $this->normalize($b);
        }

        if (
            (is_int($a) || is_float($a))
            && (is_int($b) || is_float($b))
        ) {
            return abs($a - $b) < 0.000000001;
        }

        return $a === $b;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(
            trim(preg_replace('/\s+/u', ' ', $value))
        );
    }
}