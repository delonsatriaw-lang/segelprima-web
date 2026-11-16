<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Pastikan pengiriman.id_pengiriman AUTO_INCREMENT (tabel produksi dibuat tanpa AUTO_INCREMENT). */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $extra = DB::scalar(
            "select EXTRA from information_schema.COLUMNS where TABLE_SCHEMA = database() and TABLE_NAME = 'pengiriman' and COLUMN_NAME = 'id_pengiriman'"
        );

        if ($extra !== null && stripos((string) $extra, 'auto_increment') === false) {
            DB::statement('ALTER TABLE pengiriman MODIFY id_pengiriman INT UNSIGNED NOT NULL AUTO_INCREMENT');
        }
    }

    public function down(): void
    {
    }
};
