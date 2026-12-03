<?php

namespace App\Livewire\Admin;

use App\Admin\Panel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Login panel admin ({panel}/login): ilustrasi khas panel di belakang, judul beraksen, kartu form. Tiga kali salah
 * sandi (per email dan IP, dalam 10 menit) mengunci login 60 detik. Akun yang perannya tidak boleh masuk panel ini
 * ditolak di sini, bukan dibiarkan masuk lalu mendapat 403. Sudah login: langsung ke dasbor panel ini, atau ke dasbor
 * panelnya sendiri bila membuka login panel lain.
 */
#[Layout('layouts.admin-masuk')]
class Masuk extends Component
{
  private const MAKS_SALAH = 3;

  private const LAMA_KUNCI = 60;

  #[Locked]
  public string $panel = 'admin';

  public string $email = '';

  public string $password = '';

  public bool $ingat = false;

  public function mount(string $panel)
  {
    $this->panel = Panel::dari($panel)->kunci;
    $user = Auth::user();

    if (Panel::dari($this->panel)->bolehMasuk($user)) {
      return $this->redirect(Panel::dari($this->panel)->rute('dasbor'));
    }

    if ($user && ($tujuan = Panel::arahkanKePanelSendiri($user))) {
      return $this->redirect($tujuan);
    }
  }

  public function masuk()
  {
    $panel = Panel::dari($this->panel);

    $this->validate([
      'email' => ['required', 'email'],
      'password' => ['required', 'string'],
    ], [
      'email.required' => 'Tulis alamat email Anda.',
      'email.email' => 'Periksa lagi penulisan alamat email ini.',
      'password.required' => 'Tulis kata sandi Anda.',
    ]);

    $kunci = $this->kunciBatas();

    if (RateLimiter::tooManyAttempts("$kunci:kunci", 1)) {
      $this->reset('password');

      return null;
    }

    if (! Auth::validate(['email' => $this->email, 'password' => $this->password])) {
      $this->reset('password');
      $salah = RateLimiter::hit($kunci, 10 * 60);

      if ($salah >= self::MAKS_SALAH) {
        RateLimiter::clear($kunci);
        RateLimiter::hit("$kunci:kunci", self::LAMA_KUNCI);

        return null;
      }

      throw ValidationException::withMessages([
        'email' => 'Email atau kata sandi tidak cocok. Sisa ' . (self::MAKS_SALAH - $salah) . ' kali percobaan sebelum login dikunci 1 menit.',
      ]);
    }

    $user = Auth::getProvider()->retrieveByCredentials(['email' => $this->email]);

    if (! $panel->bolehMasuk($user)) {
      $this->reset('password');

      throw ValidationException::withMessages([
        'email' => "Akun ini tidak punya akses ke {$panel->nama}. Masuk lewat panel yang sesuai dengan akun Anda.",
      ]);
    }

    RateLimiter::clear($kunci);
    Auth::login($user, $this->ingat);
    session()->regenerate();

    return $this->redirectIntended($panel->rute('dasbor'));
  }

  private function kunciBatas(): string
  {
    return 'masuk-admin:' . Str::lower(trim($this->email)) . '|' . request()->ip();
  }

  public function render()
  {
    $panel = Panel::dari($this->panel);
    $kunci = $this->kunciBatas() . ':kunci';

    return view('livewire.admin.masuk', [
      'p' => $panel,
      'sisaKunci' => RateLimiter::tooManyAttempts($kunci, 1) ? max(1, RateLimiter::availableIn($kunci)) : 0,
    ])->title("Masuk - {$panel->nama} Kendari");
  }
}
