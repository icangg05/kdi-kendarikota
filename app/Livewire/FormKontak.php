<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithBatasPercobaan;
use App\Livewire\Concerns\WithCaptcha;
use App\Models\PesanKontak;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Form kontak di dasar beranda. Pesan disimpan dan dibaca admin di /admin/pesan. Subjek dipilih dari PesanKontak::SUBJEK
 * (pilihan bersaringan), atau "Lainnya" lalu ditulis sendiri di `subjekLain`; yang disimpan teks subjeknya.
 * Perlindungan: captcha gambar (kode di session, dibuat saat gambarnya dimuat), batas kirim per sesi/IP, dan isian
 * jebakan tersembunyi `situs` bagi bot.
 */
class FormKontak extends Component
{
  use WithBatasPercobaan, WithCaptcha;

  /** Pengiriman per sesi tiap 10 menit (per IP enam kalinya, lihat WithBatasPercobaan). */
  private const BATAS_KIRIM = 3;

  public string $nama = '';

  public string $email = '';

  public string $telepon = '';

  /** Kunci PesanKontak::SUBJEK atau PesanKontak::LAINNYA. */
  public string $subjek = '';

  /** Subjek yang ditulis sendiri saat memilih "Lainnya". */
  public string $subjekLain = '';

  public string $pesan = '';

  /** Isian jebakan: tersembunyi bagi manusia, sering diisi bot. */
  public string $situs = '';

  public bool $terkirim = false;

  public function kirim(): void
  {
    foreach (['nama', 'email', 'telepon', 'subjek', 'subjekLain', 'pesan'] as $isian) {
      $this->{$isian} = trim($this->{$isian});
    }

    $data = $this->validate([
      'nama' => 'required|string|max:100',
      'email' => 'required|email:rfc|max:150',
      'telepon' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]{6,30}$/'],
      'subjek' => ['required', Rule::in([...array_keys(PesanKontak::SUBJEK), PesanKontak::LAINNYA])],
      'subjekLain' => [Rule::requiredIf($this->subjek === PesanKontak::LAINNYA), 'nullable', 'string', 'max:150'],
      'pesan' => 'required|string|min:10|max:3000',
      'captcha' => 'required|string',
    ], [
      'telepon.regex' => 'Nomor telepon hanya berisi angka, spasi, +, -, atau tanda kurung.',
      'subjek.required' => 'Pilih subjek pesan.',
      'subjek.in' => 'Pilih subjek dari daftar.',
      'subjekLain.required' => 'Tuliskan subjek pesan Anda.',
    ], ['nama' => 'nama', 'email' => 'email', 'telepon' => 'nomor telepon', 'subjek' => 'subjek', 'subjekLain' => 'subjek', 'pesan' => 'pesan', 'captcha' => 'kode']);

    if ($tunggu = $this->lewatiBatas('kontak', self::BATAS_KIRIM, self::BATAS_KIRIM * 6, 600)) {
      $this->addError('captcha', 'Terlalu banyak pengiriman. Coba lagi dalam ' . ceil($tunggu / 60) . ' menit.');

      return;
    }

    if (! $this->captchaCocok()) {
      $this->addError('captcha', 'Kode salah, silakan coba lagi.');

      return;
    }

    // Bot yang mengisi isian jebakan mendapat tampilan "terkirim", tetapi pesannya tidak disimpan.
    if ($this->situs === '') {
      unset($data['captcha'], $data['subjekLain']);
      $subjek = $this->subjek === PesanKontak::LAINNYA ? $this->subjekLain : PesanKontak::SUBJEK[$this->subjek];
      PesanKontak::create([...$data, 'subjek' => $subjek, 'telepon' => $data['telepon'] ?: null]);
    }

    $this->resetExcept('versiCaptcha');
    $this->resetValidation();
    $this->terkirim = true;
  }

  public function kirimLagi(): void
  {
    $this->terkirim = false;
  }

  public function render()
  {
    return view('livewire.form-kontak', ['gambarCaptcha' => $this->gambarCaptcha()]);
  }
}
