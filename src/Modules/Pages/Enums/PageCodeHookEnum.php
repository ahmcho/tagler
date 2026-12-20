<?php

namespace Tagler\Modules\Pages\Enums;

/**
 * The lifecycle methods of a page's code section, in the order they run before the page renders.
 */
enum PageCodeHookEnum: string
{
    case Init = 'onInit';
    case Start = 'onStart';
    case End = 'onEnd';
}
