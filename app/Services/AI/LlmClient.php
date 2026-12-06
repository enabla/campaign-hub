<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class LlmClient
{
    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    public function chat(array $messages, float $temperature = 0.3): string
    {
        $apiKey = config('services.openai.key');
        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
        $primaryModel = (string) config('services.openai.model', 'gemini-3.8-flash');

        if (! $apiKey) {
            throw new RuntimeException('LLM API key is not configured (services.openai.key).');
        }

        $isGoogleEndpoint = str_contains($baseUrl, 'generativelanguage.googleapis.com');

        $models = $isGoogleEndpoint
            ? array_values(array_unique([
                $primaryModel,
                'gemini-3.8-flash',
                'gemini-3.5-flash-lite',
                'gemini-4-hydrogen',
            ]))
            : [$primaryModel];

        $lastError = 'Unknown LLM error.';

        foreach ($models as $model) {
            $payload = [
                'model' => $model,
                'messages' => $messages,
                'temperature' => $temperature,
            ];

            // Keep Gemini thinking lightweight so responses finish in ~2-5s without PHP max_execution_time timeouts
            if ($isGoogleEndpoint) {
                $payload['reasoning_effort'] = 'low';
            }

            try {
                $response = Http::withToken($apiKey)
                    ->connectTimeout(8)
                    ->timeout(18)
                    ->post("{$baseUrl}/chat/completions", $payload);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                // Time-out or network failure: try the next fallback model.
                $lastError = "Model [{$model}] unreachable: " . $e->getMessage();

                continue;
            }

            if ($response->successful()) {
                return trim((string) data_get($response->json(), 'choices.0.message.content', ''));
            }

            $status = $response->status();
            $lastError = "Model [{$model}] failed ({$status}): " . $response->body();

            // Retry next fallback model on 404 (deprecated), 429 (rate limit), or 503 (high demand)
            if (in_array($status, [404, 429, 503], true)) {
                continue;
            }

            throw new RuntimeException('LLM request failed: ' . $response->body());
        }

        throw new RuntimeException("All LLM fallback models failed. Last error — {$lastError}");
    }

    /**
     * Strip common phone numbers and emails before any payload leaves the server.
     */
    public static function sanitizeText(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[REDACTED_EMAIL]', $text) ?? $text;
        // Any run of 7 or more digits (with spaces, dots, dashes or brackets between them) is treated as a
        // phone or ID number: +254-712-345-678, 0712.345.678, 712345678, 12345678.
        $text = preg_replace('/(?<![\w])\+?\d(?:[\s.\-()]*\d){6,}(?![\w])/u', '[REDACTED_NUMBER]', $text) ?? $text;

        return $text;
    }
}