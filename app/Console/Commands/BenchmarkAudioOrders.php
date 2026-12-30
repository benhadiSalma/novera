<?php

namespace App\Console\Commands;

use App\Services\Agents\LightAgent;
use App\Services\Agents\AdvancedAgent;
use App\Services\TranscriptionService;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class BenchmarkAudioOrders extends Command
{
    protected $signature = 'novera:benchmark-audio
    {--run=study-v1-audio : Benchmark identifier}
    {--limit=0 : Maximum number of new executions}';

    protected $description = 'Compare the Light and Advanced AI agents';

    public function handle(
        LightAgent $light,
        AdvancedAgent $advanced,
        TranscriptionService $transcription
    ): int {
        set_time_limit(0);

        $run = $this->option('run');
        $group = 'audio';
        $limit = (int) $this->option('limit');

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $run)) {
            $this->error('Invalid run identifier.');
            return self::FAILURE;
        }

        if (!in_array($group, [
            'all',
            'text',
            'standard_text',
            'mixed_text',
            'audio',
        ], true)) {
            $this->error('Invalid test group.');
            return self::FAILURE;
        }

        $cases = $this->readJson(
            base_path('dataset/orders.json')
        );

        $references = array_column(
            $this->readJson(
                base_path('dataset/ground_truth.json')
            ),
            null,
            'id'
        );

        if (count($cases) !== 30 || count($references) !== 30) {
            $this->error('The dataset must contain 30 cases.');
            return self::FAILURE;
        }

        $selectedCases = array_values(array_filter(
            $cases,
            function ($case) use ($group) {
                return match ($group) {
                    'all' => true,
                    'text' => in_array(
                        $case['group'],
                        ['standard_text', 'mixed_text'],
                        true
                    ),
                    default => $case['group'] === $group,
                };
            }
        ));

        $selectedCases = array_values(array_filter(
            $selectedCases,
            fn($case) => $case['id'] !== 'C24'
        ));

        $this->warn('C24 excluded: audio unavailable.');
        foreach ($selectedCases as $case) {
            if (!isset($references[$case['id']])) {
                $this->error('Missing reference: ' . $case['id']);
                return self::FAILURE;
            }

            if ($case['group'] === 'audio') {
                $path = base_path('dataset/' . $case['audio_file']);

                if (!is_file($path)) {
                    $this->error('Missing audio: ' . $path);
                    return self::FAILURE;
                }
            }
        }

        $directory = base_path('benchmark/results');

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $outputFile = $directory . "/{$run}.jsonl";
        $manifestFile = $directory . "/{$run}.manifest.json";

        $manifest = $this->createManifest();

        if (is_file($manifestFile)) {
            if ($this->readJson($manifestFile) !== $manifest) {
                $this->error(
                    'The configuration or dataset changed. Use a new run identifier.'
                );

                return self::FAILURE;
            }
        } else {
            file_put_contents(
                $manifestFile,
                json_encode(
                    $manifest,
                    JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
                )
            );
        }

        $completed = [];

        if (is_file($outputFile)) {
            foreach (file($outputFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $row = json_decode(
                    $line,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                $key = $row['case_id'] . ':'
                    . $row['agent'] . ':'
                    . $row['repeat'];

                $completed[$key] = $row;
            }
        }

        $this->info('Novera benchmark');
        $this->line('Model: ' . config('services.gemini.model'));
        $this->line('Existing executions: ' . count($completed));

        $newExecutions = 0;

        for ($repeat = 1; $repeat <= 3; $repeat++) {

            foreach ($selectedCases as $index => $case) {

                // Alternate the agent order to reduce ordering bias.
                $agents = ($index + $repeat) % 2 === 0
                    ? ['light', 'advanced']
                    : ['advanced', 'light'];

                foreach ($agents as $agentName) {

                    $key = $case['id'] . ':'
                        . $agentName . ':'
                        . $repeat;

                    $inputHash = $case['group'] === 'audio'
                        ? hash_file(
                            'sha256',
                            base_path('dataset/' . $case['audio_file'])
                        )
                        : hash('sha256', $case['text']);

                    if (isset($completed[$key])) {
                        if ($completed[$key]['input_hash'] !== $inputHash) {
                            $this->error('Input changed: ' . $case['id']);
                            return self::FAILURE;
                        }

                        continue;
                    }

                    $this->line(
                        "Processing {$case['id']} | {$agentName} | repeat {$repeat}"
                    );

                    $start = microtime(true);

                    $result = null;
                    $errorType = null;
                    $errorStatus = null;
                    $transcriptionTime = null;
                    $message = null;

                    try {
                        if ($case['group'] === 'audio') {

                            $audio = $transcription->transcribe(
                                base_path(
                                    'dataset/' . $case['audio_file']
                                )
                            );

                            $message = $audio['transcript'];

                            $transcriptionTime =
                                $audio['transcription_time_ms'];
                        } else {
                            $message = $case['text'];
                        }

                        $agent = $agentName === 'light'
                            ? $light
                            : $advanced;

                        $result = $agent->process(
                            $message,
                            $case['reference_date']
                        );
                    } catch (Throwable $exception) {

                        $errorType = get_class($exception);

                        if (preg_match(
                            '/HTTP\s+(\d{3})/',
                            $exception->getMessage(),
                            $matches
                        )) {
                            $errorStatus = (int) $matches[1];
                        }
                    }

                    $duration = round(
                        (microtime(true) - $start) * 1000,
                        2
                    );

                    $reference = $references[$case['id']];

                    $row = [
                        'case_id' => $case['id'],
                        'group' => $case['group'],
                        'languages' => $case['languages'],
                        'agent' => $agentName,
                        'repeat' => $repeat,
                        'input_hash' => $inputHash,
                        'input_text' => $message,

                        'model' => config('services.gemini.model'),

                        'status' => $errorType === null
                            ? 'completed'
                            : 'error',

                        'duration_ms' => $duration,
                        'transcription_time_ms' => $transcriptionTime,

                        'expected_order' => $reference['expected_order'],
                        'expected_action' => $reference['expected_action'],

                        'result' => $result,
                        'error_type' => $errorType,
                        'error_status' => $errorStatus,

                        'executed_at' => now()->toIso8601String(),
                    ];

                    $line = json_encode(
                        $row,
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    ) . PHP_EOL;

                    if (file_put_contents(
                        $outputFile,
                        $line,
                        FILE_APPEND | LOCK_EX
                    ) === false) {
                        throw new RuntimeException(
                            'Unable to save benchmark result.'
                        );
                    }

                    $completed[$key] = $row;
                    $newExecutions++;

                    $this->info(
                        "{$row['status']} â€” {$duration} ms â€” "
                            . count($completed) . '/54'
                    );

                    if (in_array(
                        $errorStatus,
                        [401, 403, 404, 429],
                        true
                    )) {
                        $this->warn(
                            'API access or quota issue. Resume later with the same run identifier.'
                        );

                        return self::FAILURE;
                    }

                    if ($limit > 0 && $newExecutions >= $limit) {
                        $this->info('Execution limit reached.');
                        return self::SUCCESS;
                    }

                    sleep(3);
                }
            }
        }

        $this->info('Selected benchmark group completed.');
        $this->line('Saved results: ' . $outputFile);

        return self::SUCCESS;
    }

    private function readJson(string $path): array
    {
        return json_decode(
            file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    private function createManifest(): array
    {
        $files = [
            'dataset/orders.json',
            'dataset/ground_truth.json',
            'schemas/order.schema.json',
            'app/Services/GeminiService.php',
            'app/Services/TranscriptionService.php',
            'app/Services/OrderExtractionService.php',
            'app/Services/OrderValidationService.php',
            'app/Services/Agents/LightAgent.php',
            'app/Services/Agents/AdvancedAgent.php',
            'app/Console/Commands/BenchmarkOrders.php',
            'app/Console/Commands/BenchmarkAudioOrders.php',
        ];

        $hashes = [];

        foreach ($files as $file) {
            $hashes[$file] = hash_file(
                'sha256',
                base_path($file)
            );
        }

        return [
            'model' => config('services.gemini.model'),
            'timeout' => (int) config('services.gemini.timeout'),
            'repetitions' => 3,
            'dataset_size' => 30,
            'excluded_cases' => ['C24'],
            'planned_executions' => 54,
            'file_hashes' => $hashes,
        ];
    }
}
