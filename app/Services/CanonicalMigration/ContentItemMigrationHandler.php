<?php

namespace App\Services\CanonicalMigration;

use App\Models\ContentItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ContentItemMigrationHandler
{
    /**
     * Migrate legacy Topics, Lessons, and Resources to canonical ContentItems.
     * Returns an array of projected models.
     */
    public function migrateTopic(int $legacyTopicId, MigrationExecutionMode $mode = MigrationExecutionMode::NORMAL): array
    {
        $topic = DB::table('topics')->where('id', $legacyTopicId)->first();
        if (!$topic) {
            throw new \Exception("Legacy topic {$legacyTopicId} not found");
        }

        $content = ContentItem::firstOrNew(['legacy_topic_id' => $topic->id]);
        if (!$content->exists) {
            $content->id = (string) Str::uuid();
        }
        $content->fill([
            'course_id' => $topic->course_id,
            'title' => $topic->title,
            'body_text' => $topic->curriculum_text ?? $topic->description ?? '',
            'item_type' => 'topic',
            'status' => 'published', // Assuming topics are active
            'created_at' => $topic->created_at,
            'updated_at' => $topic->updated_at,
        ]);
        
        if ($mode === MigrationExecutionMode::NORMAL) {
            $content->save();
        }
        
        return [
            'content_item' => $content,
        ];
    }
    
    public function migrateResource(int $legacyResourceId, MigrationExecutionMode $mode = MigrationExecutionMode::NORMAL): array
    {
        $resource = DB::table('resources')->where('id', $legacyResourceId)->first();
        if (!$resource) {
            throw new \Exception("Legacy resource {$legacyResourceId} not found");
        }

        $content = ContentItem::firstOrNew(['legacy_resource_id' => $resource->id]);
        if (!$content->exists) {
            $content->id = (string) Str::uuid();
        }
        $content->fill([
            'course_id' => $resource->course_id ?? null,
            'module_id' => $resource->module_id ?? null,
            'title' => $resource->title,
            'body_text' => $resource->description ?? '',
            'file_path' => $resource->file_path ?? null,
            'item_type' => 'resource',
            'status' => 'published',
            'created_at' => $resource->created_at,
            'updated_at' => $resource->updated_at,
        ]);
        
        if ($mode === MigrationExecutionMode::NORMAL) {
            $content->save();
        }
        
        return [
            'content_item' => $content,
        ];
    }
}

