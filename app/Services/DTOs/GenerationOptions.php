<?php

namespace App\Services\DTOs;

class GenerationOptions
{
    public function __construct(
        public readonly int $count = 5,
        public readonly array $types = ['short_answer', 'essay', 'mcq'],
        public readonly string $difficulty = 'medium',
        public readonly ?string $batchId = null,
    ) {}

    public function toArray(): array
    {
        return [
            'count' => $this->count,
            'types' => $this->types,
            'difficulty' => $this->difficulty,
            'batch_id' => $this->batchId,
        ];
    }
}
