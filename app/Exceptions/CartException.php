<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A cart rule was broken. The message is written for the shopper and is safe to display.
 */
class CartException extends RuntimeException {}
