<?php

namespace Tagler\Modules\Transfer\Enums;

/**
 * A reason that stops an export or an import. The texts are in `translations.transfer.errors`.
 */
enum TransferErrorEnum: string
{
    case Busy = 'busy';
    case InvalidZip = 'invalid_zip';
    case UnsupportedFormat = 'unsupported_format';
    case MigrationsDiffer = 'migrations_differ';
    case UnsafeFile = 'unsafe_file';
    case InvalidData = 'invalid_data';
    case NoSpace = 'no_space';
    case Unexpected = 'unexpected';

    public function message(): string
    {
        return __("translations.transfer.errors.{$this->value}");
    }
}
