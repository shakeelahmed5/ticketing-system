<?php

namespace App\Services;

use App\Models\Ticket;
use App\Support\TicketCategories;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class TicketClassifier
{
    /**
     * Classify a ticket using OpenAI or fallback to random classification
     */
    public function classify(Ticket $ticket): array
    {
        // Check if OpenAI classification is enabled
        if (!config('openai.classify_enabled', false)) {
            return $this->getRandomClassification();
        }

        // Check rate limiting
        $key = 'openai-classify:' . $ticket->id;
        if (RateLimiter::tooManyAttempts($key, config('openai.classify_rate_per_minute', 10))) {
            Log::warning('OpenAI rate limit exceeded for ticket classification', [
                'ticket_id' => $ticket->id,
                'rate_limit' => config('openai.classify_rate_per_minute', 10)
            ]);
            
            return $this->getRandomClassification();
        }

        try {
            $result = $this->callOpenAI($ticket);
            RateLimiter::hit($key, 60); // 1 minute window
            
            return $result;
        } catch (\Exception $e) {
            Log::error('OpenAI classification failed', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage()
            ]);
            
            return $this->getRandomClassification();
        }
    }

    /**
     * Call OpenAI API for classification
     */
    private function callOpenAI(Ticket $ticket): array
    {
        $apiKey = config('openai.api_key');
        
        if (empty($apiKey)) {
            throw new \Exception('OpenAI API key not configured');
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->timeout(30)->post('https://api.openai.com/v1/chat/completions', [
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $this->getSystemPrompt()
                ],
                [
                    'role' => 'user',
                    'content' => $this->getUserPrompt($ticket)
                ]
            ],
            'temperature' => 0.3,
            'max_tokens' => 200
        ]);

        if (!$response->successful()) {
            throw new \Exception('OpenAI API request failed: ' . $response->body());
        }

        $data = $response->json();
        $content = $data['choices'][0]['message']['content'] ?? '';

        return $this->parseOpenAIResponse($content);
    }

    /**
     * Get system prompt for OpenAI
     */
    private function getSystemPrompt(): string
    {
        $categories = implode(', ', array_keys(TicketCategories::all()));
        
        return "You are a customer support ticket classifier. Analyze the ticket content and classify it into one of these categories: {$categories}.

You must respond with ONLY a valid JSON object containing these exact keys:
- category: one of the allowed categories
- explanation: a brief explanation of why this category was chosen
- confidence: a decimal number between 0 and 1 representing your confidence

Example response:
{\"category\": \"technical\", \"explanation\": \"The ticket describes a software bug that needs technical investigation.\", \"confidence\": 0.85}";
    }

    /**
     * Get user prompt with ticket content
     */
    private function getUserPrompt(Ticket $ticket): string
    {
        return "Subject: {$ticket->subject}\n\nBody: {$ticket->body}";
    }

    /**
     * Parse OpenAI response and validate
     */
    private function parseOpenAIResponse(string $content): array
    {
        // Clean the response
        $content = trim($content);
        
        // Try to extract JSON from the response
        if (preg_match('/\{.*\}/', $content, $matches)) {
            $content = $matches[0];
        }

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON response from OpenAI: ' . json_last_error_msg());
        }

        // Validate required keys
        $requiredKeys = ['category', 'explanation', 'confidence'];
        foreach ($requiredKeys as $key) {
            if (!isset($data[$key])) {
                throw new \Exception("Missing required key: {$key}");
            }
        }

        // Validate category
        if (!TicketCategories::isValid($data['category'])) {
            $data['category'] = 'other';
        }

        // Validate confidence
        $confidence = floatval($data['confidence']);
        if ($confidence < 0 || $confidence > 1) {
            $confidence = max(0, min(1, $confidence));
        }
        $data['confidence'] = $confidence;

        return [
            'category' => $data['category'],
            'explanation' => $data['explanation'],
            'confidence' => $confidence
        ];
    }

    /**
     * Get random classification for fallback
     */
    private function getRandomClassification(): array
    {
        $categories = array_keys(TicketCategories::all());
        $category = $categories[array_rand($categories)];
        
        $explanations = [
            'billing' => 'This appears to be related to billing or payment issues.',
            'technical' => 'This seems to be a technical support request.',
            'account' => 'This appears to be related to account management.',
            'sales' => 'This seems to be a sales inquiry.',
            'other' => 'This ticket does not clearly fit into other categories.'
        ];

        return [
            'category' => $category,
            'explanation' => $explanations[$category],
            'confidence' => round(0.5 + (mt_rand(0, 45) / 100), 2) // 0.5 to 0.95
        ];
    }
}
