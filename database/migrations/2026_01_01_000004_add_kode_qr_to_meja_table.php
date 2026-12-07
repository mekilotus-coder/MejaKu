<?php

use App\Models\Meja;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meja', function (Blueprint $table) {
            $table->string('kode_qr', 32)->nullable()->unique()->after('nomor');
        });

        DB::table('meja')->whereNull('kode_qr')->orderBy('id')->get()->each(function (object $row) {
            DB::table('meja')->where('id', $row->id)->update([
                'kode_qr' => Meja::buatKodeQr(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('meja', function (Blueprint $table) {
            $table->dropUnique(['kode_qr']);
            $table->dropColumn('kode_qr');
        });
    }
};
