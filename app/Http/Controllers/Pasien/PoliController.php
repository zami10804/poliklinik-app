<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Poli;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PoliController extends Controller
{
    public function get()
    {
        $user = Auth::user();
        $polis = Poli::all();
        $jadwal = JadwalPeriksa::with('dokter', 'dokter.poli')->get();

        return view('pasien.daftar', [
            'user' => $user,
            'polis' => $polis,
            'jadwals' => $jadwal,
        ]);
    }

    public function submit(Request $request)
    {
        $request->validate([
            'id_poli' => 'required|exists:poli,id',
            'id_jadwal' => 'required|exists:jadwal_periksa,id',
            'keluhan' => 'required|string',
        ], [
            'id_poli.required' => 'Poli wajib dipilih.',
            'id_jadwal.required' => 'Jadwal periksa wajib dipilih.',
            'keluhan.required' => 'Keluhan wajib diisi.',
        ]);

        DB::transaction(function () use ($request) {
            // Jadwal dikunci agar dua pendaftar bersamaan tidak mendapat nomor antrian yang sama
            $jadwal = JadwalPeriksa::lockForUpdate()->findOrFail($request->id_jadwal);
            $tanggal = $jadwal->tanggalBerikutnya()->toDateString();

            $antrianTerakhir = DaftarPoli::where('id_jadwal', $jadwal->id)
                ->whereDate('tgl_jadwal', $tanggal)
                ->max('no_antrian');

            DaftarPoli::create([
                'id_pasien' => Auth::id(),
                'id_jadwal' => $jadwal->id,
                'tgl_jadwal' => $tanggal,
                'keluhan' => $request->keluhan,
                'no_antrian' => $antrianTerakhir + 1,
            ]);
        });

        return redirect()
            ->back()
            ->with('message', 'Berhasil Mendaftar ke Poli')
            ->with('type', 'success');
    }
}