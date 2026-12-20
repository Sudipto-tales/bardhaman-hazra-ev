<?php

namespace App\Support;

/** Readable temporary password, e.g. "Kmrt-4821-wqpz" (the person must change it at first sign-in). */
class TempPassword
{
    public static function make(): string
    {
        $letters = function (int $n): string {
            $out = '';
            for ($i = 0; $i < $n; $i++) {
                $out .= 'abcdefghjkmnpqrstuvwxyz'[random_int(0, 22)];   // no i, l, o
            }

            return $out;
        };

        return ucfirst($letters(4)).'-'.random_int(1000, 9999).'-'.$letters(4);
    }
}
