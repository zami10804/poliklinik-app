<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class CapstoneTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $dokter;
    private User $dokterLain;
    private User $pasien;
    private User $pasienLain;
    private Poli $poli;
    private JadwalPeriksa $jadwal;
    private Obat $obat;

    protected function setUp(): void
    {
        parent::setUp();

        // Rabu, 6 Januari 2027 pukul 09:00
        $this->travelTo('2027-01-06 09:00:00');

        $this->poli = Poli::create(['nama_poli' => 'Poli Gigi']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->dokter = User::factory()->create(['role' => 'dokter', 'nama' => 'Dokter Budi', 'id_poli' => $this->poli->id]);
        $this->dokterLain = User::factory()->create(['role' => 'dokter', 'id_poli' => $this->poli->id]);
        $this->pasien = User::factory()->create(['nama' => 'Pasien Ani', 'no_ktp' => '3301010101010101']);
        $this->pasienLain = User::factory()->create();
        $this->jadwal = $this->buatJadwal('Senin');
        $this->obat = Obat::create(['nama_obat' => 'Paracetamol', 'kemasan' => 'Strip', 'harga' => 5000, 'stok' => 10]);
    }

    private function buatJadwal(string $hari): JadwalPeriksa
    {
        return JadwalPeriksa::create([
            'id_dokter' => $this->dokter->id,
            'hari' => $hari,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
        ]);
    }

    private function daftar(User $pasien, array $data = [])
    {
        return $this->actingAs($pasien)->from('/pasien/daftar')->post('/pasien/daftar', $data + [
            'id_poli' => $this->poli->id,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'Sakit gigi',
        ]);
    }

    private function pendaftaran(?User $pasien = null): DaftarPoli
    {
        $this->daftar($pasien ?? $this->pasien)->assertSessionHasNoErrors();

        return DaftarPoli::latest('id')->first();
    }

    private function periksa(User $dokter, DaftarPoli $daftar, array $obatIds, array $data = [])
    {
        return $this->actingAs($dokter)
            ->from('/dokter/periksa-pasien/' . $daftar->id)
            ->post('/dokter/periksa-pasien', $data + [
                'id_daftar_poli' => $daftar->id,
                'obat_json' => json_encode(array_map('strval', $obatIds)),
                'catatan' => 'Istirahat cukup',
            ]);
    }

    // ---------- Pendaftaran & riwayat ----------

    public function test_pendaftaran_menyimpan_tanggal_jadwal_dan_antrian_per_tanggal(): void
    {
        $pertama = $this->pendaftaran();
        $kedua = $this->pendaftaran($this->pasienLain);

        $this->assertSame('2027-01-11', $pertama->tgl_jadwal->toDateString());
        $this->assertSame([1, 2], [$pertama->no_antrian, $kedua->no_antrian]);

        // Minggu berikutnya nomor antrian mulai lagi dari 1
        $this->travelTo('2027-01-12 09:00:00');
        $berikutnya = $this->pendaftaran();
        $this->assertSame('2027-01-18', $berikutnya->tgl_jadwal->toDateString());
        $this->assertSame(1, $berikutnya->no_antrian);
    }

    public function test_jadwal_hari_ini_dipakai_selama_praktik_belum_selesai(): void
    {
        $rabu = $this->buatJadwal('Rabu');
        $this->assertSame('2027-01-06', $rabu->tanggalBerikutnya()->toDateString());

        $this->travelTo('2027-01-06 10:00:00');
        $this->assertSame('2027-01-13', $rabu->tanggalBerikutnya()->toDateString());
    }

    public function test_keluhan_kosong_menampilkan_pesan_error(): void
    {
        $this->daftar($this->pasien, ['keluhan' => ''])->assertSessionHasErrors('keluhan');
        $this->get('/pasien/daftar')->assertSee('Keluhan wajib diisi.');
        $this->assertSame(0, DaftarPoli::count());
    }

    public function test_pasien_tidak_bisa_mendaftarkan_pasien_lain(): void
    {
        $this->daftar($this->pasien, ['id_pasien' => $this->pasienLain->id]);

        $this->assertSame($this->pasien->id, DaftarPoli::sole()->id_pasien);
    }

    public function test_riwayat_hanya_milik_sendiri_dan_terbaru_dulu(): void
    {
        $lama = $this->pendaftaran();
        $baru = $this->pendaftaran();
        $this->pendaftaran($this->pasienLain);

        $this->actingAs($this->pasien)->get('/pasien/riwayat')
            ->assertOk()
            ->assertSeeInOrder(['Poli Gigi', 'Dokter Budi', 'Senin, 11 Jan 2027', 'Menunggu Pemeriksaan'])
            ->assertDontSee('/pasien/riwayat/' . $baru->id)
            ->assertViewHas('riwayat', fn ($r) => $r->pluck('id')->all() === [$baru->id, $lama->id]);
    }

    public function test_detail_riwayat_setelah_diperiksa(): void
    {
        $daftar = $this->pendaftaran();

        $this->get('/pasien/riwayat/' . $daftar->id)->assertRedirect('/pasien/riwayat');

        $this->periksa($this->dokter, $daftar, [$this->obat->id]);

        $this->actingAs($this->pasien)->get('/pasien/riwayat')
            ->assertSee('Sudah Diperiksa')
            ->assertSee('/pasien/riwayat/' . $daftar->id);
        $this->get('/pasien/riwayat/' . $daftar->id)
            ->assertOk()
            ->assertSee(['Senin, 11 Jan 2027', 'Istirahat cukup', 'Paracetamol', '155.000']);

        $this->actingAs($this->pasienLain)->get('/pasien/riwayat/' . $daftar->id)->assertNotFound();
    }

    // ---------- Pemeriksaan & stok ----------

    public function test_pemeriksaan_mengurangi_stok_dan_menghitung_biaya_dari_database(): void
    {
        $amoxicillin = Obat::create(['nama_obat' => 'Amoxicillin', 'kemasan' => 'Strip', 'harga' => 8000, 'stok' => 1]);

        $this->periksa($this->dokter, $this->pendaftaran(), [$this->obat->id, $amoxicillin->id], ['biaya_periksa' => 1])
            ->assertRedirect('/dokter/periksa-pasien')
            ->assertSessionHas('success');

        $this->assertSame(9, $this->obat->fresh()->stok);
        $this->assertSame(0, $amoxicillin->fresh()->stok);
        $this->assertSame(163000, (int) Periksa::sole()->biaya_periksa);
        $this->assertSame(2, Periksa::sole()->detailPeriksas()->count());
    }

    public function test_obat_habis_membatalkan_seluruh_pemeriksaan(): void
    {
        $habis = Obat::create(['nama_obat' => 'Ibuprofen', 'kemasan' => 'Strip', 'harga' => 7000, 'stok' => 0]);
        $daftar = $this->pendaftaran();

        $this->periksa($this->dokter, $daftar, [$this->obat->id, $habis->id])->assertSessionHasErrors('obat_json');

        $this->get('/dokter/periksa-pasien/' . $daftar->id)->assertOk()->assertSee('Stok obat habis: Ibuprofen.');
        $this->assertSame(0, Periksa::count());
        $this->assertSame(10, $this->obat->fresh()->stok);
    }

    public function test_pemeriksaan_wajib_memilih_obat_yang_valid(): void
    {
        $daftar = $this->pendaftaran();

        $this->periksa($this->dokter, $daftar, [])->assertSessionHasErrors('obat_json');
        $this->periksa($this->dokter, $daftar, [], ['obat_json' => ''])->assertSessionHasErrors('obat_json');
        $this->periksa($this->dokter, $daftar, [999999])->assertSessionHasErrors('obat_json');
        $this->assertSame(0, Periksa::count());
    }

    public function test_pendaftaran_tidak_bisa_diperiksa_dua_kali(): void
    {
        $daftar = $this->pendaftaran();
        $this->periksa($this->dokter, $daftar, [$this->obat->id]);
        $this->periksa($this->dokter, $daftar, [$this->obat->id])->assertSessionHasErrors('id_daftar_poli');

        $this->get('/dokter/periksa-pasien/' . $daftar->id)
            ->assertRedirect('/dokter/periksa-pasien')
            ->assertSessionHas('error');
        $this->assertSame(1, Periksa::count());
        $this->assertSame(9, $this->obat->fresh()->stok);
    }

    public function test_dokter_tidak_bisa_memeriksa_pasien_dokter_lain(): void
    {
        $daftar = $this->pendaftaran();

        $this->periksa($this->dokterLain, $daftar, [$this->obat->id])->assertNotFound();
        $this->get('/dokter/periksa-pasien/' . $daftar->id)->assertNotFound();
        $this->assertSame(0, Periksa::count());
    }

    // ---------- Jadwal & obat ----------

    public function test_dokter_mengelola_jadwal_miliknya_saja(): void
    {
        $url = '/dokter/jadwal-periksa/' . $this->jadwal->id;
        $data = ['hari' => 'Selasa', 'jam_mulai' => '13:00', 'jam_selesai' => '15:00'];

        $this->actingAs($this->dokterLain);
        $this->get($url . '/edit')->assertNotFound();
        $this->put($url, $data)->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->assertSame('Senin', $this->jadwal->fresh()->hari);

        $this->actingAs($this->dokter);
        $this->post('/dokter/jadwal-periksa', $data)->assertSessionHasNoErrors();
        $this->put($url, ['jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'] + $data)->assertSessionHasNoErrors();
        $this->put($url, ['jam_selesai' => '12:00'] + $data)->assertSessionHasErrors('jam_selesai');
        $this->put($url, ['hari' => 'Libur'] + $data)->assertSessionHasErrors('hari');
        $this->assertSame('Selasa', $this->jadwal->fresh()->hari);
        $this->delete($url)->assertRedirect();
        $this->assertNull($this->jadwal->fresh());
    }

    public function test_admin_crud_obat(): void
    {
        $url = '/admin/obat/' . $this->obat->id;
        $data = ['nama_obat' => 'Obat Batuk', 'kemasan' => 'Botol', 'harga' => 12000, 'stok' => 7];

        $this->actingAs($this->admin)->post('/admin/obat', $data)->assertRedirect('/admin/obat');
        $this->assertDatabaseHas('obat', $data);

        // Form edit terisi data lama
        $this->get($url . '/edit')->assertOk()->assertSee(['value="Paracetamol"', 'value="Strip"', 'value="5000"', 'value="10"'], false);

        $this->put($url, ['stok' => -1] + $data)->assertSessionHasErrors('stok');
        $this->put($url, ['stok' => 25] + $data)->assertSessionHasNoErrors();
        $this->assertSame(25, $this->obat->fresh()->stok);
        $this->delete($url)->assertRedirect('/admin/obat');
        $this->assertNull($this->obat->fresh());
    }

    // ---------- Export ----------

    public function test_export_excel_dan_pdf(): void
    {
        foreach (['dokter' => 'Dokter Budi', 'pasien' => '3301010101010101', 'obat' => 'Paracetamol'] as $jenis => $isi) {
            $this->actingAs($this->admin)->get("/admin/$jenis")->assertSee(["/admin/export/$jenis/excel", "/admin/export/$jenis/pdf"]);

            $file = $this->get("/admin/export/$jenis/excel")->assertOk()->baseResponse->getFile()->getPathname();
            $baris = IOFactory::load($file)->getActiveSheet()->toArray();
            $this->assertContains($isi, array_merge(...$baris));

            if ($jenis === 'obat') {
                $this->assertSame(['No', 'Nama Obat', 'Kemasan', 'Harga (Rp)', 'Stok'], $baris[0]);
            }

            $this->assertStringStartsWith('%PDF', $this->get("/admin/export/$jenis/pdf")->assertOk()->getContent());
        }

        $this->actingAs($this->pasien)->get('/admin/export/obat/pdf')->assertForbidden();
    }

    // ---------- Ganti password ----------

    public function test_ganti_password_semua_role(): void
    {
        foreach ([$this->admin, $this->dokter, $this->pasien] as $user) {
            $kirim = fn (string $lama, string $baru, string $konfirmasi) => $this->from('/profile')->put('/profile/password', [
                'current_password' => $lama,
                'password' => $baru,
                'password_confirmation' => $konfirmasi,
            ]);

            $this->actingAs($user)->get('/profile')->assertOk()
                ->assertSee(['Password Lama', 'Password Baru', 'Konfirmasi Password Baru']);

            $kirim('salah', 'passwordbaru', 'passwordbaru')->assertSessionHasErrors('current_password');
            $kirim('password', 'pendek', 'pendek')->assertSessionHasErrors('password');
            $kirim('password', 'passwordbaru', 'berbeda')->assertSessionHasErrors('password');
            $this->get('/profile')->assertSee('Konfirmasi password baru tidak cocok.');

            $kirim('password', 'passwordbaru', 'passwordbaru')->assertSessionHasNoErrors();
            $this->get('/profile')->assertSee('Password berhasil diganti.');
            $this->assertTrue(Hash::check('passwordbaru', $user->fresh()->password));
        }
    }
}
