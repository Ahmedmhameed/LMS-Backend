<?php
$files = [
    "app/Services/Grading/ObjectiveGraderService.php",
    "app/Services/Grading/AnswerOverrideService.php",
    "app/Services/TeacherAnalyticsService.php",
    "app/Services/AI/AIGatewayService.php",
    "app/Services/AI/GradingPromptBuilder.php",
    "app/Services/AnalyticsService.php",
    "app/Policies/AnswerPolicy.php",
    "app/Events/AnswerSubmitted.php",
    "app/Providers/AppServiceProvider.php",
    "app/Jobs/GradeAnswerJob.php",
    "app/Http/Resources/AnswerResource.php",
    "app/Http/Resources/AnswerReviewResource.php",
    "app/Http/Controllers/Api/V1/GradeReviewController.php",
    "app/Http/Controllers/Api/V1/AnswerController.php"
];

rename("app/Models/Answer.php", "app/Models/LegacyAnswer.php");

$modelContent = file_get_contents("app/Models/LegacyAnswer.php");
$modelContent = str_replace("class Answer extends Model", "class LegacyAnswer extends Model", $modelContent);
$modelContent = str_replace("protected \$table = 'answers';", "", $modelContent); // Ensure it points to correct table if needed
$modelContent = preg_replace('/class LegacyAnswer extends Model\s*\{/', "class LegacyAnswer extends Model\n{\n    protected \$table = 'legacy_answers';", $modelContent);
file_put_contents("app/Models/LegacyAnswer.php", $modelContent);

foreach ($files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $content = str_replace("App\Models\Answer", "App\Models\LegacyAnswer", $content);
        $content = preg_replace('/\bAnswer::/', 'LegacyAnswer::', $content);
        $content = preg_replace('/Answer \$answer/', 'LegacyAnswer $answer', $content);
        file_put_contents($file, $content);
    }
}
echo "Done replacing references.\n";
