<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Porprov\Jadwal;
use App\Livewire\Admin\Porprov\Medali;
use App\Models\Pengaturan;
use App\Models\PorprovJadwal;
use App\Models\PorprovKontingen;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Panel /admin-porprov: input medali di tabel, pengaturan, jadwal (tambah, isi hasil, duplikat). Akun petugas: AkunAdminTest. */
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

  public function test_input_medali_langsung_di_tabel(): void
  {
    $this->masuk();
    $kendari = PorprovKontingen::where('slug', 'kota-kendari')->firstOrFail();
    $kendari->update(['emas' => 0, 'perak' => 0, 'perunggu' => 0]);

    $halaman = Livewire::test(Medali::class);

    $halaman->call('ubahMedali', $kendari->id, 'emas', '12')->assertHasNoErrors();
    $this->assertSame(12, $kendari->fresh()->emas);
    $this->assertNotNull($kendari->fresh()->updated_at);

    foreach (['-1', '1.5', 'abc', '1000'] as $salah) {
      $halaman->call('ubahMedali', $kendari->id, 'perak', $salah)->assertHasErrors("medali.{$kendari->id}.perak");
    }
    $this->assertSame(0, $kendari->fresh()->perak);

    $halaman->call('ubahMedali', $kendari->id, 'emas', '')->assertHasNoErrors();
    $this->assertSame(0, $kendari->fresh()->emas);
  }

  /** Kartu ponsel: aksi jadwal ikon selebar kartu, baris kosong (jam/lawan/hasil) ditandai .kosong; medali berubin. */
  public function test_tabel_kartu_ponsel_jadwal_dan_medali(): void
  {
    $this->masuk();
    $atlet = 'Atlet Kartu ' . uniqid();
    PorprovJadwal::create(['tanggal' => '2099-01-02', 'cabor' => 'Karate', 'atlet' => $atlet]);

    Livewire::test(Jadwal::class)->set('cari', $atlet)
      ->assertSeeHtml('adm-tabel adm-tabel--aksi-penuh adm-tabel--jadwal')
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
