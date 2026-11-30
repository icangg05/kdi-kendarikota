<?php

namespace App\Livewire\Admin\Portal;

use App\Livewire\Admin\Komponen;
use App\Models\User;
use App\Support\CadanganDatabase;
use App\Support\PenandaImpor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Cadangan database (/admin/cadangan-database). Unduh cadangan selalu tersedia (dialirkan oleh
 * App\Http\Controllers\Admin\CadanganController). Impor hanya di mode lokal/development: isi database diganti berkas
 * SQL dan isi sebelumnya dicadangkan otomatis ke storage/app/backup/database. Migrasi tidak dijalankan otomatis: bila
 * masih ada migrasi tertunda, situs ditahan di /impor-berhasil sampai admin menjalankan `php artisan migrate --force`
 * (App\Support\PenandaImpor).
 */
class Cadangan extends Komponen
{
  use WithFileUploads;

  public $berkas = null;

  public bool $konfirmasiImpor = false;

  public ?string $galatImpor = null;

  public function siapkanImpor(): void
  {
    abort_unless(CadanganDatabase::bolehImpor(), 403);

    $this->galatImpor = null;
    $this->validasiBerkas();
    $this->konfirmasiImpor = true;
  }

  public function batalImpor(): void
  {
    $this->konfirmasiImpor = false;
  }

  public function impor()
  {
    abort_unless(CadanganDatabase::bolehImpor(), 403);

    $this->validasiBerkas();
    $this->konfirmasiImpor = false;

    set_time_limit(0);
    ignore_user_abort(true);

    $email = $this->pengguna()->email;
    $layanan = new CadanganDatabase();
    $cadangan = storage_path('app/backup/database/' . $layanan->namaBerkas('sebelum-impor-'));

    try {
      $jumlah = $layanan->impor($this->berkas->getRealPath(), $cadangan);
    } catch (Throwable $galat) {
      report($galat);
      $this->galatImpor = $galat->getMessage();
      $this->toast('Impor gagal. Database dikembalikan seperti sebelum impor.', 'galat');

      return null;
    }

    $namaBerkas = $this->berkas->getClientOriginalName();
    $this->berkas->delete();
    $this->reset('berkas');

    $pesan = 'Database diimpor (' . number_format($jumlah, 0, ',', '.') . ' pernyataan SQL). Isi sebelumnya dicadangkan ke storage/app/backup/database/' . basename($cadangan) . '.';

    // Migrasi TIDAK dijalankan di sini: admin menjalankannya manual (php artisan migrate --force).
    $tertunda = count(PenandaImpor::migrasiTertunda());

    // Tabel users ikut terganti: tetap masuk bila akun admin Diskominfo dengan email yang sama ada di database baru.
    $akun = User::where('email', $email)->where('role', 'admin-kendarikota')->first();

    if ($tertunda > 0) {
      // Struktur belum cocok dengan kode: semua halaman ditahan di /impor-berhasil (tanpa kueri) sampai migrasi selesai.
      PenandaImpor::pasang([
        'berkas' => $namaBerkas,
        'database' => $layanan->namaDatabase(),
        'pernyataan' => $jumlah,
        'cadangan' => 'storage/app/backup/database/' . basename($cadangan),
        'tertunda' => $tertunda,
        'akun' => (bool) $akun,
      ]);

      if ($akun) {
        Auth::login($akun);
      } else {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
      }

      return $this->redirect(route('impor-berhasil'));
    }

    if (! $akun) {
      Auth::logout();
      session()->invalidate();
      session()->regenerateToken();
      session()->flash('pesan-masuk', $pesan . ' Akun Anda tidak ada di database baru; masuk dengan akun admin dari database itu.');

      return $this->redirect($this->panel()->rute('login'));
    }

    Auth::login($akun);
    $this->toastNanti($pesan);

    return $this->redirect($this->panel()->rute('cadangan'));
  }

  private function validasiBerkas(): void
  {
    $this->validate([
      'berkas' => ['required', 'file', 'max:' . config('app.max_file_size')],
    ], [
      'berkas.required' => 'Pilih berkas .sql atau .sql.gz dulu.',
    ]);

    $nama = strtolower($this->berkas->getClientOriginalName());

    if (! str_ends_with($nama, '.sql') && ! str_ends_with($nama, '.sql.gz')) {
      $this->konfirmasiImpor = false;

      throw ValidationException::withMessages(['berkas' => 'Pilih berkas berakhiran .sql atau .sql.gz.']);
    }
  }

  public function render()
  {
    $layanan = new CadanganDatabase();

    return view('livewire.admin.portal.cadangan', [
      'namaDatabase' => $layanan->namaDatabase(),
      'ringkasan' => $layanan->ringkasan(),
      'bolehImpor' => CadanganDatabase::bolehImpor(),
      'lingkungan' => app()->environment(),
    ])->title('Cadangan database');
  }
}
