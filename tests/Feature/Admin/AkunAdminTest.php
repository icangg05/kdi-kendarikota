<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\AkunAdmin;
use App\Livewire\Admin\Ppid\AkunOpd;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * /admin/akun-admin: admin Diskominfo mengelola akun admin panel PPID, IPKD, dan Porprov (tambah dengan sandi bawaan,
 * ubah peran, atur ulang sandi, hapus) tanpa bisa menyentuh akun admin Diskominfo maupun akun OPD. Akun OPD (termasuk
 * atur ulang sandinya) dikelola admin PPID di /admin-ppid/opd. Memakai database dev (rollback).
 */
class AkunAdminTest extends TestCase
{
  use DatabaseTransactions;

  private function akun(string $role, string $sandi = 'rahasia123'): User
  {
    return User::create([
      'name' => "Uji $role",
      'email' => uniqid($role) . '@uji.test',
      'password' => $sandi,
      'role' => $role,
    ]);
  }

  private function masuk(string $role = 'admin-kendarikota'): User
  {
    $user = $this->akun($role);
    $this->actingAs($user);

    return $user;
  }

  public function test_tambah_akun_memakai_sandi_bawaan_lalu_bisa_masuk_panelnya(): void
  {
    $this->masuk();

    Livewire::test(AkunAdmin::class)
      ->call('tambah')
      ->set('name', 'Petugas IPKD Uji')->set('email', 'ipkd.uji@uji.test')->set('role', 'admin-ipkd')
      ->call('simpan')
      ->assertHasNoErrors();

    $akun = User::where('email', 'ipkd.uji@uji.test')->firstOrFail();
    $this->assertSame('admin-ipkd', $akun->role);
    $this->assertTrue(Hash::check(AkunAdmin::SANDI_BAWAAN, $akun->password));

    $this->actingAs($akun);
    $this->get('/admin-ipkd')->assertOk();
    $this->get('/admin-ppid')->assertRedirect('/admin-ipkd');
    $this->get('/admin')->assertRedirect('/admin-ipkd');
  }

  public function test_ubah_peran_dan_validasi(): void
  {
    $this->masuk();
    $akun = $this->akun('admin-porprov');

    Livewire::test(AkunAdmin::class)
      ->call('ubah', $akun->id)
      ->assertSet('role', 'admin-porprov')
      ->set('role', 'admin-ppid')
      ->call('simpan')
      ->assertHasNoErrors();

    $this->assertSame('admin-ppid', $akun->fresh()->role);

    Livewire::test(AkunAdmin::class)
      ->call('tambah')
      ->set('name', '')->set('email', $akun->email)->set('role', 'admin-kendarikota')
      ->call('simpan')
      ->assertHasErrors(['name' => 'required', 'email' => 'unique', 'role' => 'in']);
  }

  public function test_atur_ulang_sandi_menjadi_password123(): void
  {
    $this->masuk();
    $akun = $this->akun('admin-porprov', 'sandiLamaPetugas');
    $akun->forceFill(['remember_token' => 'token-lama'])->save();

    Livewire::test(AkunAdmin::class)
      ->call('konfirmasiAturUlang', $akun->id)
      ->assertSee('Atur ulang kata sandi?')
      ->call('aturUlang')
      ->assertSet('aturUlangId', null);

    $akun->refresh();
    $this->assertTrue(Hash::check('password123', $akun->password));
    $this->assertNull($akun->remember_token);
  }

  public function test_admin_ppid_mengatur_ulang_sandi_akun_opd(): void
  {
    $this->masuk('admin-ppid');
    $opd = $this->akun('admin-opd', 'sandiLamaOpd');

    Livewire::test(AkunOpd::class)
      ->set('cari', $opd->email)
      ->assertSee('Atur ulang sandi')
      ->call('konfirmasiAturUlang', $opd->id)
      ->assertSee('Atur ulang kata sandi?')
      ->call('aturUlang');

    $this->assertTrue(Hash::check(AkunOpd::SANDI_BAWAAN, $opd->fresh()->password));

    // Admin PPID tidak bisa mengatur ulang akun selain OPD lewat halaman ini.
    $petugas = $this->akun('admin-porprov');
    Livewire::test(AkunOpd::class)->call('konfirmasiAturUlang', $petugas->id)->assertNotFound();
  }

  public function test_akun_opd_tidak_dikelola_admin_kota(): void
  {
    $this->masuk();
    $opd = $this->akun('admin-opd', 'sandiLamaOpd');

    Livewire::test(AkunAdmin::class)
      ->assertDontSee('Admin OPD')
      ->set('cari', $opd->email)
      ->assertSee('Tidak ada yang cocok')
      ->call('konfirmasiAturUlang', $opd->id)
      ->assertNotFound();

    Livewire::test(AkunAdmin::class)
      ->call('tambah')
      ->set('name', 'OPD Uji')->set('email', 'opd.baru@uji.test')->set('role', 'admin-opd')
      ->call('simpan')
      ->assertHasErrors(['role' => 'in']);

    $this->assertTrue(Hash::check('sandiLamaOpd', $opd->fresh()->password));
  }

  public function test_akun_admin_diskominfo_tidak_bisa_disentuh(): void
  {
    $this->masuk();
    $lain = $this->akun('admin-kendarikota');

    Livewire::test(AkunAdmin::class)
      ->set('cari', $lain->email)
      ->assertSee('Tidak ada yang cocok')
      ->assertDontSee('wire:key="akun-' . $lain->id . '"', false)
      ->call('konfirmasiAturUlang', $lain->id)
      ->assertNotFound();

    Livewire::test(AkunAdmin::class)->call('konfirmasiHapus', $lain->id)->assertNotFound();
    $this->assertTrue(Hash::check('rahasia123', $lain->fresh()->password));
  }

  public function test_hapus_akun_dan_saring_peran(): void
  {
    $this->masuk();
    $porprov = $this->akun('admin-porprov');
    $ppid = $this->akun('admin-ppid');

    Livewire::test(AkunAdmin::class)
      ->set('saringPeran', 'admin-porprov')
      ->set('cari', 'Uji')
      ->assertSee($porprov->email)
      ->assertDontSee($ppid->email)
      ->call('konfirmasiHapus', $porprov->id)
      ->call('hapus');

    $this->assertNull(User::find($porprov->id));
    $this->assertNotNull(User::find($ppid->id));
  }

  public function test_peran_lain_tidak_bisa_membuka_halaman_akun(): void
  {
    foreach (['admin-ppid', 'admin-opd', 'admin-ipkd', 'admin-porprov'] as $role) {
      $this->masuk($role);
      Livewire::test(AkunAdmin::class)->assertForbidden();
    }

    $this->masuk('admin-opd');
    Livewire::test(AkunOpd::class)->assertForbidden();
  }

  public function test_menu_petugas_porprov_sudah_tidak_ada(): void
  {
    $this->masuk('admin-porprov');
    $this->get('/admin-porprov')->assertOk()->assertDontSee('/admin-porprov/petugas', false)->assertSee('Profil saya');

    $this->masuk();
    $this->get('/admin')->assertSee('Akun admin')->assertSee('Cadangan database');
  }
}
