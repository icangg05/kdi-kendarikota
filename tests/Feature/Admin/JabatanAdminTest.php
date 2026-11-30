<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Jabatan;
use App\Livewire\Admin\Portal\PejabatForm;
use App\Models\Jabatan as ModelJabatan;
use App\Models\Pejabat;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/** Daftar jabatan: jumlah pejabat per jabatan, modal daftar pejabatnya, dan jabatan terpakai tidak bisa dihapus. */
class JabatanAdminTest extends TestCase
{
  use DatabaseTransactions;

  private ModelJabatan $terpakai;

  private ModelJabatan $kosong;

  protected function setUp(): void
  {
    parent::setUp();
    $this->actingAs(User::create(['name' => 'Uji jabatan', 'email' => uniqid('jabatan') . '@uji.test', 'password' => 'rahasia123', 'role' => 'admin-kendarikota']));

    $sort = (int) ModelJabatan::max('sort');
    $this->terpakai = ModelJabatan::create(['nama' => 'Jabatan Uji Terpakai', 'sort' => $sort + 1]);
    $this->kosong = ModelJabatan::create(['nama' => 'Jabatan Uji Kosong', 'sort' => $sort + 2]);
    Pejabat::create(['nama' => 'Budi Uji', 'jabatan_id' => $this->terpakai->id, 'tahun_periode' => '2025 - 2030']);
    Pejabat::create(['nama' => 'Ani Uji', 'jabatan_id' => $this->terpakai->id]);
  }

  public function test_jumlah_pejabat_dan_modal_daftar_pejabat(): void
  {
    $budi = Pejabat::where('nama', 'Budi Uji')->firstOrFail();

    Livewire::test(Jabatan::class)
      ->set('cari', 'Jabatan Uji')
      ->assertSee('2 pejabat')
      ->assertSee('Belum dipakai')
      ->call('lihatPejabat', $this->terpakai->id)
      ->assertSet('lihatId', $this->terpakai->id)
      ->assertSee('2 pejabat memakai jabatan ini.')
      ->assertSeeInOrder(['Ani Uji', 'Budi Uji'])
      ->assertSee('Periode 2025 - 2030')
      ->assertSeeHtml('href="' . route('admin.pejabat.ubah', ['id' => $budi->id, 'dari' => 'jabatan']) . '" wire:navigate')
      ->call('tutupPejabat')
      ->assertSet('lihatId', null)
      ->assertDontSee('pejabat memakai jabatan ini.');
  }

  public function test_jabatan_terpakai_tidak_bisa_dihapus_dan_pejabatnya_tetap_ada(): void
  {
    Livewire::test(Jabatan::class)
      ->call('konfirmasiHapus', $this->terpakai->id)
      ->assertSet('hapusId', null)
      ->assertDispatched('toast', pesan: 'Jabatan “Jabatan Uji Terpakai” masih dipakai 2 pejabat. Pindahkan pejabatnya ke jabatan lain dulu.', jenis: 'galat');

    // Hapus terpilih: seluruhnya dibatalkan bila ada yang terpakai.
    Livewire::test(Jabatan::class)
      ->set('terpilih', [(string) $this->terpakai->id, (string) $this->kosong->id])
      ->call('konfirmasiHapusTerpilih')
      ->assertSet('konfirmasiTerpilih', false)
      ->assertDispatched('toast', pesan: 'Hapus dibatalkan: Jabatan Uji Terpakai (2 pejabat) masih dipakai. Pindahkan pejabatnya dulu atau lepas centangnya.', jenis: 'galat')
      ->call('hapusTerpilih');

    $this->assertModelExists($this->terpakai);
    $this->assertModelExists($this->kosong);
    $this->assertSame(2, Pejabat::where('jabatan_id', $this->terpakai->id)->count());
  }

  /** Dibuka dari modal Daftar jabatan: kembali/batal/simpan menuju Daftar jabatan, menu jabatan yang aktif. */
  public function test_form_pejabat_dari_daftar_jabatan_kembali_ke_daftar_jabatan(): void
  {
    $budi = Pejabat::where('nama', 'Budi Uji')->firstOrFail();
    $tautanMenu = fn (string $rute) => '<a href="' . route($rute) . '" wire:navigate class="adm-nav__tautan aktif"';

    // Halaman penuh (layout + sidebar).
    $this->get(route('admin.pejabat.ubah', ['id' => $budi->id, 'dari' => 'jabatan']))
      ->assertOk()
      ->assertSeeHtml('<a href="' . route('admin.jabatan') . '" wire:navigate class="adm-kembali">')
      ->assertSee('Daftar jabatan')
      ->assertSeeHtml($tautanMenu('admin.jabatan'))
      ->assertDontSeeHtml($tautanMenu('admin.pejabat'));

    // Tanpa ?dari (atau nilai lain): tetap seperti biasa.
    $this->get(route('admin.pejabat.ubah', ['id' => $budi->id, 'dari' => 'lain']))
      ->assertSeeHtml('<a href="' . route('admin.pejabat') . '" wire:navigate class="adm-kembali">')
      ->assertSeeHtml($tautanMenu('admin.pejabat'))
      ->assertDontSeeHtml($tautanMenu('admin.jabatan'));

    Livewire::withQueryParams(['dari' => 'jabatan'])->test(PejabatForm::class, ['id' => $budi->id])
      ->assertSet('dariJabatan', true)
      ->assertSeeHtml('<a href="' . route('admin.jabatan') . '" wire:navigate class="adm-tombol adm-tombol--sekunder">Batal</a>')
      ->set('nama', 'Budi Uji Baru')
      ->call('simpan')
      ->assertHasNoErrors()
      ->assertRedirect(route('admin.jabatan'));
    $this->assertSame('Budi Uji Baru', $budi->fresh()->nama);

    Livewire::withQueryParams([])->test(PejabatForm::class, ['id' => $budi->id])
      ->assertSet('dariJabatan', false)
      ->call('simpan')
      ->assertRedirect(route('admin.pejabat'));
  }

  public function test_jabatan_tanpa_pejabat_tetap_bisa_dihapus(): void
  {
    Livewire::test(Jabatan::class)
      ->call('konfirmasiHapus', $this->kosong->id)
      ->assertSet('hapusId', $this->kosong->id)
      ->call('hapus')
      ->assertDispatched('toast', pesan: 'Jabatan “Jabatan Uji Kosong” dihapus.');

    $this->assertModelMissing($this->kosong);
  }
}
