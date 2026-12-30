<?php

namespace App\Services;

class HumanComparisonService
{
    public function summary(?string $directory = null): array
    {
        $directory ??= base_path('benchmark/results');

        $manual = $this->readCsv(
            $directory . '/human-manual-v1.csv'
        );

        $reviews = $this->readCsv(
            $directory . '/human-review-v1.csv'
        );

        $results = [];

        foreach ([
            'study-v1.jsonl',
            'study-v1-audio-corrected.jsonl',
        ] as $filename) {
            $path = $directory . '/' . $filename;

            if (!is_file($path)) {
                continue;
            }

            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $row = json_decode($line, true);

                if (
                    !is_array($row)
                    || ($row['status'] ?? null) !== 'completed'
                    || ($row['repeat'] ?? null) !== 1
                    || !isset(
                        $row['case_id'],
                        $row['agent'],
                        $row['duration_ms'],
                        $row['result']['action']
                    )
                ) {
                    continue;
                }

                $results[$row['case_id']][$row['agent']] = $row;
            }
        }

        $manualTotal = 0;
        $includedCases = [];

        $agents = [
            'light' => [
                'ai_seconds' => 0,
                'review_seconds' => 0,
            ],
            'advanced' => [
                'ai_seconds' => 0,
                'review_seconds' => 0,
            ],
        ];

        foreach ($results as $caseId => $pair) {
            if (
                !isset($manual[$caseId][1])
                || !is_numeric($manual[$caseId][1])
                || (float) $manual[$caseId][1] <= 0
                || !isset($pair['light'], $pair['advanced'])
            ) {
                continue;
            }

            $caseTimes = [];

            foreach (['light', 'advanced'] as $index => $agent) {
                $row = $pair[$agent];
                $action = $row['result']['action'];

                $reviewTime = 0;

                if (in_array($action, ['review', 'clarify'], true)) {
                    $value = $reviews[$caseId][$index + 1] ?? null;

                    if (!is_numeric($value) || (float) $value < 0) {
                        continue 2;
                    }

                    $reviewTime = (float) $value;
                } elseif ($action !== 'save') {
                    continue 2;
                }

                if (
                    !is_numeric($row['duration_ms'])
                    || (float) $row['duration_ms'] < 0
                ) {
                    continue 2;
                }

                $caseTimes[$agent] = [
                    'ai_seconds' => $row['duration_ms'] / 1000,
                    'review_seconds' => $reviewTime,
                ];
            }

            $manualTotal += (float) $manual[$caseId][1];
            $includedCases[] = $caseId;

            foreach ($caseTimes as $agent => $times) {
                $agents[$agent]['ai_seconds'] += $times['ai_seconds'];
                $agents[$agent]['review_seconds'] += $times['review_seconds'];
            }
        }

        foreach ($agents as &$agent) {
            $total = $agent['ai_seconds'] + $agent['review_seconds'];

            $agent['total_seconds'] = round($total, 2);

            $agent['time_saved_percent'] = $manualTotal > 0
                ? round(($manualTotal - $total) / $manualTotal * 100, 2)
                : null;

            $agent['ai_seconds'] = round($agent['ai_seconds'], 2);
            $agent['review_seconds'] = round($agent['review_seconds'], 2);
        }

        unset($agent);

        sort($includedCases);

        return [
            'count' => count($includedCases),
            'case_ids' => $includedCases,
            'manual_seconds' => round($manualTotal, 2),
            'light' => $agents['light'],
            'advanced' => $agents['advanced'],
        ];
    }

    private function readCsv(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $rows = [];

        $lines = file(
            $path,
            FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
        ) ?: [];

        foreach (array_slice($lines, 1) as $line) {
            $columns = str_getcsv($line, ';', '"', '');

            if (!empty($columns[0])) {
                $rows[$columns[0]] = $columns;
            }
        }

        return $rows;
    }
}