<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Module;
use App\Models\Lesson;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Database\Seeder;
use App\Enums\AiGradingMode;

class DemoCourseSeeder extends Seeder
{
    public function run(): void
    {
        $coursesData = [
            [
                'name' => 'Modern Web Development',
                'teacher' => 'james.wilson@lms.test',
                'description' => 'A comprehensive guide to building modern, responsive web applications using React, Tailwind CSS, and Laravel.',
                'mode' => AiGradingMode::AutoRelease,
                'modules' => [
                    'Module 1 — Foundations' => [
                        'Lesson 1 — Course Orientation',
                        'Lesson 2 — Development Environment',
                        'Lesson 3 — Core Concepts'
                    ],
                    'Module 2 — Building Applications' => [
                        'Lesson 1 — Components',
                        'Lesson 2 — State Management',
                        'Lesson 3 — API Integration'
                    ],
                    'Module 3 — Advanced Topics' => [
                        'Lesson 1 — Routing',
                        'Lesson 2 — Authentication',
                        'Lesson 3 — Deployment'
                    ]
                ]
            ],
            [
                'name' => 'Database Systems & PostgreSQL',
                'teacher' => 'emily.carter@lms.test',
                'description' => 'Deep dive into relational database design, query optimization, and advanced PostgreSQL features.',
                'mode' => AiGradingMode::ReviewRequired,
                'modules' => [
                    'Module 1 — Relational Theory' => [
                        'Lesson 1 — Introduction to RDBMS',
                        'Lesson 2 — Normalization Forms',
                        'Lesson 3 — ER Diagrams'
                    ],
                    'Module 2 — SQL Deep Dive' => [
                        'Lesson 1 — Advanced Joins',
                        'Lesson 2 — Subqueries and CTEs',
                        'Lesson 3 — Window Functions'
                    ],
                    'Module 3 — Performance' => [
                        'Lesson 1 — Indexing Strategies',
                        'Lesson 2 — Query Execution Plans',
                        'Lesson 3 — Vacuuming and Maintenance'
                    ]
                ]
            ],
            [
                'name' => 'Discrete Mathematics',
                'teacher' => 'michael.anderson@lms.test',
                'description' => 'Fundamentals of discrete mathematics essential for computer science, including logic, sets, and graph theory.',
                'mode' => AiGradingMode::AutoRelease,
                'modules' => [
                    'Module 1 — Logic and Proofs' => [
                        'Lesson 1 — Propositional Logic',
                        'Lesson 2 — Predicates and Quantifiers',
                        'Lesson 3 — Methods of Proof'
                    ],
                    'Module 2 — Structures' => [
                        'Lesson 1 — Sets and Operations',
                        'Lesson 2 — Functions',
                        'Lesson 3 — Sequences and Summations'
                    ],
                    'Module 3 — Combinatorics' => [
                        'Lesson 1 — Basics of Counting',
                        'Lesson 2 — Pigeonhole Principle',
                        'Lesson 3 — Permutations and Combinations'
                    ]
                ]
            ],
            [
                'name' => 'Software Engineering',
                'teacher' => 'james.wilson@lms.test',
                'description' => 'Methodologies and practices for designing, developing, and maintaining large-scale software systems.',
                'mode' => AiGradingMode::ReviewRequired,
                'modules' => [
                    'Module 1 — Process Models' => [
                        'Lesson 1 — Agile vs Waterfall',
                        'Lesson 2 — Scrum Framework',
                        'Lesson 3 — Kanban'
                    ],
                    'Module 2 — Requirements' => [
                        'Lesson 1 — Elicitation',
                        'Lesson 2 — User Stories',
                        'Lesson 3 — SRS Documentation'
                    ],
                    'Module 3 — Architecture' => [
                        'Lesson 1 — Design Patterns',
                        'Lesson 2 — Microservices vs Monoliths',
                        'Lesson 3 — System Design Basics'
                    ]
                ]
            ],
            [
                'name' => 'Introduction to Artificial Intelligence',
                'teacher' => 'emily.carter@lms.test',
                'description' => 'Explore the foundations of AI, machine learning algorithms, and real-world applications.',
                'mode' => AiGradingMode::AutoRelease,
                'modules' => [
                    'Module 1 — Fundamentals' => [
                        'Lesson 1 — What is AI?',
                        'Lesson 2 — Search Algorithms',
                        'Lesson 3 — Heuristics'
                    ],
                    'Module 2 — Machine Learning' => [
                        'Lesson 1 — Supervised Learning',
                        'Lesson 2 — Unsupervised Learning',
                        'Lesson 3 — Neural Networks Basics'
                    ],
                    'Module 3 — Advanced AI' => [
                        'Lesson 1 — Deep Learning',
                        'Lesson 2 — Natural Language Processing',
                        'Lesson 3 — AI Ethics'
                    ]
                ]
            ]
        ];

        foreach ($coursesData as $data) {
            $teacher = User::where('email', $data['teacher'])->first();
            
            $course = Course::create([
                'teacher_id' => $teacher->id,
                'name' => $data['name'],
                'description' => $data['description'],
                'ai_grading_mode' => $data['mode']->value,
                'status' => 'published',
                'visibility' => 'public',
                'enrollment_mode' => 'auto_accept',
                'completion_min_progress_percent' => 100,
                'certificate_enabled' => true,
                'created_at' => now()->subMonths(2),
            ]);

            $modOrder = 1;
            foreach ($data['modules'] as $modTitle => $lessons) {
                $module = Module::create([
                    'course_id' => $course->id,
                    'title' => $modTitle,
                    'description' => 'Overview of ' . $modTitle,
                    'order' => $modOrder++,
                    'is_visible' => true,
                    'status' => 'published',
                    'created_at' => now()->subMonths(2)->addDays(rand(1, 5)),
                ]);

                $lesOrder = 1;
                foreach ($lessons as $lesTitle) {
                    $lesson = Lesson::create([
                        'module_id' => $module->id,
                        'title' => $lesTitle,
                        'description' => 'Detailed learning materials for ' . $lesTitle,
                        'content' => '<h1>' . $lesTitle . '</h1><p>Welcome to this lesson. Here you will learn the core concepts and applications relevant to this topic.</p>',
                        'type' => 'text',
                        'order' => $lesOrder++,
                        'status' => 'published',
                        'is_visible' => true,
                        'is_required' => true,
                        'estimated_duration_minutes' => rand(15, 60),
                        'created_at' => $module->created_at->addDays(rand(1, 2)),
                    ]);

                    // Add a resource to the first lesson of each module
                    if ($lesOrder === 2) {
                        Resource::create([
                            'module_id' => $module->id,
                            'lesson_id' => $lesson->id,
                            'title' => 'Lecture Slides: ' . $lesTitle,
                            'type' => 'file',
                            'file_path' => 'demo/slides.pdf',
                            'file_name' => 'slides.pdf',
                            'mime_type' => 'application/pdf',
                            'file_size' => 1024 * 1024 * rand(1, 5),
                            'order' => 1,
                            'is_visible' => true,
                            'is_required' => false,
                            'status' => 'published',
                            'created_at' => $lesson->created_at,
                        ]);
                    }
                }
            }
        }
    }
}
