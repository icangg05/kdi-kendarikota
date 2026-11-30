<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Ppid\Dokumen;
use App\Livewire\Admin\Ppid\Keberatan;
use App\Livewire\Admin\Ppid\Permohonan;
use App\Livewire\Pages\PpidJenisInformasi;
use App\Livewire\Pages\PpidLacak;
use App\Models\DokumenPPID;
use App\Models\PengajuanKeberatan;
use App\Models\PermohonanInformasi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tabel PPID (informasi berkala/serta merta/setiap saat, permohonan, keberatan) di admin dan halaman depan: terbaru
 * dulu menurut tanggal, bukan menurut urutan masuk. Data dibuat dengan tanggal terbaru lebih dulu (ID lebih kecil)
 * supaya urutan ID dan urutan tanggal berlawanan; tanggal sama diurutkan dari yang terakhir masuk.
 */
class UrutanPpidTest extends TestCase
{
  use DatabaseTransactions;

  private function masukPpid(): void
  {
    $this->actingAs(User::create(['name' => 'Uji urutan PPID', 'email' => uniqid('ppid') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-ppid']));
  }

  private function dokumen(string $kategori, string $judul, string $tanggal): DokumenPPID
  {
    return DokumenPPID::create(['kategori' => $kategori, 'judul' => $judul, 'slug' => 'urut-' . uniqid(), 'tanggal_publish' => $tanggal]);
  }

  private function permohonan(string $nomor, string $nik, string $tanggal): PermohonanInformasi
  {
    return PermohonanInformasi::create([
      'nomor_registrasi' => $nomor, 'nama_pemohon' => 'Pemohon Urut', 'nomor_ktp' => $nik, 'foto_ktp' => 'foto-ktp/x.jpg',
      'alamat' => 'x', 'pekerjaan' => 'x', 'no_hp' => '081200000000', 'email' => 'x@uji.test', 'rincian_informasi' => 'x',
      'tujuan_permohonan' => 'x', 'cara_memperoleh_informasi' => 'Membaca', 'mendapatkan_salinan' => 'Softcopy',
      'cara_mendapatkan_salinan' => 'Email', 'tanggal_diajukan' => $tanggal, 'status' => 'Pending',
    ]);
  }

  private function keberatan(string $nomor, string $nik, string $tanggal): PengajuanKeberatan
  {
    return PengajuanKeberatan::create([
      'nomor_registrasi' => $nomor, 'nomor_ktp' => $nik, 'status' => 'Pending', 'tujuan_penggunaan' => 'x', 'nama_pemohon' => 'Pemohon Urut',
      'alamat_pemohon' => 'x', 'pekerjaan' => 'x', 'no_hp_pemohon' => '081200000000', 'kasus_posisi' => 'x', 'alasan' => 'x',
      'tanggal_diajukan' => $tanggal,
    ]);
  }

  public function test_dokumen_ppid_terbaru_menurut_tanggal_di_admin_dan_halaman_depan(): void
  {
    $this->masukPpid();

    foreach (Dokumen::JENIS as $jenis => $info) {
      $kode = 'UrutDok' . uniqid();
      $this->dokumen($info['kategori'], "$kode terbaru", '2026-05-01');
      $this->dokumen($info['kategori'], "$kode lama", '2019-01-01');
      $this->dokumen($info['kategori'], "$kode tengah pertama", '2023-06-15');
      $this->dokumen($info['kategori'], "$kode tengah kedua", '2023-06-15');
      $urutan = ["$kode terbaru", "$kode tengah kedua", "$kode tengah pertama", "$kode lama"];

      Livewire::test(Dokumen::class, ['jenis' => $jenis])->set('cari', $kode)->assertSeeInOrder($urutan);
      Livewire::test(PpidJenisInformasi::class, ['jenisInformasi' => $info['kategori']])->set('cari', $kode)->assertSeeInOrder($urutan);
    }
  }

  public function test_permohonan_dan_keberatan_terbaru_menurut_tanggal_di_admin_dan_lacak_status(): void
  {
    $this->masukPpid();
    $kode = 'UR' . strtoupper(uniqid());
    $nik = '74' . random_int(10000000000000, 99999999999999);

    foreach (['2026-05-01' => 'A', '2019-01-01' => 'D', '2023-06-15' => 'C'] as $tanggal => $huruf) {
      $this->permohonan("$kode-$huruf", $nik, $tanggal);
      $this->keberatan("$kode-$huruf", $nik, $tanggal);
    }
    $this->permohonan("$kode-B", $nik, '2023-06-15');
    $this->keberatan("$kode-B", $nik, '2023-06-15');
    $urutan = ["$kode-A", "$kode-B", "$kode-C", "$kode-D"];

    Livewire::test(Permohonan::class)->set('cari', $kode)->assertSeeInOrder($urutan);
    Livewire::test(Keberatan::class)->set('cari', $kode)->assertSeeInOrder($urutan);

    Livewire::withQueryParams([])->test(PpidLacak::class)->set('nik', $nik)->call('lacak')->assertSeeInOrder($urutan);
    Livewire::withQueryParams(['jenis' => 'keberatan'])->test(PpidLacak::class)->set('nik', $nik)->call('lacak')->assertSeeInOrder($urutan);
  }
}
