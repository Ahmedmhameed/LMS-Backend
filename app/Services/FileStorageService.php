<?php

namespace App\Services;

use App\Models\AssignmentSubmissionFile;
use App\Models\Resource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileStorageService
{
    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'image/jpeg',
        'image/png',
        'image/webp',
        'audio/mpeg',
        'video/mp4',
    ];

    public function storeResourceFile(UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        if (strtolower($file->getClientOriginalExtension()) === 'doc' || $mime === 'application/msword') {
            throw ValidationException::withMessages(['file' => 'Legacy .doc files are not supported. Upload a .docx file instead.']);
        }

        if (! in_array($mime, self::ALLOWED_MIME_TYPES)) {
            throw new \InvalidArgumentException("Invalid file type: {$mime}. Only documents, images, and audio/video are allowed.");
        }

        $size = $file->getSize();
        if ($size > 20 * 1024 * 1024) { // 20MB limit
            throw new \InvalidArgumentException('File exceeds maximum size limit of 20MB.');
        }

        $originalName = $file->getClientOriginalName();
        $path = $file->store('protected_resources', 'local');

        return [
            'file_path' => $path,
            'file_name' => $originalName,
            'mime_type' => $mime,
            'file_size' => $size,
        ];
    }

    public function streamResourceFile(Resource $resource): StreamedResponse
    {
        if (! $resource->file_path || ! Storage::disk('local')->exists($resource->file_path)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('local')->response(
            $resource->file_path,
            $resource->file_name,
            [
                'Content-Type' => $resource->mime_type ?? 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="'.addslashes($resource->file_name).'"',
            ]
        );
    }

    public function storeSubmissionFile(UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        $size = $file->getSize();
        $originalName = $file->getClientOriginalName();
        $storedName = Str::random(40).'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs('submission_files', $storedName, 'local');

        return [
            'file_path' => $path,
            'file_name' => $originalName,
            'stored_name' => $storedName,
            'mime_type' => $mime,
            'file_size' => $size,
        ];
    }

    public function streamSubmissionFile(AssignmentSubmissionFile $file): StreamedResponse
    {
        if (! $file->path || ! Storage::disk('local')->exists($file->path)) {
            abort(404, 'Submission file not found.');
        }

        return Storage::disk('local')->response(
            $file->path,
            $file->original_name,
            [
                'Content-Type' => $file->mime_type ?? 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="'.addslashes($file->original_name).'"',
            ]
        );
    }
}
