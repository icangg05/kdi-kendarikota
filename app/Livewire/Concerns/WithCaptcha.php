<?php

namespace App\Livewire\Concerns;

use App\Support\Captcha;

/**
 * Captcha gambar yang dibuat & dicek di server (App\Support\Captcha). Kode hanya ada di session; browser menerima gambar
 * PNG lewat URL berversi, sehingga kode tidak pernah ikut di HTML, snapshot Livewire, atau JS.
 */
trait WithCaptcha
{
  public string $captcha = '';

  /** Dinaikkan setiap kode baru agar URL gambar berubah & dimuat ulang. */
  public int $versiCaptcha = 0;

  public function muatUlangCaptcha(): void
  {
    Captcha::buat(static::class);
    $this->captcha = '';
    $this->versiCaptcha++;
  }

  protected function gambarCaptcha(): string
  {
    return Captcha::url(static::class, $this->versiCaptcha);
  }

  /** Cocokkan isian (tidak peka huruf besar/kecil). Kode selalu diganti setelah dicek. */
  protected function captchaCocok(): bool
  {
    $cocok = Captcha::cocok(static::class, $this->captcha);
    $this->captcha = '';
    $this->versiCaptcha++;

    return $cocok;
  }
}
