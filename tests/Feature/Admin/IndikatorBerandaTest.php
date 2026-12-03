<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Indikator;
use App\Models\Indikator as ModelIndikator;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** "Kota Kendari dalam Angka": indikator dikelola di /admin/indikator dan tampil di beranda beserta periode & sumbernya. */
class IndikatorBerandaTest extends TestCase
{
  use DatabaseTransactions;

  private function masukAdmin(): void
  {
    $this->actingAs(User::create(['name' => 'Uji indikator', 'email' => uniqid('indikator') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));
  }

  public function test_indikator_tampil_di_beranda_urut_dengan_periode_dan_sumber(): void
  {
    ModelIndikator::query()->delete();
    ModelIndikator::create(['label' => 'Gini Rasio Uji', 'nilai' => '0,350', 'periode' => '2025', 'sumber' => 'BPS Provinsi Sulawesi Tenggara', 'urutan' => 2]);
    ModelIndikator::create(['label' => 'IPM Uji', 'nilai' => '86,36', 'periode' => '2025', 'sumber' => 'BPS Kota Kendari', 'urutan' => 1]);
    ModelIndikator::create(['label' => 'Inflasi Uji', 'nilai' => '4,47', 'satuan' => '%', 'periode' => 'Oktober 2026', 'sumber' => 'BPS Kota Kendari', 'urutan' => 3]);

    $this->get('/')->assertOk()
      ->assertSee('Dalam Angka')
      ->assertSeeInOrder(['IPM Uji', '86,36', 'Gini Rasio Uji', '0,350', 'Inflasi Uji', '4,47', '%', 'Oktober 2026'])
      // Sumber yang sama cukup disebut sekali.
      ->assertSee('Sumber: BPS Kota Kendari, BPS Provinsi Sulawesi Tenggara');
  }

  public function test_admin_menambah_mengubah_dan_menghapus_indikator(): void
  {
    $this->masukAdmin();

    Livewire::test(Indikator::class)
      ->call('tambah')
      ->assertSet('sumber', 'BPS Kota Kendari')
      ->assertSet('urutan', ModelIndikator::count() + 1)
      ->set('label', 'Indikator Uji')
      ->set('nilai', '12,34')
      ->set('satuan', '%')
      ->set('periode', '2026')
      ->call('simpan')
      ->assertHasNoErrors()
      ->assertSet('formTerbuka', false)
      ->assertDispatched('toast');

    $data = ModelIndikator::where('label', 'Indikator Uji')->firstOrFail();
    $this->assertSame('12,34', $data->nilai);
    $this->get('/')->assertSee('Indikator Uji')->assertSee('12,34');

    Livewire::test(Indikator::class)
      ->call('ubah', $data->id)
      ->assertSet('nilai', '12,34')
      ->set('nilai', '56,78')
      ->set('satuan', '')
      ->set('urutan', 1)
      ->call('simpan')
      ->assertHasNoErrors();
    $data->refresh();
    $this->assertSame('56,78', $data->nilai);
    $this->assertNull($data->satuan);
    // Urutan 1: tampil paling depan, indikator lain bergeser.
    $this->assertSame(1, $data->urutan);
    $this->get('/')->assertSeeInOrder(['Indikator Uji', 'Indeks Pembangunan Manusia']);

    Livewire::test(Indikator::class)->call('konfirmasiHapus', $data->id)->call('hapus');
    $this->assertNull(ModelIndikator::find($data->id));
  }

  public function test_urutan_dibatasi_dan_indikator_lain_menyesuaikan(): void
  {
    $this->masukAdmin();
    ModelIndikator::query()->delete();
    foreach (['A', 'B', 'C'] as $i => $label) {
      ModelIndikator::create(['label' => $label, 'nilai' => '1', 'periode' => '2025', 'sumber' => 'BPS', 'urutan' => $i + 1]);
    }
    $urut = fn () => ModelIndikator::terurut()->pluck('urutan', 'label')->all();
    $isi = fn ($komponen, string $label) => $komponen->set('label', $label)->set('nilai', '1')->set('periode', '2025');

    // Tambah: bawaan di akhir (jumlah + 1); 0 dan lebih dari jumlah + 1 ditolak.
    $isi(Livewire::test(Indikator::class)->call('tambah')->assertSet('urutan', 4)->assertSee('1 sampai 4'), 'D')
      ->set('urutan', 0)->call('simpan')->assertHasErrors(['urutan' => 'min'])
      ->set('urutan', 5)->call('simpan')->assertHasErrors(['urutan' => 'max'])
      ->assertSee('Urutan paling besar 4 (jumlah indikator ditambah satu).')
      // Menyisip di urutan 2: B dan C turun satu.
      ->set('urutan', 2)->call('simpan')->assertHasNoErrors();
    $this->assertSame(['A' => 1, 'D' => 2, 'B' => 3, 'C' => 4], $urut());

    $id = fn (string $label) => ModelIndikator::where('label', $label)->value('id');

    // Ubah: paling besar sama dengan jumlah data. C naik ke 1, yang di atasnya turun.
    Livewire::test(Indikator::class)->call('ubah', $id('C'))->assertSet('urutan', 4)
      ->set('urutan', 5)->call('simpan')->assertHasErrors(['urutan' => 'max'])
      ->set('urutan', 1)->call('simpan')->assertHasNoErrors();
    $this->assertSame(['C' => 1, 'A' => 2, 'D' => 3, 'B' => 4], $urut());

    // A turun ke 4: yang di bawahnya naik.
    Livewire::test(Indikator::class)->call('ubah', $id('A'))->set('urutan', 4)->call('simpan')->assertHasNoErrors();
    $this->assertSame(['C' => 1, 'D' => 2, 'B' => 3, 'A' => 4], $urut());

    // Hapus: urutan sisanya dirapikan tanpa celah.
    Livewire::test(Indikator::class)->call('konfirmasiHapus', $id('D'))->call('hapus');
    $this->assertSame(['C' => 1, 'B' => 2, 'A' => 3], $urut());
  }

  public function test_validasi_nilai_dan_isian_wajib(): void
  {
    $this->masukAdmin();

    Livewire::test(Indikator::class)
      ->call('tambah')
      ->set('sumber', '')
      ->call('simpan')
      ->assertHasErrors(['label' => 'required', 'nilai' => 'required', 'periode' => 'required', 'sumber' => 'required']);

    foreach (['sekitar 5', '5%', '<b>5</b>'] as $salah) {
      Livewire::test(Indikator::class)->call('tambah')->set('nilai', $salah)->call('simpan')->assertHasErrors(['nilai']);
    }

    foreach (['86,36', '0,350', '1.234', '-0,5'] as $benar) {
      Livewire::test(Indikator::class)->call('tambah')->set('nilai', $benar)->call('simpan')->assertHasNoErrors(['nilai']);
    }
  }

  public function test_seksi_hilang_bila_belum_ada_indikator(): void
  {
    ModelIndikator::query()->delete();

    $this->get('/')->assertOk()->assertDontSee('judul-angka');
  }

  public function test_halaman_indikator_hanya_untuk_admin_portal(): void
  {
    $this->actingAs(User::create(['name' => 'Uji PPID', 'email' => uniqid('ppid') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-ppid']));
    $this->get(route('admin.indikator'))->assertRedirect('/admin-ppid');

    $this->masukAdmin();
    $this->get(route('admin.indikator'))->assertOk()->assertSee('Kota dalam angka');
  }
}
