<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $teacher = User::where('email', 'teacher@example.com')->first();
        $student = User::where('email', 'student@example.com')->first();

        $rows = [];

        if ($teacher) {
            $rows[] = [
                'id' => Str::uuid(),
                'type' => 'App\\Notifications\\SubmissionReceived',
                'notifiable_type' => User::class,
                'notifiable_id' => $teacher->id,
                'data' => json_encode(['title' => 'New submission awaiting review', 'body' => 'A student submitted an assignment for your review.']),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $rows[] = [
                'id' => Str::uuid(),
                'type' => 'App\\Notifications\\AiDraftsReady',
                'notifiable_type' => User::class,
                'notifiable_id' => $teacher->id,
                'data' => json_encode(['title' => 'AI question drafts ready', 'body' => 'New AI-generated question drafts are pending your approval.']),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($student) {
            $rows[] = [
                'id' => Str::uuid(),
                'type' => 'App\\Notifications\\GradeReleased',
                'notifiable_type' => User::class,
                'notifiable_id' => $student->id,
                'data' => json_encode(['title' => 'Grade released', 'body' => 'Your submission has been graded and released.']),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (! empty($rows)) {
            DB::table('notifications')->insert($rows);
        }
    }
}
