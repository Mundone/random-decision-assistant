<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OptionGenerator
{
    /**
     * @var array<string, mixed>
     */
    private array $lastDiagnostics = [
        'source' => 'fallback',
        'reason' => 'init',
    ];

    /**
     * Generate a list of options using Groq or a fallback.
     *
     * @return array<int, array{id:string,label:string,rationale:string,next_step:string}>
     */
    public function generateOptions(string $promptText, int $count, string $mode): array
    {
        $count = max(2, min(4, $count));
        $mode = $mode !== '' ? $mode : 'practical';

        $this->setDiagnostics('fallback', 'not_attempted');

        $apiKey = (string) config('decision.groq.key');
        if ($apiKey !== '') {
            $options = $this->generateViaGroq($promptText, $count, $mode);
            if ($options !== null) {
                $this->setDiagnostics('groq', 'ok', [
                    'model' => (string) config('decision.groq.model'),
                ]);
                return $options;
            }

            $extra = $this->lastDiagnostics;
            unset($extra['source'], $extra['reason']);
            $extra['model'] = (string) config('decision.groq.model');
            $this->setDiagnostics('groq', 'failed', $extra);
            throw new RuntimeException('Groq generation failed.');
        }

        $this->setDiagnostics('fallback', 'missing_api_key');
        return $this->fallbackOptions($promptText, $count);
    }

    /**
     * @return array<int, array{id:string,label:string,rationale:string,next_step:string}>|null
     */
    private function generateViaGroq(string $promptText, int $count, string $mode): ?array
    {
        $apiKey = (string) config('decision.groq.key');
        if ($apiKey === '') {
            $this->setDiagnostics('fallback', 'missing_api_key');
            return null;
        }

        $model = (string) config('decision.groq.model');
        $timeoutMs = (int) config('decision.groq.timeout_ms', 6000);
        $timeoutSeconds = max(1, (int) ceil($timeoutMs / 1000));

        $instruction = implode("\n", [
            'Return ONLY valid JSON.',
            'Return a JSON object with an "options" array.',
            'The "options" array must contain exactly ' . $count . ' objects.',
            'Each object must include: id, label, rationale, next_step.',
            'id should be a short unique string.',
            'Do not include markdown, code fences, or extra text.',
            'Mode: ' . $mode,
            'User decision: ' . $promptText,
        ]);

        $response = Http::timeout($timeoutSeconds)->withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->post('https://api.groq.com/openai/v1/chat/completions', [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'You generate structured decision options.'],
                ['role' => 'user', 'content' => $instruction],
            ],
            'temperature' => 0.7,
            'response_format' => [
                'type' => 'json_object',
            ],
        ]);

        if (!$response->successful()) {
            $this->setDiagnostics('fallback', 'http_error', [
                'status' => $response->status(),
                'model' => $model,
            ]);
            Log::warning('Groq failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        }

        $text = $response->json('choices.0.message.content');

        if (!is_string($text)) {
            $this->setDiagnostics('fallback', 'empty_response', [
                'model' => $model,
            ]);
            return null;
        }

        $options = $this->decodeOptionsFromText($text);
        if ($options === null) {
            $this->setDiagnostics('fallback', 'invalid_json', [
                'model' => $model,
            ]);
            return null;
        }

        if (!$this->isValidOptionsPayload($options, $count)) {
            $this->setDiagnostics('fallback', 'invalid_payload', [
                'model' => $model,
            ]);
            return null;
        }

        return array_slice($options, 0, $count);
    }


    /**
     * @param array<int, mixed> $options
     */
    private function isValidOptionsPayload(array $options, int $count): bool
    {
        if (count($options) < $count) {
            return false;
        }

        $requiredKeys = ['id', 'label', 'rationale', 'next_step'];

        foreach (array_slice($options, 0, $count) as $option) {
            if (!is_array($option)) {
                return false;
            }
            foreach ($requiredKeys as $key) {
                if (!array_key_exists($key, $option) || !is_string($option[$key]) || trim($option[$key]) === '') {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return array<int, array{id:string,label:string,rationale:string,next_step:string}>
     */
    private function fallbackOptionsFromPrompt(string $promptText, int $count): array
    {
        $summary = $this->promptSummary($promptText);
        $choices = $this->extractChoices($promptText);

        $options = [];
        $ids = ['opt_a', 'opt_b', 'opt_c', 'opt_d'];

        if (count($choices) >= 2) {
            foreach (array_slice($choices, 0, $count) as $index => $choice) {
                $label = $choice;
                $options[] = [
                    'id' => $ids[$index] ?? 'opt_x',
                    'label' => $label,
                    'rationale' => "This keeps the decision focused on {$label}.",
                    'next_step' => "List one reason {$label} fits your goals for {$summary}.",
                ];
            }
        }

        if (count($options) < $count) {
            $templates = [
                [
                    'label' => "Proceed with {$summary}",
                    'rationale' => "Moves {$summary} forward with clear momentum.",
                    'next_step' => "Define the smallest step to start {$summary} today.",
                ],
                [
                    'label' => "Pause to clarify {$summary}",
                    'rationale' => "Reduces risk by filling the biggest unknown about {$summary}.",
                    'next_step' => "Write the top unknown for {$summary} and find one data point.",
                ],
                [
                    'label' => "Ask for input on {$summary}",
                    'rationale' => "A quick outside view can reveal blind spots for {$summary}.",
                    'next_step' => "Ask one trusted person about {$summary} and capture their advice.",
                ],
                [
                    'label' => "Run a small test for {$summary}",
                    'rationale' => "A tiny experiment helps validate {$summary} before committing.",
                    'next_step' => "Define a low-risk test for {$summary} and run it this week.",
                ],
            ];

            foreach ($templates as $template) {
                if (count($options) >= $count) {
                    break;
                }
                $options[] = [
                    'id' => $ids[count($options)] ?? 'opt_x',
                    'label' => $template['label'],
                    'rationale' => $template['rationale'],
                    'next_step' => $template['next_step'],
                ];
            }
        }

        return array_slice($options, 0, $count);
    }

    /**
     * @return array<int, array{id:string,label:string,rationale:string,next_step:string}>
     */
    private function fallbackOptions(string $promptText, int $count): array
    {
        return $this->fallbackOptionsFromPrompt($promptText, $count);
    }

    /**
     * @return array<int, mixed>|null
     */
    private function decodeOptionsFromText(string $text): ?array
    {
        $decoded = json_decode($text, true);
        $options = $this->extractOptionsArray($decoded);
        if (is_array($options)) {
            return $options;
        }

        if (preg_match('/\{[\s\S]*\}/', $text, $objectMatch) === 1) {
            $decoded = json_decode($objectMatch[0], true);
            $options = $this->extractOptionsArray($decoded);
            if (is_array($options)) {
                return $options;
            }
        }

        if (preg_match('/\[[\s\S]*\]/', $text, $arrayMatch) === 1) {
            $decoded = json_decode($arrayMatch[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * @param mixed $decoded
     * @return array<int, mixed>|null
     */
    private function extractOptionsArray(mixed $decoded): ?array
    {
        if (is_array($decoded) && array_is_list($decoded)) {
            return $decoded;
        }

        if (is_array($decoded) && isset($decoded['options']) && is_array($decoded['options'])) {
            return $decoded['options'];
        }

        return null;
    }

    public function lastSource(): string
    {
        return (string) ($this->lastDiagnostics['source'] ?? 'fallback');
    }

    /**
     * @return array<string, mixed>
     */
    public function lastDiagnostics(): array
    {
        return $this->lastDiagnostics;
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function setDiagnostics(string $source, string $reason, array $extra = []): void
    {
        $this->lastDiagnostics = array_merge([
            'source' => $source,
            'reason' => $reason,
        ], $extra);
    }

    /**
     * @return array<int, string>
     */
    private function extractChoices(string $promptText): array
    {
        if (trim($promptText) === '') {
            return [];
        }

        $normalized = preg_replace('/\\s+(?:vs\\.?|versus)\\s+/i', ' or ', $promptText);
        $normalized = str_replace(['/', '|'], ' or ', (string) $normalized);
        $parts = preg_split('/\\s+or\\s+/i', (string) $normalized) ?: [];

        $choices = [];
        foreach ($parts as $part) {
            $label = $this->cleanChoiceLabel($part);
            if ($label !== '') {
                $choices[] = $label;
            }
        }

        return array_values(array_unique($choices));
    }

    private function cleanChoiceLabel(string $text): string
    {
        $text = trim($text);
        $text = preg_replace('/[?.!]+$/', '', $text);
        $text = preg_replace('/^(should|do|does|is|are|am|can|could|would|will|did)\\s+(i|we|you|they|he|she|it)\\s+/i', '', (string) $text);
        $text = preg_replace('/^(to|about)\\s+/i', '', (string) $text);
        $text = trim((string) $text);

        if ($text === '') {
            return '';
        }

        return ucfirst($text);
    }

    private function promptSummary(string $promptText): string
    {
        $clean = preg_replace('/[^\\pL\\pN\\s]/u', ' ', $promptText);
        $clean = preg_replace('/\\s+/', ' ', (string) $clean);
        $clean = preg_replace('/^(should|do|does|is|are|am|can|could|would|will|did)\\s+(i|we|you|they|he|she|it)\\s+/i', '', (string) $clean);
        $clean = trim((string) $clean);

        if ($clean === '') {
            return 'this decision';
        }

        $words = explode(' ', $clean);
        $summary = implode(' ', array_slice($words, 0, 6));

        return $summary !== '' ? $summary : 'this decision';
    }
}
