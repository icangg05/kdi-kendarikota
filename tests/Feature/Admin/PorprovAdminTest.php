<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Porprov\Jadwal;
use App\Livewire\Admin\Porprov\Medali;
use App\Livewire\Admin\Porprov\MedaliCabor;
use App\Models\Pengaturan;
use App\Models\PorprovJadwal;
use App\Models\PorprovKontingen;
use App\Models\PorprovMedaliCabor;
use App\Models\User;
use App\Support\Porprov;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Panel /admin-porprov: input medali di tabel (simpan sekaligus), medali Kendari per cabor, pengaturan, jadwal (tambah, isi hasil, duplikat). Akun petugas: AkunAdminTest. */
class PorprovAdminTest extends TestCase
{
  use DatabaseTransactions;

  private function masuk(string $role = 'admin-porprov'): User
  {
    $user = User::create([
      'name' => "Uji $role",
      'email' => uniqid($role) . '@uji.test',
      'password' => 'rahasia123',
      'role' => $role,
    ]);
    $this->actingAs($user);

    return $user;
  }

  public function test_input_medali_di_tabel_disimpan_sekaligus(): void
  {
    $this->masuk();
    [$satu, $lain] = PorprovKontingen::where('slug', '!=', 'kota-kendari')->orderBy('id')->take(2)->get()->all();
    $satu->update(['emas' => 0, 'perak' => 0, 'perunggu' => 0]);
    $lain->update(['emas' => 4, 'perak' => 0, 'perunggu' => 0]);

    $halaman = Livewire::test(Medali::class)
      ->assertSee('Simpan perubahan')
      ->assertSet("medali.{$satu->id}.emas", '0');

    // Mengetik belum menyimpan; Simpan menulis semua sel yang berubah sekaligus.
    $halaman->set("medali.{$satu->id}.emas", '12')->set("medali.{$satu->id}.perunggu", ' 3 ');
    $this->assertSame(0, $satu->fresh()->emas);
    $halaman->call('simpan')->assertHasNoErrors()->assertSet("asli.{$satu->id}.emas", 12);
    $this->assertSame([12, 0, 3], array_values($satu->fresh()->only(['emas', 'perak', 'perunggu'])));

    // Satu isian salah: tidak ada yang disimpan, sel salah ditandai.
    foreach (['-1', '1.5', 'abc', '1000'] as $salah) {
      $halaman->set("medali.{$satu->id}.perak", $salah)->set("medali.{$satu->id}.emas", '20')
        ->call('simpan')->assertHasErrors("medali.{$satu->id}.perak");
      $this->assertSame([12, 0], [$satu->fresh()->emas, $satu->fresh()->perak]);
    }

    // Sel yang tidak diubah petugas ini tidak menimpa angka baru dari petugas lain.
    $lain->update(['emas' => 9]);
    $halaman->set("medali.{$satu->id}.perak", '1')->set("medali.{$satu->id}.emas", '')->call('simpan')->assertHasNoErrors();
    $this->assertSame([0, 1], [$satu->fresh()->emas, $satu->fresh()->perak]);
    $this->assertSame(9, $lain->fresh()->emas);

    // Batalkan membuang isian yang belum disimpan.
    $halaman->set("medali.{$satu->id}.emas", '7')->call('batalkan')->assertSet("medali.{$satu->id}.emas", '0');
    $this->assertSame(0, $satu->fresh()->emas);
  }

  /** Angka Kota Kendari tidak diketik di Perolehan medali: hanya tampil, isian dikirim paksa pun diabaikan. */
  public function test_kendari_tidak_diisi_langsung_di_perolehan_medali(): void
  {
    $this->masuk();
    $kendari = PorprovKontingen::where('slug', 'kota-kendari')->firstOrFail();
    $sebelum = $kendari->only(['emas', 'perak', 'perunggu']);

    Livewire::test(Medali::class)
      ->assertSee('Ubah per cabor')
      ->assertDontSeeHtml("aria-label=\"Emas {$kendari->nama}\"")
      ->assertSet("asli.{$kendari->id}", null)
      ->set("medali.{$kendari->id}.emas", '99')
      ->call('simpan');

    $this->assertSame($sebelum, $kendari->fresh()->only(['emas', 'perak', 'perunggu']));
  }

  /** Medali Kendari per cabor: Simpan sekaligus, lalu medali Kota Kendari di klasemen = jumlah semua cabor. */
  public function test_medali_per_cabor_menjadi_total_kendari(): void
  {
    $this->masuk();
    PorprovMedaliCabor::query()->update(['emas' => 0, 'perak' => 0, 'perunggu' => 0]);
    [$dayung, $gulat] = PorprovMedaliCabor::whereIn('cabor', ['Dayung', 'Gulat'])->orderBy('urutan')->get()->all();
    $kendari = PorprovKontingen::where('slug', 'kota-kendari')->firstOrFail();
    $kendari->update(['emas' => 50, 'updated_at' => '2026-12-01 08:00:00']);

    $halaman = Livewire::test(MedaliCabor::class)
      ->assertSee('Medali Kendari per cabor')->assertSee('Dayung')->assertSee('Pentatlon (eksebisi)')
      ->assertSeeHtml('adm-tabel adm-tabel--medali')
      ->set("medali.{$dayung->id}.emas", '3')->set("medali.{$dayung->id}.perak", '4')
      ->set("medali.{$gulat->id}.emas", '4')->set("medali.{$gulat->id}.perunggu", '5')
      ->call('simpan')->assertHasNoErrors();

    $this->assertSame([3, 4, 0], array_values($dayung->fresh()->only(['emas', 'perak', 'perunggu'])));
    $this->assertSame([7, 4, 5], array_values($kendari->fresh()->only(['emas', 'perak', 'perunggu'])));
    $this->assertTrue($kendari->fresh()->updated_at->isToday(), 'waktu "Diperbarui" di web ikut berganti');

    // Isian salah: tidak ada yang tersimpan, total Kendari tetap.
    $halaman->set("medali.{$dayung->id}.emas", 'x')->set("medali.{$gulat->id}.emas", '9')
      ->call('simpan')->assertHasErrors("medali.{$dayung->id}.emas");
    $this->assertSame(7, $kendari->fresh()->emas);
    $this->assertSame(4, $gulat->fresh()->emas);
  }

  /** Kartu ponsel: aksi jadwal ikon selebar kartu, baris kosong (jam/lawan/hasil) ditandai .kosong; medali berubin. */
  public function test_tabel_kartu_ponsel_jadwal_dan_medali(): void
  {
    $this->masuk();
    $atlet = 'Atlet Kartu ' . uniqid();
    PorprovJadwal::create(['tanggal' => '2099-01-02', 'cabor' => 'Karate', 'atlet' => $atlet]);

    Livewire::test(Jadwal::class)->set('cari', $atlet)
      ->assertSeeHtml('adm-tabel adm-tabel--aksi-penuh adm-tabel--aksi-ikon adm-tabel--jadwal')
      ->assertSeeHtml('<span class="adm-aksi__teks">Isi hasil</span>')
      ->assertSeeHtml('<span class="adm-aksi__teks">Duplikat</span>')
      ->assertSeeHtml('class="kolom-jam kosong"')->assertSeeHtml('class="kolom-lawan kosong"')->assertSeeHtml('class="kolom-hasil kosong"');

    Livewire::test(Medali::class)
      ->assertSeeHtml('adm-tabel adm-tabel--medali')->assertSeeHtml('class="tengah kolom-medali"');
  }

  public function test_pengaturan_porprov(): void
  {
    $this->masuk();

    Livewire::test(Medali::class)
      ->call('bukaPengaturan')
      ->set('porprov_tampil_beranda', '0')
      ->set('porprov_status', 'akhir')
      ->call('simpanPengaturan')
      ->assertHasNoErrors();

    $this->assertSame('0', Pengaturan::where('slug', 'porprov_tampil_beranda')->value('value'));
    $this->assertSame('akhir', Pengaturan::where('slug', 'porprov_status')->value('value'));
  }

  /** Centang "Tampilkan kab/kota selain Kota Kendari": bawaan menyala; dimatikan = tersimpan '0' dan ditandai di halaman. */
  public function test_centang_tampilkan_kab_kota_lain(): void
  {
    $this->masuk();
    Pengaturan::where('slug', 'porprov_tampil_kontingen_lain')->delete();

    $halaman = Livewire::test(Medali::class)
      ->assertDontSee('Kab/kota lain disembunyikan dari web')
      ->call('bukaPengaturan')
      ->assertSee('Tampilkan kab/kota selain Kota Kendari')
      ->assertSet('porprov_tampil_kontingen_lain', true)
      ->set('porprov_tampil_kontingen_lain', false)
      ->call('simpanPengaturan')
      ->assertHasNoErrors()
      ->assertSee('Kab/kota lain disembunyikan dari web');

    $this->assertSame('0', Pengaturan::where('slug', 'porprov_tampil_kontingen_lain')->value('value'));
    $this->assertSame(['Kota Kendari'], Porprov::untukWeb()['klasemen']->pluck('nama')->all());
    // Tabel isian admin tetap memuat semua kab/kota.
    $halaman->assertSee('Kab. Muna')->assertSee('16 kontingen');

    $halaman->call('bukaPengaturan')->assertSet('porprov_tampil_kontingen_lain', false)
      ->set('porprov_tampil_kontingen_lain', true)->call('simpanPengaturan')
      ->assertDontSee('Kab/kota lain disembunyikan dari web');
    $this->assertSame('1', Pengaturan::where('slug', 'porprov_tampil_kontingen_lain')->value('value'));
    $this->assertSame(16, Porprov::untukWeb()['klasemen']->count());
  }

  public function test_jadwal_tambah_isi_hasil_duplikat_dan_validasi(): void
  {
    $this->masuk();

    Livewire::test(Jadwal::class)
      ->call('tambah')
      ->set('tanggal', '2026-12-07')->set('waktu', '08:00')->set('cabor', 'Karate Uji')
      ->set('nomor', 'Kumite -60 kg Putra')->set('atlet', 'Atlet Uji Satu')
      ->set('lawan', 'Kab. Konawe')->set('venue', 'GOR Kendari')
      ->call('simpan')
      ->assertHasNoErrors();

    $jadwal = PorprovJadwal::where('atlet', 'Atlet Uji Satu')->firstOrFail();
    $this->assertNull($jadwal->hasil);

    Livewire::test(Jadwal::class)
      ->call('ubah', $jadwal->id)
      ->set('hasil', 'Menang 3-1')->set('medali', 'emas')
      ->call('simpan')
      ->assertHasNoErrors();
    $this->assertSame('emas', $jadwal->fresh()->medali);

    Livewire::test(Jadwal::class)
      ->call('duplikasi', $jadwal->id)
      ->assertSet('hasil', '')->assertSet('medali', '')
      ->set('atlet', 'Atlet Uji Dua')->set('waktu', '10:00')
      ->call('simpan')
      ->assertHasNoErrors();

    $duplikat = PorprovJadwal::where('atlet', 'Atlet Uji Dua')->firstOrFail();
    $this->assertSame('Karate Uji', $duplikat->cabor);
    $this->assertNull($duplikat->hasil);
    $this->assertNull($duplikat->medali);
    $this->assertSame('Menang 3-1', $jadwal->fresh()->hasil, 'jadwal asal tidak ikut berubah');

    Livewire::test(Jadwal::class)
      ->call('tambah')
      ->set('cabor', '')->set('atlet', '')
      ->call('simpan')
      ->assertHasErrors(['cabor' => 'required', 'atlet' => 'required']);
  }
}
