<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiClient
{
    private string $apiKey;

    private string $baseUrl;

    public function __construct()
    {
        $apiKey = config('services.gemini.api_key', env('GEMINI_API_KEY'));
        $this->apiKey = is_string($apiKey) ? $apiKey : '';
        $this->baseUrl = 'https://generativelanguage.googleapis.com/v1beta';
    }

    /**
     * Generate content using Gemini API.
     */
    public function generateContent(string $prompt, array $options = []): ?array
    {
        if (! $this->apiKey) {
            Log::warning('Gemini API key not configured');

            return null;
        }

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-goog-api-key' => $this->apiKey,
                ])
                ->post("{$this->baseUrl}/models/gemini-2.0-flash:generateContent", [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => $options['temperature'] ?? 0.7,
                        'topK' => $options['topK'] ?? 40,
                        'topP' => $options['topP'] ?? 0.95,
                        'maxOutputTokens' => $options['maxOutputTokens'] ?? 2048,
                    ],
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return is_array($data) ? $data : null;
            }

            Log::error('Gemini API request failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Gemini API exception: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Extract text from Gemini response.
     */
    public function extractText(array $response): ?string
    {
        return $response['candidates'][0]['content']['parts'][0]['text'] ?? null;
    }

    /**
     * Generate structured JSON response.
     */
    public function generateStructuredResponse(string $prompt, string $schema, array $options = []): ?array
    {
        $structuredPrompt = $prompt."\n\nPlease respond with valid JSON that matches this schema:\n".$schema;

        $response = $this->generateContent($structuredPrompt, $options);

        if (! $response) {
            return null;
        }

        $text = $this->extractText($response);

        if (! $text) {
            return null;
        }

        return $this->parseJsonResponse($text);
    }

    /**
     * Parse JSON from AI response.
     */
    private function parseJsonResponse(string $text): ?array
    {
        try {
            // Try to extract JSON from the response
            $jsonMatch = null;

            // Look for JSON array or object
            if (preg_match('/\{.*\}/s', $text, $matches) || preg_match('/\[.*\]/s', $text, $matches)) {
                $jsonMatch = $matches[0];
            }

            if ($jsonMatch) {
                $decoded = json_decode($jsonMatch, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    return $decoded;
                }
            }

            // Fallback: try to decode the entire text
            $decoded = json_decode($text, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }

            Log::warning('Failed to parse JSON from AI response', ['text' => $text]);

            return null;

        } catch (\Exception $e) {
            Log::error('JSON parsing exception: '.$e->getMessage());

            return null;
        }
    }
}
