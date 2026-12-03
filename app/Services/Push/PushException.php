<?php

namespace App\Services\Push;

use RuntimeException;

/**
 * Firebase refused or could not be reached while sending a push notification.
 */
class PushException extends RuntimeException {}
