<?php

namespace Tests\Feature\Admin;

use App\Admin\Panel;
use App\Livewire\Admin\Masuk;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Login keempat panel admin (App\Livewire\Admin\Masuk): ilustrasi dan judul khas panel, akun yang perannya tidak boleh
 * masuk panel ditolak di form, dan tiga kali salah sandi mengunci login. Memakai database dev (rollback).
 *
 * docker compose exec -u www-data -e HOME=/tmp apache php vendor/bin/phpunit tests/Feature/Admin
 */
class LoginPanelTest extends TestCase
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

  public static function panel(): array
  {
    return ['admin' => ['admin'], 'ppid' => ['ppid'], 'ipkd' => ['ipkd'], 'porprov' => ['porprov']];
  }

  #[DataProvider('panel')]
  public function test_login_memakai_ilustrasi_dan_judul_panelnya(string $kunci): void
  {
    $p = Panel::dari($kunci);

    $this->get("/{$p->awalan}/login")
      ->assertOk()
      ->assertSeeInOrder(['<title>', 'Masuk', $p->nama . ' Kendari', '</title>'], false)
      ->assertSee('img/login/' . $kunci . '-1600.webp', false)
      ->assertSee('img/login/' . $kunci . '-828.webp', false)
      ->assertSeeInOrder(['Panel admin', $p->aksen])
      ->assertSee($p->keterangan)
      ->assertSee('Kembali ke portal')
      ->assertSee('Lupa kata sandi atau akun terkunci?')
      ->assertDontSee('filament', false);

    $this->assertFileExists(public_path('img/login/' . $kunci . '-1600.webp'));
    $this->assertFileExists(public_path('img/login/' . $kunci . '-828.webp'));
  }

  public function test_tamu_diarahkan_ke_login_panelnya(): void
  {
    $this->get('/admin/pengumuman')->assertRedirect('/admin/login');
    $this->get('/admin-ppid/informasi-berkala')->assertRedirect('/admin-ppid/login');
    $this->get('/admin-ipkd')->assertRedirect('/admin-ipkd/login');
    $this->get('/admin-porprov/jadwal-hasil')->assertRedirect('/admin-porprov/login');
  }

  /** Sudah login lalu membuka panel lain (halaman maupun login-nya): diarahkan ke dasbor panelnya sendiri. */
  public function test_akun_yang_membuka_panel_lain_diarahkan_ke_panelnya(): void
  {
    $this->actingAs($this->akun('admin-porprov'));

    foreach (['/admin', '/admin/pengumuman', '/admin-ppid/informasi-berkala', '/admin-ipkd', '/admin/login', '/admin-ppid/login'] as $url) {
      $this->get($url)->assertRedirect('/admin-porprov');
    }
    $this->get('/admin')->assertSessionHas('toast.pesan', 'Akun Anda hanya bisa membuka Admin Porprov, jadi diarahkan ke dasbornya.');
    $this->get('/admin-porprov/jadwal-hasil')->assertOk();

    $this->actingAs($this->akun('admin-opd'));
    $this->get('/admin-porprov/perolehan-medali')->assertRedirect('/admin-ppid');

    // Peran tanpa panel tetap ditolak.
    $this->actingAs($this->akun('pengunjung'));
    $this->get('/admin')->assertForbidden();
  }

  public function test_login_berhasil_lalu_keluar(): void
  {
    $user = $this->akun('admin-kendarikota');

    Livewire::test(Masuk::class, ['panel' => 'admin'])
      ->set('email', $user->email)
      ->set('password', 'rahasia123')
      ->call('masuk')
      ->assertHasNoErrors()
      ->assertRedirect('/admin');

    $this->assertTrue(Auth::check());
    $this->assertSame($user->id, Auth::id());

    $this->post('/admin/logout')->assertRedirect('/admin/login');
    $this->assertGuest();
  }

  public function test_peran_lain_ditolak_di_form_login(): void
  {
    $user = $this->akun('admin-opd');

    Livewire::test(Masuk::class, ['panel' => 'admin'])
      ->set('email', $user->email)
      ->set('password', 'rahasia123')
      ->call('masuk')
      ->assertHasErrors('email');

    $this->assertGuest();
  }

  public function test_tiga_kali_salah_mengunci_login(): void
  {
    $user = $this->akun('admin-ppid');
    RateLimiter::clear('masuk-admin:' . strtolower($user->email) . '|127.0.0.1');

    $form = Livewire::test(Masuk::class, ['panel' => 'ppid'])->set('email', $user->email);

    $form->set('password', 'salah1')->call('masuk')->assertHasErrors('email');
    $form->set('password', 'salah2')->call('masuk')->assertHasErrors('email');
    $form->set('password', 'salah3')->call('masuk');
    $form->assertSee('Login dikunci sementara');

    // Sandi benar pun ditolak selama terkunci.
    $form->set('password', 'rahasia123')->call('masuk');
    $this->assertGuest();
  }
}
