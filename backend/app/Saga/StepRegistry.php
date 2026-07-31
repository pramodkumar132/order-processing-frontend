<?php

namespace App\Saga;

use App\Services\Contracts\StepService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ShippingService;
use Illuminate\Container\Container;

final class StepRegistry
{
    private const MAP = [
        Step::CREATE_ORDER => OrderService::class,
        Step::RESERVE_INVENTORY => InventoryService::class,
        Step::CHARGE_PAYMENT => PaymentService::class,
        Step::CREATE_SHIPMENT => ShippingService::class,
    ];

    public static function serviceFor(string $step): StepService
    {
        $class = self::MAP[$step] ?? throw new \InvalidArgumentException("Unknown step [{$step}]");

        return Container::getInstance()->make($class);
    }
}
