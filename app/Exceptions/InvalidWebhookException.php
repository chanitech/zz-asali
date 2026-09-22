<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A webhook failed authentication or could not be understood. Never trust its contents.
 */
class InvalidWebhookException extends RuntimeException {}
