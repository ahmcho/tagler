<?php

namespace Tagler\Modules\Pages\Exceptions;

use RuntimeException;

/**
 * An error thrown by the PHP code section of a page. The message names the line in the code section.
 */
class PageCodeException extends RuntimeException {}
