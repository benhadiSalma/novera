<?php

namespace App\Services;


use RuntimeException;

class TranscriptionService
{
    public function __construct(
        private GeminiService $gemini
    ) {}

    public function transcribe(string $path): array
    {
        $startTime = microtime(true);

        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException(
                'Audio file not found or unreadable.'
            );
        }

        $size = filesize($path);

        if ($size === false || $size === 0 || $size > 10 * 1024 * 1024) {
            throw new RuntimeException(
                'Invalid audio file size. Maximum: 10 MB.'
            );
        }

        $mimeType = mime_content_type($path);

        $supportedTypes = [
            'audio/wav' => 'audio/wav',
            'audio/x-wav' => 'audio/wav',
            'audio/vnd.wave' => 'audio/wav',
            'audio/mpeg' => 'audio/mpeg',
            'audio/mp4' => 'audio/m4a',
            'audio/x-m4a' => 'audio/m4a',
            'audio/m4a' => 'audio/m4a',
            'audio/ogg' => 'audio/ogg',
            'audio/webm' => 'audio/webm',
            'audio/flac' => 'audio/flac',
            'video/mp4' => 'audio/m4a',
        ];

        if (!isset($supportedTypes[$mimeType])) {
            throw new RuntimeException(
                'Unsupported audio format.'
            );
        }

        $audio = file_get_contents($path);

        if ($audio === false) {
            throw new RuntimeException(
                'Unable to read the audio file.'
            );
        }

        $instructions = <<<'PROMPT'
You are a multilingual speech transcription service.

Transcribe the audio as accurately as possible.

Rules:
- Preserve the original spoken languages.
- Preserve code-switching.
- Do not translate.
- Do not summarize.
- Preserve supplier names, quantities and dates.
- Never invent words or missing information.
- Mark unintelligible speech as [INAUDIBLE].
- Return only the transcription.
PROMPT;

        $text = $this->gemini->generate(
            $instructions,
            'Transcribe this audio recording.',
            null,
            [
                [
                    'inlineData' => [
                        'mimeType' => $supportedTypes[$mimeType],
                        'data' => base64_encode($audio),
                    ],
                ],
            ]
        );

        $text = trim($text);

        if ($text === '' || stripos($text, '[INAUDIBLE]') !== false) {
            throw new RuntimeException(
                'Audio requires manual verification.'
            );
        }

        return [
            'transcript' => $text,
            'transcription_time_ms' => round(
                (microtime(true) - $startTime) * 1000,
                2
            ),
        ];
    }
}
