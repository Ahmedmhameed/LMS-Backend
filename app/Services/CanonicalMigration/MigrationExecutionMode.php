<?php

namespace App\Services\CanonicalMigration;

enum MigrationExecutionMode: string
{
    case NORMAL = 'normal';
    case DRY_RUN = 'dry_run';
}
