<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Portal\Cadangan;
use App\Models\User;
use App\Support\CadanganDatabase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * /admin/cadangan-database: unduh cadangan (.sql.gz) khusus admin Diskominfo; impor database dan penanda mode lokal
 * (tepi atas admin, login, situs publik, halaman error) hanya di APP_ENV local/development. Impor diuji ke database sementara supaya database dev tidak tersentuh.
 */
class CadanganDatabaseTest extends TestCase
{
  use DatabaseTransactions;

  private function masuk(string $role = 'admin-kendarikota'): User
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

  private function berkasSql(string $isi, string $akhiran = '.sql'): string
  {
    $path = tempnam(sys_get_temp_dir(), 'uji-sql-') . $akhiran;
    file_put_contents($path, $akhiran === '.sql.gz' ? gzencode($isi) : $isi);

    return $path;
  }

  public function test_unduh_cadangan_berisi_struktur_dan_data(): void
  {
    $this->masuk();

    $respons = $this->post('/admin/cadangan-database/unduh');
    $respons->assertOk();
    $this->assertStringContainsString('.sql.gz', $respons->headers->get('content-disposition'));

    $sql = gzdecode($respons->streamedContent());
    $this->assertStringContainsString('DROP TABLE IF EXISTS `users`;', $sql);
    $this->assertStringContainsString('CREATE TABLE `users`', $sql);
    $this->assertStringContainsString('INSERT INTO `users`', $sql);
    $this->assertStringContainsString('CREATE TABLE `sessions`', $sql);
    $this->assertStringNotContainsString('INSERT INTO `sessions`', $sql, 'isi sesi login tidak ikut dicadangkan');
  }

  public function test_hanya_admin_diskominfo_yang_bisa_unduh(): void
  {
    $this->post('/admin/cadangan-database/unduh')->assertRedirect('/admin/login');

    foreach (['admin-ppid', 'admin-opd', 'admin-ipkd', 'admin-porprov'] as $role) {
      $this->masuk($role);
      $this->post('/admin/cadangan-database/unduh')->assertForbidden();
    }
  }

  public function test_di_produksi_impor_dan_watermark_tidak_ada(): void
  {
    $this->app['env'] = 'production';
    $this->masuk();

    $this->get('/admin/cadangan-database')
      ->assertOk()
      ->assertSee('Unduh cadangan')
      ->assertDontSee('Impor database')
      ->assertDontSee('mode-lokal', false);

    $this->get('/')->assertOk()->assertDontSee('mode-lokal', false);

    Livewire::test(Cadangan::class)->call('siapkanImpor')->assertForbidden();
    Livewire::test(Cadangan::class)->call('impor')->assertForbidden();

    // Halaman login dibuka sebagai tamu (yang sudah login diarahkan ke dasbor panelnya).
    auth()->logout();
    $this->get('/admin-ppid/login')->assertOk()->assertDontSee('mode-lokal', false);
  }

  public function test_mode_lokal_menampilkan_impor_dan_watermark(): void
  {
    $this->app['env'] = 'local';
    $this->masuk();

    $this->get('/admin/cadangan-database')
      ->assertOk()
      ->assertSee('Impor database')
      ->assertSee('class="mode-lokal"', false)
      ->assertSee('Mode lokal');

    // Penanda di tepi atas juga tampil di situs publik dan halaman error.
    $this->get('/')->assertOk()->assertSee('class="mode-lokal"', false);
    $this->get('/halaman-yang-tidak-ada-' . uniqid())->assertNotFound()->assertSee('class="mode-lokal"', false);

    $this->app['env'] = 'development';
    auth()->logout();
    $this->get('/admin-porprov/login')->assertOk()->assertSee('class="mode-lokal"', false)->assertSee('Mode development');
    $this->masuk();

    Livewire::test(Cadangan::class)
      ->set('berkas', UploadedFile::fake()->createWithContent('catatan.txt', 'bukan sql'))
      ->call('siapkanImpor')
      ->assertHasErrors('berkas')
      ->assertSet('konfirmasiImpor', false);

    Livewire::test(Cadangan::class)
      ->set('berkas', UploadedFile::fake()->createWithContent('cadangan.sql.gz', gzencode('SELECT 1;')))
      ->call('siapkanImpor')
      ->assertHasNoErrors()
      ->assertSet('konfirmasiImpor', true)
      ->assertSee('Ganti seluruh isi database?');
  }

  public function test_pemecah_pernyataan_sql(): void
  {
    $sql = <<<'SQL'
      -- komentar baris; tidak dipecah
      # komentar pagar
      /*!40101 SET NAMES utf8mb4 */;
      /* komentar blok; */ CREATE TABLE `a;b` (`id` int, `isi` text);
      USE `database_lain`;
      INSERT INTO `a;b` VALUES (1, 'titik; koma'), (2, 'kutip ''ganda''; dan \'miring\'; selesai'), (3, "ganda \"; dalam");
      INSERT INTO `a;b` VALUES (4, 'baris
      baru; di string -- bukan komentar')
      SQL;

    foreach (['.sql', '.sql.gz'] as $akhiran) {
      $hasil = iterator_to_array(CadanganDatabase::pernyataan($this->berkasSql($sql, $akhiran)), false);

      $this->assertCount(4, $hasil, "berkas $akhiran");
      $this->assertSame('/*!40101 SET NAMES utf8mb4 */', $hasil[0]);
      $this->assertStringStartsWith('CREATE TABLE `a;b`', $hasil[1]);
      $this->assertStringEndsWith("(3, \"ganda \\\"; dalam\")", $hasil[2]);
      $this->assertStringEndsWith("baru; di string -- bukan komentar')", $hasil[3]);
    }

    $this->expectException(RuntimeException::class);
    iterator_to_array(CadanganDatabase::pernyataan($this->berkasSql("DELIMITER \$\$\nCREATE TRIGGER t BEFORE INSERT ON a FOR EACH ROW BEGIN END\$\$\n")));
  }

  public function test_impor_mengganti_isi_dan_memulihkan_bila_gagal(): void
  {
    $this->app['env'] = 'local';
    $nama = 'kdi_uji_impor_' . getmypid();

    // CREATE/DROP DATABASE lewat koneksi sendiri: di koneksi utama keduanya meng-commit transaksi pembungkus tes.
    config(['database.connections.uji_pengelola' => config('database.connections.mysql')]);
    $pengelola = DB::connection('uji_pengelola');

    try {
      $pengelola->statement("CREATE DATABASE `$nama` CHARACTER SET utf8mb4");
    } catch (Throwable $e) {
      $this->markTestSkipped('Akun database tidak boleh membuat database sementara: ' . $e->getMessage());
    }

    config(['database.connections.uji_impor' => ['database' => $nama] + config('database.connections.mysql')]);
    $db = DB::connection('uji_impor');
    $layanan = new CadanganDatabase($db);
    $cadangan = sys_get_temp_dir() . "/$nama-sebelum.sql.gz";

    try {
      $db->statement('CREATE TABLE lama (id int)');

      $jumlah = $layanan->impor($this->berkasSql(<<<'SQL'
        SET NAMES utf8mb4;
        CREATE TABLE `kota` (`id` int NOT NULL, `nama` varchar(50) NOT NULL, `dibuat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`));
        INSERT INTO `kota` VALUES (1, 'Kendari; Sultra', '2020-01-02 03:04:05'), (2, 'Baubau', '2021-06-07 08:09:10');
        SQL, '.sql.gz'), $cadangan);

      $this->assertSame(3, $jumlah);
      $this->assertFalse($db->getSchemaBuilder()->hasTable('lama'), 'tabel lama ikut terganti');
      $this->assertSame(['Kendari; Sultra', 'Baubau'], $db->table('kota')->orderBy('id')->pluck('nama')->all());
      $this->assertFileExists($cadangan);

      // Cadangan buatan layanan ini bisa diimpor ulang utuh, termasuk kolom TIMESTAMP.
      $ulang = sys_get_temp_dir() . "/$nama-ulang.sql.gz";
      $layanan->simpan($ulang);
      $layanan->impor($ulang, $cadangan);
      $this->assertSame('2020-01-02 03:04:05', $db->table('kota')->where('id', 1)->value('dibuat'));

      try {
        $layanan->impor($this->berkasSql("CREATE TABLE baru (id int);\nINI BUKAN SQL;\n"), $cadangan);
        $this->fail('Impor berkas rusak seharusnya gagal.');
      } catch (RuntimeException $e) {
        $this->assertStringContainsString('Pernyataan ke-2 gagal', $e->getMessage());
      }

      $this->assertFalse($db->getSchemaBuilder()->hasTable('baru'), 'hasil impor yang gagal dibuang');
      $this->assertSame(2, $db->table('kota')->count(), 'isi sebelum impor dipulihkan');
    } finally {
      DB::purge('uji_impor');
      $pengelola->statement("DROP DATABASE IF EXISTS `$nama`");
      DB::purge('uji_pengelola');
      @unlink($cadangan);
    }
  }

  public function test_impor_ditolak_di_luar_mode_lokal(): void
  {
    $this->app['env'] = 'production';

    $this->expectException(RuntimeException::class);
    (new CadanganDatabase())->impor($this->berkasSql('SELECT 1;'), sys_get_temp_dir() . '/tidak-dipakai.sql.gz');
  }
}
