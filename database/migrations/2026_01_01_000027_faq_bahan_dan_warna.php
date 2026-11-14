<?php

use App\Services\FaqOtomatis;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('faq')) {
            return;
        }

        if (Schema::hasTable('bahan')) {
            FaqOtomatis::sinkronBahan();
        }
        if (Schema::hasTable('warna')) {
            FaqOtomatis::sinkronWarna();
        }
    }

    public function down(): void {}
};