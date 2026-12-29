<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    public function generate(
        string $instructions,
        string $input,
        ?array $schema = null,
        array $attachments = []
    ): string {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');
        $baseUrl = config('services.gemini.base_url');

        if (empty($apiKey)) {
            throw new RuntimeException(
                'Gemini API key is missing.'
            );
        }

        $generationConfig = [
            'temperature' => 0,
        ];

        if ($schema !== null) {
            $generationConfig['responseMimeType'] = 'application/json';
            $generationConfig['responseJsonSchema'] = $schema;
        }

        $response = Http::withHeaders([
            'x-goog-api-key' => $apiKey,
        ])
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(config('services.gemini.timeout'))
            ->retry(
    3,
    function (int $attempt) {
        return $attempt * 1500;
    },
    function ($exception) {
        return $exception instanceof \Illuminate\Http\Client\ConnectionException
            || (
                $exception instanceof \Illuminate\Http\Client\RequestException
                && in_array(
                    $exception->response->status(),
                    [502, 503, 504],
                    true
                )
            );
    },
    throw: false
)
            ->post(
                rtrim($baseUrl, '/') . "/models/{$model}:generateContent",
                [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $input],
                            ...$attachments,
                        ],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $input],
                            ],
                        ],
                    ],
                    'generationConfig' => $generationConfig,
                ]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'Gemini API error: HTTP ' . $response->status()
                    . ' - ' . $response->json('error.message', 'Unknown error')
            );
        }

        $candidate = $response->json('candidates.0', []);

        if (($candidate['finishReason'] ?? null) !== 'STOP') {
            throw new RuntimeException(
                'Gemini response was not completed.'
            );
        }

        $texts = [];

        foreach ($candidate['content']['parts'] ?? [] as $part) {
            if (isset($part['text']) && empty($part['thought'])) {
                $texts[] = $part['text'];
            }
        }

        if (empty($texts)) {
            throw new RuntimeException(
                'No text returned by Gemini.'
            );
        }

        return implode("\n", $texts);
    }
}
