<?php

declare(strict_types=1);

enum FeedbackOperation: string
{
    case INSERT = 'insert';
    case UPDATE = 'update';
    case DELETE = 'delete';
    case SKIP = 'skip';
    case ARCHIVE = 'archive';
}