<?php

declare(strict_types=1);

namespace App\Enum;

enum ActivityType: string
{
    case TASK_CREATED = 'task_created';
    case TASK_UPDATED = 'task_updated';
    case COMMENT_ADDED = 'comment_added';
}
