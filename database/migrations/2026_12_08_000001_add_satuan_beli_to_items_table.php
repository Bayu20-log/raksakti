<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BM2: satuan beli + faktor konversi per produk.
 * Contoh: satuan stok "Pcs", satuan beli "Karton", faktor 24 -> 1 Karton = 24 Pcs.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('items', function (Blueprint $table) {
            if (!Schema::hasColumn('items', 'satuan_beli')) {
                $table->string('satuan_beli', 50)->nullable()->after('id_satuan');
            }
            if (!Schema::hasColumn('items', 'faktor_konversi')) {
                $table->unsignedInteger('faktor_konversi')->default(1)->after('satuan_beli');
            }
        });
    }

    public function down()
    {
        Schema::table('items', function (Blueprint $table) {
            if (Schema::hasColumn('items', 'faktor_konversi')) {
                $table->dropColumn('faktor_konversi');
            }
            if (Schema::hasColumn('items', 'satuan_beli')) {
                $table->dropColumn('satuan_beli');
            }
        });
    }
};
