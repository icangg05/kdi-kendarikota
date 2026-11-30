<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Locked;

/**
 * Atur ulang kata sandi akun ke SANDI_BAWAAN dengan konfirmasi (dialog: x-admin.atur-ulang-sandi). Untuk halaman daftar
 * akun turunan HalamanDaftar: akun dicari lewat query() halaman itu, jadi batas peran halaman ikut berlaku (admin kota
 * hanya akun admin panel lain, admin PPID hanya akun OPD). Sesi "Ingat saya" akun itu ikut berakhir.
 */
trait AturUlangSandi
{
  /** Kata sandi akun baru dan hasil atur ulang; pemilik akun menggantinya lewat Profil saya. */
  public const SANDI_BAWAAN = 'password123';

  #[Locked]
  public ?int $aturUlangId = null;

  public function konfirmasiAturUlang(int $id): void
  {
    $this->aturUlangId = $this->query()->findOrFail($id)->getKey();
  }

  public function batalAturUlang(): void
  {
    $this->aturUlangId = null;
  }

  public function aturUlang(): void
  {
    abort_unless($this->aturUlangId, 403);

    $akun = $this->query()->findOrFail($this->aturUlangId);
    $akun->password = Hash::make(self::SANDI_BAWAAN);
    $akun->setRememberToken(null);
    $akun->save();

    $this->aturUlangId = null;
    $this->toast("Kata sandi {$akun->name} sekarang " . self::SANDI_BAWAAN . '.');
  }

  protected function akunAturUlang(): ?User
  {
    return $this->aturUlangId ? $this->query()->find($this->aturUlangId) : null;
  }
}
