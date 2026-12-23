<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * The live steps of an analysis and of an import, in order. An analysis ends after Checking.
 */
enum BlogImportStepEnum: string
{
    case Connecting = 'connecting';
    case Reading = 'reading';
    case Checking = 'checking';
    case Images = 'images';
    case Deleting = 'deleting';
    case Saving = 'saving';
}
