<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi NPWP / NIB perusahaan.
 *  - NPWP format lama : 15 digit, ditulis 99.999.999.9-999.999
 *  - NPWP format baru : 16 digit (berlaku sejak 2024)
 *  - NIB (OSS)        : 13 digit
 * Titik, strip, dan spasi boleh diketik; yang dihitung hanya angkanya.
 */
class NpwpNib implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $angka = self::angka((string) $value);

        if (preg_match('/[^0-9.\-\s]/', (string) $value)) {
            $fail('NPWP / NIB hanya boleh berisi angka (titik dan strip boleh dipakai sebagai pemisah).');

            return;
        }
        if (! in_array(strlen($angka), [13, 15, 16], true)) {
            $fail('NPWP / NIB tidak valid. Isi NPWP 15 digit (99.999.999.9-999.999), NPWP 16 digit, atau NIB 13 digit. Saat ini terisi '.strlen($angka).' digit.');

            return;
        }
        if (preg_match('/^(\d)\1+$/', $angka)) {
            $fail('NPWP / NIB tidak valid (angka tidak boleh sama semua).');
        }
    }

    public static function angka(string $value): string
    {
        return preg_replace('/\D+/', '', $value);
    }

    /** Disimpan rapi: NPWP 15 digit -> 99.999.999.9-999.999; NPWP 16 digit & NIB -> angka saja */
    public static function rapikan(string $value): string
    {
        $a = self::angka($value);

        return strlen($a) === 15
            ? substr($a, 0, 2).'.'.substr($a, 2, 3).'.'.substr($a, 5, 3).'.'.substr($a, 8, 1).'-'.substr($a, 9, 3).'.'.substr($a, 12, 3)
            : $a;
    }
}
