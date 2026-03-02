<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambahkan kolom nik, nip, dan email (jika belum ada) ke tabel users
     * untuk mendukung integrasi SSO Banjar Kabupaten.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'nik')) {
                $table->string('nik', 16)->nullable()->unique()->after('id')
                    ->comment('Nomor Induk Kependudukan');
            }

            if (!Schema::hasColumn('users', 'nip')) {
                $table->string('nip', 18)->nullable()->unique()->after('nik')
                    ->comment('Nomor Induk Pegawai');
            }

            if (!Schema::hasColumn('users', 'email')) {
                $table->string('email')->nullable()->unique()->after('nip')
                    ->comment('Alamat email pengguna');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('users', 'nik')) {
                $columns[] = 'nik';
            }
            if (Schema::hasColumn('users', 'nip')) {
                $columns[] = 'nip';
            }
            // Jangan drop email karena umumnya sudah ada di Laravel default

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
