<?php

namespace App\Support;

class Money
{
    /** 438200 → "₹4,38,200" (Indian grouping, whole rupees, like the demo's fmt.inr) */
    public static function inr(float|int|string|null $amount): string
    {
        $digits = (string) abs((int) round((float) $amount));

        if (strlen($digits) > 3) {
            $digits = preg_replace('/\B(?=(\d{2})+$)/', ',', substr($digits, 0, -3)).','.substr($digits, -3);
        }

        return ((float) $amount < 0 ? '−' : '').'₹'.$digits;
    }
}
