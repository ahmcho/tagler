<?php

namespace Tagler\Modules\Transfer\Exceptions;

use RuntimeException;
use Tagler\Modules\Transfer\Enums\TransferErrorEnum;
use Throwable;

/**
 * A known reason that stops a run. The detail goes to the log only.
 */
class TransferException extends RuntimeException
{
    public function __construct(public readonly TransferErrorEnum $error, string $detail = '', ?Throwable $previous = null)
    {
        parent::__construct($detail === '' ? $error->value : $error->value.': '.$detail, previous: $previous);
    }
}
