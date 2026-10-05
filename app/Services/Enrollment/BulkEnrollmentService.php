<?php

namespace App\Services\Enrollment;

use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BulkEnrollmentService
{
    /**
     * Preview CSV content for student enrollment.
     */
    public function previewCsv(Course $course, string $csvContent): array
    {
        $rows = $this->parseCsvLines($csvContent);
        if (count($rows) > 500) {
            throw new \InvalidArgumentException('Bulk enrollment CSV exceeds maximum limit of 500 rows per batch.');
        }

        $enrolledUserIds = $course->students()->pluck('users.id')->toArray();

        $previewRows = [];
        $enrolledCount = 0;
        $alreadyEnrolledCount = 0;
        $invalidCount = 0;
        $notFoundCount = 0;

        foreach ($rows as $idx => $row) {
            $email = trim($row['email'] ?? '');
            $name = trim($row['name'] ?? '');

            if (empty($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $invalidCount++;
                $previewRows[] = [
                    'row' => $idx + 1,
                    'email' => $email,
                    'name' => $name,
                    'status' => 'invalid_email',
                    'message' => 'Invalid or missing email address.',
                ];
                continue;
            }

            $user = User::where('email', $email)->first();

            if ($user) {
                if (in_array($user->id, $enrolledUserIds)) {
                    $alreadyEnrolledCount++;
                    $previewRows[] = [
                        'row' => $idx + 1,
                        'email' => $email,
                        'name' => $user->name,
                        'user_id' => $user->id,
                        'status' => 'already_enrolled',
                        'message' => 'Student is already enrolled in this course.',
                    ];
                } else {
                    $enrolledCount++;
                    $previewRows[] = [
                        'row' => $idx + 1,
                        'email' => $email,
                        'name' => $user->name,
                        'user_id' => $user->id,
                        'status' => 'ready_to_enroll',
                        'message' => 'Existing user found and ready for enrollment.',
                    ];
                }
            } else {
                $enrolledCount++;
                $previewRows[] = [
                    'row' => $idx + 1,
                    'email' => $email,
                    'name' => ! empty($name) ? $name : 'Student User',
                    'user_id' => null,
                    'status' => 'will_create_user',
                    'message' => 'New student account will be created and enrolled.',
                ];
            }
        }

        return [
            'total_rows' => count($rows),
            'ready_to_enroll' => $enrolledCount,
            'already_enrolled' => $alreadyEnrolledCount,
            'invalid_rows' => $invalidCount,
            'rows' => $previewRows,
        ];
    }

    /**
     * Process CSV rows and execute transactional enrollment.
     */
    public function executeEnrollment(Course $course, array $rows): array
    {
        if (count($rows) > 500) {
            throw new \InvalidArgumentException('Bulk enrollment execution exceeds maximum limit of 500 rows per batch.');
        }

        return DB::transaction(function () use ($course, $rows) {
            $enrolled = 0;
            $alreadyEnrolled = 0;
            $createdUsers = 0;
            $failed = 0;

            foreach ($rows as $row) {
                $email = trim($row['email'] ?? '');
                if (empty($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $failed++;
                    continue;
                }

                $user = User::where('email', $email)->first();

                if (! $user) {
                    $name = ! empty($row['name']) ? trim($row['name']) : 'Student User';
                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => Hash::make(Str::random(16)),
                    ]);
                    $user->assignRole('student');
                    $createdUsers++;
                }

                if ($course->students()->where('users.id', $user->id)->exists()) {
                    $alreadyEnrolled++;
                } else {
                    $course->students()->attach($user->id);
                    $enrolled++;
                }
            }

            return [
                'total_processed' => count($rows),
                'enrolled' => $enrolled,
                'already_enrolled' => $alreadyEnrolled,
                'created_users' => $createdUsers,
                'failed' => $failed,
            ];
        });
    }

    protected function parseCsvLines(string $csvContent): array
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $csvContent));
        $rows = [];
        $headers = [];

        foreach ($lines as $i => $line) {
            $line = trim($line);
            if (empty($line)) continue;

            $data = str_getcsv($line);
            if ($i === 0 && (strtolower($data[0]) === 'email' || strtolower($data[0]) === 'name')) {
                $headers = array_map('strtolower', array_map('trim', $data));
                continue;
            }

            if (! empty($headers)) {
                $row = [];
                foreach ($headers as $colIdx => $colName) {
                    $row[$colName] = $data[$colIdx] ?? '';
                }
                $rows[] = $row;
            } else {
                $rows[] = [
                    'email' => $data[0] ?? '',
                    'name' => $data[1] ?? '',
                ];
            }
        }

        return $rows;
    }
}
