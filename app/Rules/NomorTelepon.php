<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi nomor telepon Indonesia (HP atau telepon kantor).
 * Boleh diketik dengan awalan 0, 62, atau +62, serta spasi/strip/titik/kurung sebagai pemisah.
 * Setelah dirapikan harus berawalan 0 dan berisi 10–13 digit, mis. 081234567890 atau 0215551234.
 */
class NomorTelepon implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (preg_match('/[^0-9+\-\s().]/', (string) $value)) {
            $fail('Nomor telepon hanya boleh berisi angka (boleh diawali +62).');

            return;
        }

        $nomor = self::rapikan((string) $value);

        if (! preg_match('/^0[1-9]\d{8,11}$/', $nomor)) {
            $fail('Nomor telepon tidak valid. Gunakan format Indonesia 10–13 digit, mis. 081234567890 atau +6281234567890.');
        }
    }

    /** +62 812-3456-7890 -> 081234567890 */
    public static function rapikan(string $value): string
    {
        $angka = preg_replace('/\D+/', '', $value);

        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        } elseif ($angka !== '' && $angka[0] !== '0') {
            $angka = '0'.$angka; // diketik tanpa 0 di depan, mis. 81234567890
        }

        return $angka;
    }
}
