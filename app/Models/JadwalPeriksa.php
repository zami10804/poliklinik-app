<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class JadwalPeriksa extends Model
{
    use HasFactory;

    // Urutan mengikuti dayOfWeek Carbon: 0 = Minggu
    public const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    protected $table = 'jadwal_periksa'; 

    protected $fillable = [
        'id_dokter',
        'hari',
        'jam_mulai',
        'jam_selesai',
    ];

    // Ubah relasi ini mengarah ke model User
    public function dokter()
    {
        return $this->belongsTo(User::class, 'id_dokter');
    }

    // Tanggal praktik terdekat; jika praktik hari ini sudah selesai, pakai minggu depan
    public function tanggalBerikutnya(): Carbon
    {
        $selisih = (array_search($this->hari, self::HARI, true) - now()->dayOfWeek + 7) % 7;

        if ($selisih === 0 && now()->format('H:i:s') >= $this->jam_selesai) {
            $selisih = 7;
        }

        return today()->addDays($selisih);
    }
}