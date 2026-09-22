<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An order was asked to move somewhere it cannot go. The message is written for staff.
 */
class InvalidOrderTransition extends RuntimeException {}
