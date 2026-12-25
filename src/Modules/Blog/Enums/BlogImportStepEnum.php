<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * The live steps of the runs, in order. A dump run has Connecting, Loading and Checking. An analysis ends after
 * Checking.
 */
enum BlogImportStepEnum: string
{
    case Connecting = 'connecting';
    case Loading = 'loading';
    case Reading = 'reading';
    case Checking = 'checking';
    case Images = 'images';
    case Deleting = 'deleting';
    case Saving = 'saving';
}
