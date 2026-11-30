<?php

namespace App\Livewire\Admin;

use App\Admin\Panel;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Dasar semua halaman panel admin. Hak akses diperiksa di setiap request Livewire (bukan hanya saat halaman dibuka),
 * karena request pembaruan komponen tidak melewati middleware rute: pengguna harus boleh masuk panelnya, dan bila
 * halaman membatasi peran ($peran), perannya harus ada di daftar itu.
 */
#[Layout('layouts.admin')]
abstract class Komponen extends Component
{
  /** Panel tempat halaman ini hidup (admin|ppid|ipkd|porprov). */
  protected string $kunciPanel = 'admin';

  /** Peran yang boleh membuka halaman ini; null = semua yang boleh masuk panel. */
  protected ?array $peran = null;

  public function booted(): void
  {
    $panel = $this->panel();
    app()->instance(Panel::class, $panel);

    $user = $this->pengguna();
    abort_unless($panel->bolehMasuk($user), 403);
    abort_unless($this->peran === null || in_array($user->role, $this->peran, true), 403);
  }

  public function panel(): Panel
  {
    return Panel::dari($this->kunciPanel);
  }

  protected function pengguna(): ?User
  {
    return Auth::user();
  }

  /** Notifikasi kecil di pojok layar (lihat layout admin). */
  protected function toast(string $pesan, string $jenis = 'sukses'): void
  {
    $this->dispatch('toast', pesan: $pesan, jenis: $jenis);
  }

  /** Toast yang muncul di halaman berikutnya, setelah redirect. */
  protected function toastNanti(string $pesan, string $jenis = 'sukses'): void
  {
    session()->flash('toast', ['pesan' => $pesan, 'jenis' => $jenis]);
  }
}
