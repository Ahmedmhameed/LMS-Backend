<?php

namespace App\Services\Question;

use App\Models\Question;
use App\Models\Topic;
use Illuminate\Support\Facades\DB;

class QuestionImportExportService
{
    /**
     * Preview and validate raw content (GIFT, JSON, or CSV).
     */
    public function previewImport(string $rawContent, string $format = 'json'): array
    {
        $parsedQuestions = $this->parseContent($rawContent, $format);

        $validCount = 0;
        $invalidCount = 0;
        $validatedList = [];
        $globalErrors = [];

        foreach ($parsedQuestions as $idx => $q) {
            $errors = [];
            $warnings = [];

            if (empty($q['prompt'])) {
                $errors[] = "Question #".($idx + 1).": Prompt is required.";
            }

            $type = $q['type'] ?? 'mcq';
            if (! in_array($type, ['mcq', 'true_false', 'short_answer', 'essay'])) {
                $errors[] = "Question #".($idx + 1).": Unsupported type '{$type}'. Allowed: mcq, true_false, short_answer, essay.";
            }

            if ($type === 'mcq' && empty($q['options'])) {
                $errors[] = "Question #".($idx + 1).": MCQ questions must contain multiple choice options.";
            }

            if (in_array($type, ['mcq', 'true_false']) && empty($q['correct_option'])) {
                $errors[] = "Question #".($idx + 1).": Correct option indicator is required.";
            }

            $points = (float) ($q['points'] ?? 5);

            if (empty($errors)) {
                $validCount++;
                $validatedList[] = [
                    'index' => $idx + 1,
                    'prompt' => $q['prompt'],
                    'type' => $type,
                    'points' => $points,
                    'options' => $q['options'] ?? null,
                    'correct_option' => $q['correct_option'] ?? null,
                    'model_answer' => $q['model_answer'] ?? null,
                    'status' => 'valid',
                    'warnings' => $warnings,
                ];
            } else {
                $invalidCount++;
                $validatedList[] = [
                    'index' => $idx + 1,
                    'prompt' => $q['prompt'] ?? 'Untitled',
                    'type' => $type,
                    'points' => $points,
                    'status' => 'invalid',
                    'errors' => $errors,
                ];
            }
        }

        return [
            'total_questions' => count($parsedQuestions),
            'valid_questions' => $validCount,
            'invalid_questions' => $invalidCount,
            'questions' => $validatedList,
            'errors' => $globalErrors,
        ];
    }

    /**
     * Perform transactional import of valid questions into a Topic.
     */
    public function importQuestions(Topic $topic, array $questions): int
    {
        if (count($questions) > 100) {
            throw new \InvalidArgumentException('Question import exceeds maximum limit of 100 questions per batch.');
        }

        return DB::transaction(function () use ($topic, $questions) {
            $importedCount = 0;

            foreach ($questions as $idx => $q) {
                if (($q['status'] ?? 'valid') !== 'valid') {
                    continue;
                }

                $prompt = trim($q['prompt'] ?? '');
                if (empty($prompt)) {
                    throw new \InvalidArgumentException("Question #".($idx + 1).": Prompt is required.");
                }

                $type = $q['type'] ?? 'mcq';
                if (! in_array($type, ['mcq', 'true_false', 'short_answer', 'essay'])) {
                    throw new \InvalidArgumentException("Question #".($idx + 1).": Unsupported type '{$type}'.");
                }

                $points = (float) ($q['points'] ?? 5);
                if ($points < 0 || $points > 1000) {
                    throw new \InvalidArgumentException("Question #".($idx + 1).": Points must be non-negative.");
                }

                if ($type === 'mcq' && (empty($q['options']) || ! is_array($q['options']))) {
                    throw new \InvalidArgumentException("Question #".($idx + 1).": MCQ questions must contain valid options.");
                }

                Question::create([
                    'topic_id' => $topic->id,
                    'prompt' => $prompt,
                    'type' => $type,
                    'points' => $points,
                    'options' => $q['options'] ?? null,
                    'correct_option' => $q['correct_option'] ?? null,
                    'model_answer' => $q['model_answer'] ?? null,
                    'status' => 'approved',
                    'source' => 'import',
                ]);

                $importedCount++;
            }

            return $importedCount;
        });
    }

    /**
     * Export topic questions to structured array or GIFT format string.
     */
    public function exportQuestions(Topic $topic, string $format = 'json'): string
    {
        $questions = Question::where('topic_id', $topic->id)->get();

        if ($format === 'gift') {
            $giftOutput = [];
            foreach ($questions as $q) {
                $giftOutput[] = "// Question ID: {$q->id}\n::{$q->prompt}:: {$q->prompt} {";
                if ($q->type === 'mcq' && is_array($q->options)) {
                    foreach ($q->options as $key => $optText) {
                        $prefix = ($key === $q->correct_option) ? '=' : '~';
                        $giftOutput[] = "  {$prefix}{$optText}";
                    }
                }
                $giftOutput[] = "}\n";
            }
            return implode("\n", $giftOutput);
        }

        return json_encode($questions, JSON_PRETTY_PRINT);
    }

    protected function parseContent(string $rawContent, string $format): array
    {
        if ($format === 'gift') {
            return $this->parseGift($rawContent);
        }

        $decoded = json_decode($rawContent, true);
        if (is_array($decoded)) {
            return isset($decoded['questions']) ? $decoded['questions'] : $decoded;
        }

        return [];
    }

    protected function parseGift(string $giftText): array
    {
        $questions = [];
        $lines = explode("\n", $giftText);
        $currentPrompt = '';
        $currentOptions = [];
        $correctOption = null;
        $inAnswers = false;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || str_starts_with($line, '//')) {
                continue;
            }

            if (str_contains($line, '{')) {
                $parts = explode('{', $line, 2);
                $currentPrompt = trim(preg_replace('/^::.*?::/', '', $parts[0]));
                $inAnswers = true;
                continue;
            }

            if ($inAnswers) {
                if (str_contains($line, '}')) {
                    $inAnswers = false;
                    $questions[] = [
                        'prompt' => $currentPrompt,
                        'type' => 'mcq',
                        'points' => 5,
                        'options' => $currentOptions,
                        'correct_option' => $correctOption,
                    ];
                    $currentPrompt = '';
                    $currentOptions = [];
                    $correctOption = null;
                    continue;
                }

                $cleanLine = trim($line);
                if (str_starts_with($cleanLine, '=')) {
                    $optKey = chr(65 + count($currentOptions)); // A, B, C...
                    $optVal = trim(substr($cleanLine, 1));
                    $currentOptions[$optKey] = $optVal;
                    $correctOption = $optKey;
                } elseif (str_starts_with($cleanLine, '~')) {
                    $optKey = chr(65 + count($currentOptions));
                    $optVal = trim(substr($cleanLine, 1));
                    $currentOptions[$optKey] = $optVal;
                }
            }
        }

        return $questions;
    }
}
