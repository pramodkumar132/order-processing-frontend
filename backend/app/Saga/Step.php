<?php

namespace App\Saga;

/**
 * Canonical step names, plus the mapping from the CSV fixture's fail_at /
 * comp_fail_at marker strings to the step they target. The CSV uses one
 * vocabulary for "make the do() fail" (e.g. RESERVE_INVENTORY) and a
 * different one for "make the undo() fail" (e.g. RELEASE_INVENTORY) —
 * both are folded down to the same internal step name here.
 */
final class Step
{
    public const CREATE_ORDER = 'create_order';
    public const RESERVE_INVENTORY = 'reserve_inventory';
    public const CHARGE_PAYMENT = 'charge_payment';
    public const CREATE_SHIPMENT = 'create_shipment';

    public const ALL = [
        self::CREATE_ORDER,
        self::RESERVE_INVENTORY,
        self::CHARGE_PAYMENT,
        self::CREATE_SHIPMENT,
    ];

    private const FAIL_AT_MAP = [
        'CREATE_ORDER' => self::CREATE_ORDER,
        'RESERVE_INVENTORY' => self::RESERVE_INVENTORY,
        'CHARGE_PAYMENT' => self::CHARGE_PAYMENT,
        'CREATE_SHIPMENT' => self::CREATE_SHIPMENT,
    ];

    private const COMP_FAIL_AT_MAP = [
        'CANCEL_ORDER' => self::CREATE_ORDER,
        'RELEASE_INVENTORY' => self::RESERVE_INVENTORY,
        'REFUND_PAYMENT' => self::CHARGE_PAYMENT,
        'CANCEL_SHIPMENT' => self::CREATE_SHIPMENT,
    ];

    public static function shouldFailDo(string $step, ?string $failAt): bool
    {
        if (! $failAt) {
            return false;
        }

        return (self::FAIL_AT_MAP[$failAt] ?? null) === $step;
    }

    public static function shouldFailUndo(string $step, ?string $compFailAt): bool
    {
        if (! $compFailAt) {
            return false;
        }

        return (self::COMP_FAIL_AT_MAP[$compFailAt] ?? null) === $step;
    }
}
