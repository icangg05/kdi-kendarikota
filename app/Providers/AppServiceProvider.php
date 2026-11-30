<?php

namespace App\Providers;

use App\Models\Aplikasi;
use App\Models\Infografis;
use App\Models\Pejabat;
use App\Models\Slider;
use App\Models\Twibbon;
use App\Observers\AplikasiObserver;
use App\Observers\InfografisObserver;
use App\Observers\PejabatObserver;
use App\Observers\SliderObserver;
use App\Observers\TwibbonObserver;
use App\Support\PenandaImpor;
use App\Support\PesanUkuranBerkas;
use App\Support\PortalData;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
  /**
   * Register any application services.
   */
  public function register(): void
  {
    // Data bersama situs publik (navbar, footer, dll): satu instance per request.
    $this->app->scoped(PortalData::class);
  }

  /**
   * Bootstrap any application services.
   */
  public function boot(): void
  {
    // Vite::prefetch() sengaja tidak dipakai: satu-satunya chunk dinamis adalah fabric (±94 KB gzip,
    // generator twibbon) yang dimuat saat generator terlihat. Prefetch akan mengunduhnya di setiap
    // kunjungan dan menghabiskan kuota data warga yang tidak memakai twibbon.

    // Gambar yang diunggah lewat panel admin dikompres ke WebP di App\Livewire\Admin\Concerns\SimpanBerkas (KompresGambar).

    // Pesan validasi ukuran berkas memakai MB ("tidak boleh lebih dari 1 MB"), bukan kilobyte.
    PesanUkuranBerkas::daftarkan();

    // Sapu sisa upload PHP tiap ada aktivitas Livewire (buka form, klik, upload).
    // ponytail: nebeng request, bukan cron — kita tidak punya akses ke server.
    // Pindahkan ke Schedule kalau nanti cron di server sudah benar-benar jalan.
    // Livewire 3 memakai /livewire/..., Livewire 4 memakai /livewire-{hash}/...
    if (request()->is('livewire/*', 'livewire-*/*')) {
      self::sweepStaleUploadTemps(sys_get_temp_dir());
    }

    // Impor database dari panel admin memasang penanda sampai migrasi dijalankan manual; begitu `migrate` selesai tanpa
    // sisa migrasi tertunda, penanda dilepas dan situs kembali normal (lihat App\Support\PenandaImpor).
    Event::listen([MigrationsEnded::class, NoPendingMigrations::class], function () {
      if (PenandaImpor::ada() && PenandaImpor::migrasiTertunda() === []) {
        PenandaImpor::hapus();
      }
    });

    Pejabat::observe(PejabatObserver::class);
    Aplikasi::observe(AplikasiObserver::class);
    Infografis::observe(InfografisObserver::class);
    Twibbon::observe(TwibbonObserver::class);
    Slider::observe(SliderObserver::class);
    // OPD::observe(OPDObserver::class);
  }

  /**
   * Hapus sisa upload PHP yang nyangkut (mis. /tmp/phpA7f3K2).
   *
   * PHP menaruh tiap file yang diupload di upload_tmp_dir (default /tmp) dan
   * baru menghapusnya kalau request selesai normal. Upload yang putus di
   * tengah jalan — timeout, koneksi drop, user menekan "coba lagi" — tidak
   * pernah dibersihkan siapa pun, menumpuk sampai /tmp penuh dan semua upload
   * berikutnya ikut gagal.
   *
   * Berjalan sebagai www-data, jadi hanya menyentuh file milik PHP sendiri.
   * Kalau php-fpm memakai PrivateTmp, sys_get_temp_dir() sudah menunjuk ke
   * /tmp privat itu — justru satu-satunya cara mudah membersihkannya.
   *
   * @param  int  $minAge  Umur minimum (detik) sebelum file dianggap sampah.
   *                       Default 1 jam supaya tidak membunuh upload yang
   *                       masih berjalan di request lain.
   * @return int  Jumlah file yang terhapus.
   */
  public static function sweepStaleUploadTemps(string $dir, int $minAge = 3600): int
  {
    $batas = time() - $minAge;
    $terhapus = 0;

    // Pola 'php' + 6 karakter acak, persis format tempnam() milik PHP, supaya
    // tidak menyenggol php-fpm.sock atau file lain yang kebetulan berawalan php.
    foreach (glob(rtrim($dir, '/') . '/php??????') ?: [] as $sisa) {
      $diubah = @filemtime($sisa);

      // filemtime() bisa false kalau request lain sudah menghapusnya duluan.
      if ($diubah !== false && $diubah < $batas && is_file($sisa) && @unlink($sisa)) {
        $terhapus++;
      }
    }

    return $terhapus;
  }
}
