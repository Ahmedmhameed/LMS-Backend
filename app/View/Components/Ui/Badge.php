<?php

namespace App\View\Components\Ui;

use Illuminate\View\Component;

class Badge extends Component
{
    public string $status;

    public bool $ai;

    public string $aiLabel;

    public string $color;

    public string $backgroundColor;

    public string $borderColor;

    public string $icon;

    public function __construct(string $status = 'draft', bool $ai = false, string $aiLabel = 'AI')
    {
        $this->status = $status;
        $this->ai = $ai;
        $this->aiLabel = $aiLabel;

        $statusColors = [
            'draft' => [
                'color' => 'text-on-surface-variant',
                'background' => 'bg-surface-container',
                'border' => 'border-outline-variant/10',
                'icon' => 'edit',
            ],
            'pending' => [
                'color' => 'text-status-warning',
                'background' => 'bg-status-warning/10',
                'border' => 'border-status-warning/20',
                'icon' => 'schedule',
            ],
            'pending_review' => [
                'color' => 'text-status-warning',
                'background' => 'bg-status-warning/10',
                'border' => 'border-status-warning/20',
                'icon' => 'schedule',
            ],
            'approved' => [
                'color' => 'text-status-success',
                'background' => 'bg-status-success/10',
                'border' => 'border-status-success/20',
                'icon' => 'check_circle',
            ],
            'released' => [
                'color' => 'text-status-success',
                'background' => 'bg-status-success/10',
                'border' => 'border-status-success/20',
                'icon' => 'check_circle',
            ],
            'overdue' => [
                'color' => 'text-status-danger',
                'background' => 'bg-status-danger/10',
                'border' => 'border-status-danger/20',
                'icon' => 'warning',
            ],
            'rejected' => [
                'color' => 'text-status-danger',
                'background' => 'bg-status-danger/10',
                'border' => 'border-status-danger/20',
                'icon' => 'cancel',
            ],
            'submitted' => [
                'color' => 'text-on-surface-variant',
                'background' => 'bg-surface-container-highest/50',
                'border' => 'border-outline-variant/20',
                'icon' => 'send',
            ],
            'graded' => [
                'color' => 'text-status-success',
                'background' => 'bg-status-success/10',
                'border' => 'border-status-success/20',
                'icon' => 'grading',
            ],
            'needs_manual_review' => [
                'color' => 'text-status-danger',
                'background' => 'bg-status-danger/10',
                'border' => 'border-status-danger/20',
                'icon' => 'warning',
            ],
            'auto_released' => [
                'color' => 'text-status-success',
                'background' => 'bg-status-success/10',
                'border' => 'border-status-success/20',
                'icon' => 'auto_awesome',
            ],
            'ai_graded' => [
                'color' => 'text-tertiary',
                'background' => 'bg-tertiary-container/10',
                'border' => 'border-tertiary/20',
                'icon' => 'auto_awesome',
            ],
            'in_progress' => [
                'color' => 'text-on-surface-variant',
                'background' => 'bg-surface-container-highest/50',
                'border' => 'border-outline-variant/20',
                'icon' => 'edit',
            ],
            'published' => [
                'color' => 'text-status-success',
                'background' => 'bg-status-success/10',
                'border' => 'border-status-success/20',
                'icon' => 'public',
            ],
            'closed' => [
                'color' => 'text-on-surface-variant',
                'background' => 'bg-surface-container',
                'border' => 'border-outline-variant/10',
                'icon' => 'lock',
            ],
            'archived' => [
                'color' => 'text-on-surface-variant',
                'background' => 'bg-surface-container',
                'border' => 'border-outline-variant/10',
                'icon' => 'archive',
            ],
        ];

        $colors = $statusColors[$status] ?? $statusColors['draft'];

        $this->color = $colors['color'];
        $this->backgroundColor = $colors['background'];
        $this->borderColor = $colors['border'];
        $this->icon = $colors['icon'];
    }

    public function render()
    {
        return view('components.ui.badge');
    }
}
