<?php

namespace App\Support;

/**
 * Decimal-safe money math in integer paisa (1 rupee = 100 paisa).
 * All order/payment totals flow through here so floats never drift.
 */
class Money
{
    public static function toPaisa($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromPaisa(int $paisa): string
    {
        return number_format($paisa / 100, 2, '.', '');
    }

    public static function add($a, $b): string
    {
        return self::fromPaisa(self::toPaisa($a) + self::toPaisa($b));
    }

    public static function sub($a, $b): string
    {
        return self::fromPaisa(self::toPaisa($a) - self::toPaisa($b));
    }

    /** quantity * unit price, paisa-exact. */
    public static function lineTotal(int $quantity, $unitPrice): string
    {
        return self::fromPaisa($quantity * self::toPaisa($unitPrice));
    }

    /** max(total - paid, 0) — remaining is never negative. */
    public static function remaining($total, $paid): string
    {
        return self::fromPaisa(max(self::toPaisa($total) - self::toPaisa($paid), 0));
    }

    /** max(paid - total, 0) — overpayment held as advance credit. */
    public static function advance($total, $paid): string
    {
        return self::fromPaisa(max(self::toPaisa($paid) - self::toPaisa($total), 0));
    }
}
