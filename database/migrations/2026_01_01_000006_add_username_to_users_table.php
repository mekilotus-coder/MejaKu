<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('email')->nullable()->change();
        });

        $terpakai = DB::table('users')->whereNotNull('username')->pluck('username')->all();

        foreach (DB::table('users')->whereNull('username')->orderBy('id')->get() as $user) {
            $dasar = Str::before((string) $user->email, '@') ?: 'kasir';
            $kandidat = $dasar;
            $urut = 2;

            while (in_array($kandidat, $terpakai, true)) {
                $kandidat = $dasar.$urut++;
            }

            $terpakai[] = $kandidat;
            DB::table('users')->where('id', $user->id)->update(['username' => $kandidat]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
            $table->string('email')->nullable(false)->change();
        });
    }
};
