<?php

namespace Tagler\Modules\Blog\Enums;

enum BlogImportStatusEnum: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
