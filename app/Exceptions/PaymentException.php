<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A payment provider could not be reached or refused a request. The message is for the shopper.
 */
class PaymentException extends RuntimeException {}
