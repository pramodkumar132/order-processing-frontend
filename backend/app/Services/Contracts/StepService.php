<?php

namespace App\Services\Contracts;

use App\Models\Order;

interface StepService
{
    /** Perform this service's step for the order. Idempotent: safe to call more than once. Throws on failure. */
    public function do(Order $order): void;

    /** Undo this service's step for the order. Idempotent: safe to call more than once. Throws on failure. */
    public function undo(Order $order): void;
}
