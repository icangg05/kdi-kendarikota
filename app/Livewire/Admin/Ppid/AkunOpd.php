<?php

namespace App\Livewire\Admin\Ppid;

use App\Livewire\Admin\Concerns\AturUlangSandi;
use App\Livewire\Admin\HalamanDaftar;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;

/**
 * Akun OPD (peran admin-opd) yang mengunggah dokumen informasi publik di panel PPID. Khusus admin PPID: buat, ubah,
 * atur ulang kata sandi ke SANDI_BAWAAN, dan hapus. Admin Diskominfo tidak mengelola akun OPD. Jumlah dokumen bisa
 * diklik untuk membuka daftar dokumen OPD itu (terbaru dulu, 25 per halaman) beserta tautan berkasnya.
 */
class AkunOpd extends HalamanDaftar
{
  use AturUlangSandi;

  protected string $kunciPanel = 'ppid';

  protected ?array $peran = ['admin-ppid'];

  protected string $labelData = 'akun OPD';

  public const DOKUMEN_PER_HALAMAN = 25;

  /** Nama paginator daftar dokumen di modal (terpisah dari halaman tabel akun). */
  public const HALAMAN_DOKUMEN = 'halamanDokumen';

  public string $name = '';

  public string $email = '';

  public string $password = '';

  /** Akun OPD yang daftar dokumennya sedang dibuka di modal. */
  #[Locked]
  public ?int $lihatId = null;

  protected function query(): Builder
  {
    return User::query()->where('role', 'admin-opd');
  }

  protected function kolomCari(): array
  {
    return ['name', 'email'];
  }

  protected function kolomUrut(): array
  {
    return ['nama' => 'name', 'email' => 'email'];
  }

  protected function urutanBawaan(Builder $query): void
  {
    $query->orderBy('name');
  }

  protected function tampilan(): string
  {
    return 'livewire.admin.ppid.akun-opd';
  }

  protected function judul(): string
  {
    return 'Akun OPD';
  }

  public function tambah(): void
  {
    $this->reset('name', 'email', 'password');
    $this->bukaForm();
  }

  public function ubah(int $id): void
  {
    $data = $this->query()->findOrFail($id);
    $this->name = (string) $data->name;
    $this->email = (string) $data->email;
    $this->password = '';
    $this->bukaForm($data->id);
  }

  public function simpan(): void
  {
    $this->validate([
      'name' => ['required', 'string', 'max:255'],
      'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->ubahId)],
      'password' => [$this->ubahId ? 'nullable' : 'required', 'string', Password::min(6), 'max:255'],
    ], [], ['name' => 'nama OPD', 'password' => 'kata sandi']);

    $data = $this->ubahId ? $this->query()->findOrFail($this->ubahId) : new User(['role' => 'admin-opd']);
    $data->fill(['name' => $this->name, 'email' => $this->email]);

    if (filled($this->password)) {
      $data->password = Hash::make($this->password);
    }

    $data->save();
    $this->tutup();
    $this->toast($this->ubahId ? 'Akun OPD diperbarui.' : 'Akun OPD dibuat. Bagikan email dan kata sandinya ke OPD terkait.');
  }

  public function lihatDokumen(int $id): void
  {
    $this->lihatId = $this->query()->findOrFail($id)->getKey();
    $this->resetPage(self::HALAMAN_DOKUMEN);
  }

  public function tutupDokumen(): void
  {
    $this->lihatId = null;
    unset($this->paginators[self::HALAMAN_DOKUMEN]);
  }

  /**
   * Dokumen OPD di modal, terbaru dulu. Nomor halaman dibaca langsung dari $paginators dan diberikan ke paginate()
   * supaya tidak didaftarkan ke URL (modalnya sendiri juga tidak tercatat di URL). Bila dokumen berkurang sehingga
   * halaman itu kosong, pindah ke halaman terakhir.
   */
  private function dokumenOpd(User $opd): LengthAwarePaginator
  {
    $ambil = fn (int $halaman) => $opd->dokumen_ppid()->orderByDesc('tanggal_publish')->orderByDesc('id')
      ->paginate(self::DOKUMEN_PER_HALAMAN, ['*'], self::HALAMAN_DOKUMEN, $halaman);

    $halaman = max(1, (int) ($this->paginators[self::HALAMAN_DOKUMEN] ?? 1));
    $hasil = $ambil($halaman);

    if ($hasil->isEmpty() && $halaman > 1) {
      $this->paginators[self::HALAMAN_DOKUMEN] = $hasil->lastPage();
      $hasil = $ambil($hasil->lastPage());
    }

    return $hasil;
  }

  protected function dataTampilan(): array
  {
    return [
      'lihat' => $lihat = $this->lihatId ? $this->query()->find($this->lihatId) : null,
      'dokumenLihat' => $lihat ? $this->dokumenOpd($lihat) : null,
      'jumlahDokumen' => \App\Models\DokumenPPID::query()->whereNotNull('users_id')->selectRaw('users_id, count(*) as n')->groupBy('users_id')->pluck('n', 'users_id'),
      'aturUlangData' => $this->akunAturUlang(),
    ];
  }
}
