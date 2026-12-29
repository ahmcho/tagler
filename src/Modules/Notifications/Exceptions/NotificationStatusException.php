<?php

namespace Tagler\Modules\Notifications\Exceptions;

use RuntimeException;

/**
 * The action is not possible in the present status of the message. The text is for the admin.
 */
class NotificationStatusException extends RuntimeException {}
