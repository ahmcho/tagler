<?php

namespace Tagler\Modules\Transfer\Enums;

enum TransferStatusEnum: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
}
