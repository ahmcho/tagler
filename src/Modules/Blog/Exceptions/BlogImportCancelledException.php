<?php

namespace Tagler\Modules\Blog\Exceptions;

use RuntimeException;

/**
 * The user cancelled the run, or a newer run replaced it. Thrown inside the transaction, so the data rolls back.
 */
class BlogImportCancelledException extends RuntimeException {}
