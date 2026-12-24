<?php

namespace Tagler\Modules\Transfer\Enums;

enum TransferKindEnum: string
{
    case Export = 'export';
    case Import = 'import';
}
