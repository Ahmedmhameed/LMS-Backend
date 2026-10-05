<?php

$tables = [
    ['assessments', 'legacy_assignment_id'],
    ['assessments', 'legacy_quiz_id'],
    ['attempts', 'legacy_submission_version_id'],
    ['attempts', 'legacy_quiz_attempt_id'],
    ['answers', 'legacy_quiz_attempt_answer_id'],
    ['ai_evaluations', 'legacy_ai_grading_log_id'],
    ['content_items', 'legacy_topic_id'],
    ['content_items', 'legacy_lesson_id'],
    ['content_items', 'legacy_resource_id'],
];

echo "--- Existing Duplicate Audit ---\n";
foreach ($tables as $t) {
    $table = $t[0];
    $col = $t[1];
    $res = DB::select("SELECT {$col} FROM {$table} WHERE {$col} IS NOT NULL GROUP BY {$col} HAVING COUNT(*) > 1");
    echo "{$table}.{$col}: " . count($res) . "\n";
}

$res = DB::select("SELECT attempt_id FROM answers WHERE question_id IS NULL GROUP BY attempt_id HAVING COUNT(*) > 1");
echo "answers.synthetic (attempt_id WHERE question_id IS NULL): " . count($res) . "\n";
