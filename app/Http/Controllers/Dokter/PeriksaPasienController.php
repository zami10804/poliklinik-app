<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriksaPasienController extends Controller
{
    private const JASA_DOKTER = 150000;

    public function index()
    {
        $daftarPasien = $this->pendaftaranDokter()
            ->with(['pasien', 'jadwalPeriksa', 'periksas'])
            ->orderBy('tgl_jadwal')
            ->orderBy('no_antrian')
            ->get();

        return view('dokter.periksa-pasien.index', compact('daftarPasien'));
    }

    public function create($id)
    {
        $daftar = $this->pendaftaranDokter()->findOrFail($id);

        if ($daftar->periksas()->exists()) {
            return redirect()
                ->route('periksa-pasien.index')
                ->with('error', 'Pasien ini sudah diperiksa.');
        }

        $obats = Obat::orderBy('nama_obat')->get();

        return view('dokter.periksa-pasien.create', compact('obats', 'id'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_daftar_poli' => 'required|integer',
            'obat_json' => 'required|json',
            'catatan' => 'nullable|string',
        ], [
            'obat_json.required' => 'Pilih minimal satu obat.',
            'obat_json.json' => 'Data obat tidak valid.',
        ]);

        $obatIds = collect(json_decode($validated['obat_json'], true))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique();

        if ($obatIds->isEmpty()) {
            throw ValidationException::withMessages(['obat_json' => 'Pilih minimal satu obat.']);
        }

        // Transaksi: jika satu langkah gagal, pemeriksaan, resep, dan stok batal semua
        DB::transaction(function () use ($validated, $obatIds) {
            // Baris dikunci agar dua permintaan bersamaan tidak memeriksa pendaftaran yang sama
            $daftar = $this->pendaftaranDokter()
                ->lockForUpdate()
                ->findOrFail($validated['id_daftar_poli']);

            if ($daftar->periksas()->exists()) {
                throw ValidationException::withMessages(['id_daftar_poli' => 'Pasien ini sudah diperiksa.']);
            }

            // Stok dikunci sampai transaksi selesai agar tidak bisa menjadi minus
            $obats = Obat::whereIn('id', $obatIds)->orderBy('id')->lockForUpdate()->get();

            if ($obats->count() !== $obatIds->count()) {
                throw ValidationException::withMessages(['obat_json' => 'Ada obat yang tidak ditemukan.']);
            }

            $habis = $obats->where('stok', '<', 1);

            if ($habis->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'obat_json' => 'Stok obat habis: ' . $habis->pluck('nama_obat')->join(', ') . '.',
                ]);
            }

            // Biaya dihitung dari harga di database, bukan dari nilai kiriman form
            $periksa = Periksa::create([
                'id_daftar_poli' => $daftar->id,
                'tgl_periksa' => now(),
                'catatan' => $validated['catatan'] ?? null,
                'biaya_periksa' => $obats->sum('harga') + self::JASA_DOKTER,
            ]);

            foreach ($obats as $obat) {
                DetailPeriksa::create([
                    'id_periksa' => $periksa->id,
                    'id_obat' => $obat->id,
                ]);

                $obat->decrement('stok');
            }
        });

        return redirect()
            ->route('periksa-pasien.index')
            ->with('success', 'Data periksa berhasil disimpan.');
    }

    // Hanya pendaftaran pada jadwal milik dokter yang sedang login
    private function pendaftaranDokter()
    {
        return DaftarPoli::whereHas('jadwalPeriksa', function ($query) {
            $query->where('id_dokter', Auth::id());
        });
    }
}
