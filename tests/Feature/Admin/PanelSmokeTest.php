<?php

namespace Tests\Feature\Admin;

use App\Admin\Panel;
use App\Models\Direktori;
use App\Models\DokumenPPID;
use App\Models\KategoriOPD;
use App\Models\Pejabat;
use App\Models\PengajuanKeberatan;
use App\Models\PermohonanInformasi;
use App\Models\PPID;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Smoke test panel admin Livewire: semua halaman panel terbuka untuk peran yang berhak, dan matriks hak akses
 * (panel dan halaman khusus) sama dengan panel Filament lama. Memakai database dev (rollback).
 */
class PanelSmokeTest extends TestCase
{
  use DatabaseTransactions;

  private function masuk(string $role): User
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

  /** Parameter {id} contoh untuk halaman ubah. */
  private function contohId(string $nama): ?int
  {
    return match ($nama) {
      'admin.halaman.ubah' => 1,
      'admin.pejabat.ubah' => Pejabat::value('id'),
      'admin.opd.ubah' => KategoriOPD::value('id'),
      'admin.direktori.ubah' => Direktori::value('id'),
      'admin.demografi.kelurahan' => \App\Models\Kecamatan::value('id'),
      'ppid.tentang.ubah' => PPID::value('id'),
      'ppid.permohonan.ubah' => PermohonanInformasi::value('id'),
      'ppid.keberatan.ubah' => PengajuanKeberatan::value('id'),
      default => null,
    };
  }

  public static function panelDanRole(): array
  {
    return [
      'admin' => ['admin', 'admin-kendarikota'],
      'ppid' => ['ppid', 'admin-ppid'],
      'ipkd' => ['ipkd', 'admin-ipkd'],
      'porprov' => ['porprov', 'admin-porprov'],
    ];
  }

  #[DataProvider('panelDanRole')]
  public function test_semua_halaman_panel_terbuka(string $panel, string $role): void
  {
    $this->masuk($role);
    $dibuka = 0;

    foreach (Route::getRoutes()->getRoutesByName() as $nama => $rute) {
      if (! str_starts_with($nama, "$panel.") || ! in_array('GET', $rute->methods(), true) || in_array($nama, ["$panel.login"], true)) {
        continue;
      }

      $parameter = [];

      if (in_array('id', $rute->parameterNames(), true)) {
        $id = $this->contohId($nama);

        if (! $id) {
          continue;
        }

        $parameter['id'] = $id;
      }

      $this->get(route($nama, $parameter))->assertOk();
      $dibuka++;
    }

    $this->assertGreaterThan(1, $dibuka);
  }

  public static function aksesPanel(): array
  {
    // Tiap peran hanya masuk panelnya sendiri, admin Diskominfo pun tidak masuk panel lain: membuka panel lain
    // diarahkan (302) ke dasbor panelnya sendiri.
    $harapan = [
      'admin-kendarikota' => ['/admin' => 200, '/admin-ppid' => 302, '/admin-ipkd' => 302, '/admin-porprov' => 302],
      'admin-ppid' => ['/admin' => 302, '/admin-ppid' => 200, '/admin-ipkd' => 302, '/admin-porprov' => 302],
      'admin-opd' => ['/admin' => 302, '/admin-ppid' => 200, '/admin-ipkd' => 302, '/admin-porprov' => 302],
      'admin-ipkd' => ['/admin' => 302, '/admin-ppid' => 302, '/admin-ipkd' => 200, '/admin-porprov' => 302],
      'admin-porprov' => ['/admin' => 302, '/admin-ppid' => 302, '/admin-ipkd' => 302, '/admin-porprov' => 200],
    ];

    $kasus = [];
    foreach ($harapan as $role => $panel) {
      foreach ($panel as $url => $status) {
        $kasus["$role -> $url"] = [$role, $url, $status];
      }
    }

    return $kasus;
  }

  #[DataProvider('aksesPanel')]
  public function test_matriks_hak_akses_panel(string $role, string $url, int $status): void
  {
    $this->masuk($role);
    $this->cekAkses($role, $url, $status);
  }

  /** 302 = diarahkan ke dasbor panel milik peran itu (membuka panel lain). */
  private function cekAkses(string $role, string $url, int $status): void
  {
    $respons = $this->get($url)->assertStatus($status);
    if ($status === 302) {
      $respons->assertRedirect(Panel::untukPeran($role)->rute('dasbor'));
    }
  }

  public static function aksesUrl(): array
  {
    return [
      'opd: permohonan informasi' => ['admin-opd', '/admin-ppid/permohonan-informasi', 403],
      'opd: pengajuan keberatan' => ['admin-opd', '/admin-ppid/pengajuan-keberatan', 403],
      'opd: tentang ppid' => ['admin-opd', '/admin-ppid/tentang-ppid', 403],
      'opd: kelola akun opd' => ['admin-opd', '/admin-ppid/opd', 403],
      'opd: dokumen berkala' => ['admin-opd', '/admin-ppid/informasi-berkala', 200],
      'petugas: halaman petugas sudah dihapus' => ['admin-porprov', '/admin-porprov/petugas', 404],
      'petugas: profil saya' => ['admin-porprov', '/admin-porprov/profile', 200],
      'ipkd: profil saya' => ['admin-ipkd', '/admin-ipkd/profile', 200],
      'ppid: akun admin' => ['admin-ppid', '/admin/akun-admin', 302],
      'petugas: cadangan database' => ['admin-porprov', '/admin/cadangan-database', 302],
      'admin: akun admin' => ['admin-kendarikota', '/admin/akun-admin', 200],
      'admin: cadangan database' => ['admin-kendarikota', '/admin/cadangan-database', 200],
      'petugas: perolehan medali' => ['admin-porprov', '/admin-porprov/perolehan-medali', 200],
      'petugas: medali kendari per cabor' => ['admin-porprov', '/admin-porprov/medali-kendari', 200],
      'petugas: jadwal & hasil' => ['admin-porprov', '/admin-porprov/jadwal-hasil', 200],
      'admin: tanpa create halaman' => ['admin-kendarikota', '/admin/halaman/create', 404],
      'ppid: tanpa create permohonan' => ['admin-ppid', '/admin-ppid/permohonan-informasi/create', 404],
    ];
  }

  #[DataProvider('aksesUrl')]
  public function test_akses_url_tertentu(string $role, string $url, int $status): void
  {
    $this->masuk($role);
    $this->cekAkses($role, $url, $status);
  }

  public function test_menu_sidebar_mengikuti_peran(): void
  {
    $this->masuk('admin-opd');
    $this->get('/admin-ppid')
      ->assertSee('Berkala')
      ->assertDontSee('Permohonan informasi')
      ->assertDontSee('Akun OPD');

    $this->masuk('admin-ppid');
    $this->get('/admin-ppid')->assertSee('Permohonan informasi')->assertSee('Akun OPD');
  }

  public function test_opd_hanya_melihat_dokumennya_sendiri(): void
  {
    $opd = $this->masuk('admin-opd');
    $lain = User::where('role', 'admin-opd')->whereKeyNot($opd->id)->firstOrFail();

    DokumenPPID::create(['users_id' => $opd->id, 'kategori' => 'informasi-berkala', 'judul' => 'Dokumen Milik Saya Uji', 'slug' => uniqid('uji-'), 'tanggal_publish' => now()->toDateString()]);
    DokumenPPID::create(['users_id' => $lain->id, 'kategori' => 'informasi-berkala', 'judul' => 'Dokumen OPD Lain Uji', 'slug' => uniqid('uji-'), 'tanggal_publish' => now()->toDateString()]);

    $this->get('/admin-ppid/informasi-berkala?cari=Uji')
      ->assertSee('Dokumen Milik Saya Uji')
      ->assertDontSee('Dokumen OPD Lain Uji');
  }
}
