<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown by a service's do()/undo() when the CSV fixture marks this order to fail on purpose. */
class SimulatedStepFailure extends RuntimeException
{
}
