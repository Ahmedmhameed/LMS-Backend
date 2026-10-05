<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = $this->data;

        $message = '';
        if (is_array($data)) {
            $rawMsg = $data['message'] ?? $data['body'] ?? '';
            $message = is_string($rawMsg) ? $rawMsg : '';
        } elseif (is_string($data)) {
            $message = $data;
        }

        return [
            'id' => $this->id,
            'type' => (is_array($data) && isset($data['type']) && is_string($data['type'])) ? $data['type'] : $this->type,
            'title' => (is_array($data) && isset($data['title']) && is_string($data['title'])) ? $data['title'] : '',
            'message' => $message,
            'read_at' => $this->read_at?->toIso8601String(),
            'url' => (is_array($data) && isset($data['url']) && is_string($data['url'])) ? $data['url'] : null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
