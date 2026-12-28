<?php

namespace App\Support;

use InvalidArgumentException;

/** Integer minor units only; floats never touch money. */
class Money
{
    public static function toMinor(string $amount, int $exponent = 2): int
    {
        if (! preg_match('/^(\d{1,12})(?:\.(\d{0,'.$exponent.'}))?$/', trim($amount), $m)) {
            throw new InvalidArgumentException("Invalid amount: $amount");
        }

        return (int) $m[1] * 10 ** $exponent + (int) str_pad($m[2] ?? '', $exponent, '0');
    }

    public static function format(int $minor, string $currency, int $exponent = 2): string
    {
        $unit = 10 ** $exponent;
        $sign = $minor < 0 ? '-' : '';
        $minor = abs($minor);

        return $currency.' '.$sign.number_format(intdiv($minor, $unit)).($exponent ? '.'.str_pad((string) ($minor % $unit), $exponent, '0', STR_PAD_LEFT) : '');
    }

    /** Commission as a share of the client's total: ceil(reward × bps / (10000 − bps)). */
    public static function feeFor(int $rewardMinor, int $bps): int
    {
        return intdiv($rewardMinor * $bps + (10000 - $bps) - 1, 10000 - $bps);
    }
}
