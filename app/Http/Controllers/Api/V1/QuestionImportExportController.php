<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Topic;
use App\Services\Question\QuestionImportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class QuestionImportExportController extends Controller
{
    public function __construct(protected QuestionImportExportService $importExportService) {}

    public function previewImport(Request $request, Topic $topic): JsonResponse
    {
        $this->authorizeTopicTeacher($request, $topic);

        $validated = $request->validate([
            'file' => ['nullable', 'file', 'max:5120'], // Max 5MB
            'content' => ['nullable', 'string', 'max:500000'], // Max 500KB text
            'format' => ['required', 'string', 'in:gift,json,csv'],
        ]);

        $rawContent = '';
        if ($request->hasFile('file')) {
            $rawContent = file_get_contents($request->file('file')->getRealPath());
        } elseif (! empty($validated['content'])) {
            $rawContent = $validated['content'];
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Either file or content string must be provided.',
            ], 422);
        }

        $preview = $this->importExportService->previewImport($rawContent, $validated['format']);

        return response()->json([
            'success' => true,
            'data' => $preview,
        ]);
    }

    public function import(Request $request, Topic $topic): JsonResponse
    {
        $this->authorizeTopicTeacher($request, $topic);

        $validated = $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:100'],
            'questions.*.prompt' => ['required', 'string', 'max:5000'],
            'questions.*.type' => ['required', 'string'],
            'questions.*.points' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'questions.*.options' => ['nullable'],
            'questions.*.correct_option' => ['nullable', 'string'],
            'questions.*.model_answer' => ['nullable', 'string'],
            'questions.*.status' => ['nullable', 'string'],
        ]);

        $count = $this->importExportService->importQuestions($topic, $validated['questions']);

        return response()->json([
            'success' => true,
            'message' => "Successfully imported {$count} questions into topic '{$topic->title}'.",
            'data' => [
                'imported_count' => $count,
            ],
        ]);
    }

    public function export(Request $request, Topic $topic): Response
    {
        $this->authorizeTopicTeacher($request, $topic);

        $format = $request->query('format', 'json');
        $output = $this->importExportService->exportQuestions($topic, $format);

        $filename = "topic-{$topic->id}-questions." . ($format === 'gift' ? 'txt' : 'json');
        $contentType = $format === 'gift' ? 'text/plain' : 'application/json';

        return response($output, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    protected function authorizeTopicTeacher(Request $request, Topic $topic): void
    {
        $user = $request->user();
        if (! $user->hasRole('admin') && (! $user->hasRole('teacher') || $topic->course->teacher_id !== $user->id)) {
            abort(403, 'Unauthorized to manage question bank for this course topic.');
        }
    }
}
