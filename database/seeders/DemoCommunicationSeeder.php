<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;
use App\Models\Forum;
use App\Models\ForumThread;
use App\Models\ForumPost;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Announcement;
use App\Models\AnnouncementRead;

class DemoCommunicationSeeder extends Seeder
{
    public function run(): void
    {
        $courses = Course::with(['teacher', 'students'])->get();
        
        foreach ($courses as $course) {
            // Forum
            $forum = Forum::create([
                'course_id' => $course->id,
                'title' => 'General Discussion',
                'description' => 'A place for students to discuss topics related to ' . $course->name,
                'is_pinned' => true,
                'created_at' => $course->created_at->addDays(1),
            ]);
            
            // Threads
            if ($course->students->count() > 0) {
                $studentA = $course->students->first();
                $thread = ForumThread::create([
                    'forum_id' => $forum->id,
                    'author_id' => $studentA->id,
                    'title' => 'Study resources for the midterm',
                    'body' => 'Does anyone have good study guides or external resources for the upcoming midterm?',
                    'is_pinned' => false,
                    'is_locked' => false,
                    'status' => 'published',
                    'created_at' => now()->subDays(5),
                ]);
                
                // Replies
                if ($course->students->count() > 1) {
                    $studentB = $course->students[1];
                    ForumPost::create([
                        'thread_id' => $thread->id,
                        'author_id' => $studentB->id,
                        'body' => 'I found a great YouTube playlist covering these topics, I will share the link in the discord.',
                        'created_at' => now()->subDays(4),
                    ]);
                }
                
                ForumPost::create([
                    'thread_id' => $thread->id,
                    'author_id' => $course->teacher->id,
                    'body' => 'I have also uploaded additional practice problems to the resources section.',
                    'created_at' => now()->subDays(3),
                ]);
            }
            
            // Announcements
            $announcement = Announcement::create([
                'course_id' => $course->id,
                'author_id' => $course->teacher->id,
                'title' => 'Assignment deadline reminder',
                'body' => 'Please remember that your next assignment is due strictly on time. Late submissions will incur a penalty.',
                'status' => 'published',
                'published_at' => now()->subDays(2),
            ]);
            
            // Mark as read for some students
            foreach ($course->students->take(3) as $student) {
                AnnouncementRead::create([
                    'announcement_id' => $announcement->id,
                    'student_id' => $student->id,
                    'read_at' => now()->subDays(1),
                ]);
            }
        }
        
        // Direct Messages
        // Find a random teacher and student for a conversation
        $teacher = User::role('teacher')->first();
        $student = User::role('student')->first();
        
        if ($teacher && $student) {
            $conversation = Conversation::create([
                'course_id' => Course::where('teacher_id', $teacher->id)->first()?->id,
                'type' => 'direct',
                'title' => null,
                'created_by' => $student->id,
                'created_at' => now()->subDays(3),
            ]);
            
            $conversation->participants()->create([
                'user_id' => $student->id,
                'joined_at' => now()->subDays(3),
                'last_read_at' => now()
            ]);
            
            $conversation->participants()->create([
                'user_id' => $teacher->id,
                'joined_at' => now()->subDays(3),
                'last_read_at' => now()->subHours(1)
            ]);
            
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $student->id,
                'body' => 'Hello Professor, I have a question about the assignment deadline. Can I submit it a day late due to a medical issue?',
                'created_at' => now()->subDays(3),
            ]);
            
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $teacher->id,
                'body' => 'Hi. Yes, I can grant you an extension. I will update the system shortly.',
                'created_at' => now()->subDays(2),
            ]);
            
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $student->id,
                'body' => 'Thank you so much!',
                'created_at' => now()->subHours(2),
            ]);
        }
    }
}
