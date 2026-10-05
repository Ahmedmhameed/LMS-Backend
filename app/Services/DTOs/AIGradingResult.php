<?php

namespace App\Services\DTOs;

class AIGradingResult
{
    public function __construct(
        public readonly float $score,
        public readonly string $feedback,
        public readonly float $confidence,
        public readonly ?array $matchedCriteria = null,
        public readonly ?string $prompt = null,
        public readonly ?array $rawResponse = null,
        public readonly ?array $usage = null,
    ) {}

    public static function fromArray(array $data, ?float $maxPoints = null): self
    {
        $rawScore = (float) ($data['score'] ?? 0);

        // Clamp score between 0 and maxPoints (if provided) or floor at 0
        $score = max(0.0, $rawScore);
        if ($maxPoints !== null && $maxPoints > 0) {
            $score = min($maxPoints, $score);
        }

        $confidence = max(0.0, min(1.0, (float) ($data['confidence'] ?? 0.5)));

        return new self(
            score: $score,
            feedback: trim((string) ($data['feedback'] ?? 'No feedback provided.')),
            confidence: $confidence,
            matchedCriteria: is_array($data['matched_criteria'] ?? null) ? $data['matched_criteria'] : null,
            prompt: $data['prompt'] ?? null,
            rawResponse: $data['raw_response'] ?? null,
            usage: $data['usage'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'score' => $this->score,
            'feedback' => $this->feedback,
            'confidence' => $this->confidence,
            'matched_criteria' => $this->matchedCriteria,
            'prompt' => $this->prompt,
            'raw_response' => $this->rawResponse,
            'usage' => $this->usage,
        ];
    }
}
