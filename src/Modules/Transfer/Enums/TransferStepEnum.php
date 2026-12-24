<?php

namespace Tagler\Modules\Transfer\Enums;

/**
 * An export runs data, files, finishing. An import runs checking, files, data, finishing.
 */
enum TransferStepEnum: string
{
    case Checking = 'checking';
    case Files = 'files';
    case Data = 'data';
    case Finishing = 'finishing';
}
