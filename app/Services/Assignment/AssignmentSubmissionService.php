<?php

namespace App\Services\Assignment;

use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\AssignmentSubmissionFile;
use App\Models\AssignmentSubmissionVersion;
use App\Models\Group;
use App\Models\Submission;
use App\Models\User;
use App\Services\FileStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mime\MimeTypes;

class AssignmentSubmissionService
{
    public function __construct(
        protected AssignmentDeadlineService $deadlineService,
        protected FileStorageService $fileStorageService
    ) {}

    /**
     * Submit an assignment attempt with text and/or file attachments inside an atomic transaction.
     *
     * @param  array<UploadedFile>  $uploadedFiles
     */
    public function submitAttempt(
        Assignment $assignment,
        User $student,
        ?string $submissionText = null,
        array $uploadedFiles = []
    ): AssignmentSubmissionVersion {
        return DB::transaction(function () use ($assignment, $student, $submissionText, $uploadedFiles) {
            // Determine group if group assignment
            $group = null;
            if ($assignment->is_group_assignment) {
                $group = $student->groups()->where('course_id', $assignment->course_id)->first();
                if (! $group) {
                    throw new \InvalidArgumentException('You must belong to a group in this course to submit this group assignment.');
                }
            }

            // Lock existing submission for update to prevent concurrent duplicate submissions
            $submissionQuery = Submission::where('assignment_id', $assignment->id);
            if ($group) {
                $submissionQuery->where('group_id', $group->id);
            } else {
                $submissionQuery->where('student_id', $student->id);
            }

            $submission = $submissionQuery->lockForUpdate()->first();

            $memberSnapshot = null;
            if ($group) {
                $memberIds = $group->members()->pluck('users.id')->toArray();
                $memberSnapshot = ['member_ids' => $memberIds];
            }

            if (! $submission) {
                $submission = Submission::create([
                    'assignment_id' => $assignment->id,
                    'student_id' => $student->id,
                    'group_id' => $group?->id,
                    'group_members_snapshot' => $memberSnapshot,
                    'status' => SubmissionStatus::Submitted,
                    'submitted_at' => now(),
                ]);
            } elseif ($group && empty($submission->group_members_snapshot)) {
                $submission->update([
                    'group_members_snapshot' => $memberSnapshot,
                ]);
            }

            // Version calculation
            $currentVersionCount = $submission->versions()->count();
            $maxAttempts = $assignment->max_attempts ?? 1;

            if ($currentVersionCount >= $maxAttempts) {
                throw new \InvalidArgumentException("Maximum allowed attempts ({$maxAttempts}) reached for this assignment.");
            }

            // Resubmission policy check if previous version exists and has been graded
            if ($currentVersionCount > 0) {
                if (! $assignment->allow_resubmission) {
                    throw new \InvalidArgumentException('Resubmissions are not enabled for this assignment.');
                }

                if (! $assignment->resubmission_after_grading && $submission->status === SubmissionStatus::Graded) {
                    throw new \InvalidArgumentException('Resubmission after grading is not permitted.');
                }
            }

            // Validate uploaded files against assignment settings
            $this->validateFiles($assignment, $uploadedFiles);

            // Deadline & Late penalty evaluation
            $now = now();
            $timeEval = $this->deadlineService->evaluateSubmissionTime($assignment, $now, $student, $group);

            if (! $timeEval['is_allowed']) {
                throw new \InvalidArgumentException($timeEval['rejection_reason'] ?? 'Submission rejected due to deadline policy.');
            }

            $nextVersionNumber = $currentVersionCount + 1;

            $version = AssignmentSubmissionVersion::create([
                'submission_id' => $submission->id,
                'version_number' => $nextVersionNumber,
                'submission_text' => $submissionText,
                'submitted_at' => $now,
                'is_late' => $timeEval['is_late'],
                'late_duration_minutes' => $timeEval['late_duration_minutes'],
                'applied_penalty_points' => $timeEval['penalty_points'],
                'status' => 'submitted',
            ]);

            // Save uploaded files
            foreach ($uploadedFiles as $file) {
                $realPath = $file->getRealPath();
                $checksum = ($realPath && file_exists($realPath)) ? md5_file($realPath) : null;

                $storedInfo = $this->fileStorageService->storeSubmissionFile($file);
                AssignmentSubmissionFile::create([
                    'submission_version_id' => $version->id,
                    'original_name' => $storedInfo['file_name'],
                    'stored_name' => basename($storedInfo['file_path']),
                    'disk' => 'local',
                    'path' => $storedInfo['file_path'],
                    'mime_type' => $storedInfo['mime_type'],
                    'size' => $storedInfo['file_size'],
                    'checksum' => $checksum,
                ]);
            }

            // Update main submission reference
            $submission->update([
                'active_version_id' => $version->id,
                'status' => SubmissionStatus::Submitted,
                'submitted_at' => $now,
            ]);

            return $version->load('files');
        });
    }

    /**
     * Validate uploaded files against assignment file constraints.
     *
     * @param  array<UploadedFile>  $files
     */
    protected function validateFiles(Assignment $assignment, array $files): void
    {
        if (empty($files)) {
            return;
        }

        $maxFiles = $assignment->max_files_count ?? 5;
        if (count($files) > $maxFiles) {
            throw new \InvalidArgumentException("Exceeded maximum allowed files limit of {$maxFiles}.");
        }

        $maxSizeMb = $assignment->max_file_size_mb ?? 20;
        $maxSizeBytes = $maxSizeMb * 1024 * 1024;
        $allowedTypes = $assignment->allowed_file_types ?? [];

        foreach ($files as $file) {
            if ($file->getSize() > $maxSizeBytes) {
                throw new \InvalidArgumentException("File '{$file->getClientOriginalName()}' exceeds maximum size limit of {$maxSizeMb}MB.");
            }

            $mime = $file->getMimeType();
            $extension = strtolower($file->getClientOriginalExtension());
            if ($extension === 'doc' || $mime === 'application/msword') {
                throw new \InvalidArgumentException('Legacy .doc files are not supported. Upload a file in an allowed format.');
            }

            $matchesAllowedExtension = $mime !== null
                && in_array($extension, MimeTypes::getDefault()->getExtensions($mime), true)
                && (in_array($extension, $allowedTypes, true) || in_array(".{$extension}", $allowedTypes, true));

            if ($allowedTypes !== [] && ! in_array($mime, $allowedTypes, true) && ! $matchesAllowedExtension) {
                throw new \InvalidArgumentException('The submission file content does not match an allowed file type.');
            }
        }
    }
}
