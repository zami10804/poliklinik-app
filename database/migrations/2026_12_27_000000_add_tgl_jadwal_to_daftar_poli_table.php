<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // jadwal_periksa hanya menyimpan hari, jadi tanggal kunjungan disimpan per pendaftaran
        Schema::table('daftar_poli', function (Blueprint $table) {
            $table->date('tgl_jadwal')->nullable()->after('id_jadwal');
        });
    }

    public function down(): void
    {
        Schema::table('daftar_poli', function (Blueprint $table) {
            $table->dropColumn('tgl_jadwal');
        });
    }
};
