<?php

namespace App\Livewire\Admin\Concerns;

use App\Support\BatasUnggah;
use Illuminate\Validation\Rule;

/**
 * Dokumen yang bisa diunggah atau berupa tautan (Arsip, Statistik), lihat <x-admin.berkas-atau-tautan>. Disimpan di satu
 * kolom `link`: path unggahan "dokumen/..." atau URL tautan (portal membukanya lewat App\Support\Tautan::dokumen).
 * Pakai bersama SimpanBerkas.
 */
trait BerkasAtauTautan
{
  /** 'unggah' atau 'tautan'. */
  public string $sumberBerkas = 'unggah';

  public string $tautan = '';

  public $berkasBaru = null;

  /** Path berkas unggahan yang sudah tersimpan ("dokumen/..."); null bila belum ada atau berupa tautan. */
  public ?string $berkasSekarang = null;

  /** Isi form dari kolom `link`; `bawaan` = pilihan untuk data tanpa berkas/tautan. */
  protected function isiBerkasAtauTautan(?string $link, string $bawaan): void
  {
    $link = trim((string) $link);
    $this->reset('berkasBaru');
    $this->berkasSekarang = str_starts_with($link, 'dokumen/') ? $link : null;
    $this->tautan = $this->berkasSekarang ? '' : $link;
    $this->sumberBerkas = match (true) {
      $this->berkasSekarang !== null => 'unggah',
      $link !== '' => 'tautan',
      default => $bawaan,
    };
  }

  /**
   * Aturan validasi sesuai pilihan: tautan wajib URL, atau berkas wajib bila belum ada unggahan tersimpan. `ekstensi`
   * = daftar ekstensi yang boleh (mis. "pdf,zip,rar"); CSV juga diterima bila isinya terbaca text/plain.
   */
  protected function aturanBerkasAtauTautan(string $ekstensi): array
  {
    $mimes = $ekstensi . (in_array('csv', explode(',', $ekstensi), true) ? ',txt' : '');

    return [
      'sumberBerkas' => ['required', Rule::in(['unggah', 'tautan'])],
      'tautan' => $this->sumberBerkas === 'tautan' ? ['required', 'url', 'max:255'] : ['nullable'],
      'berkasBaru' => $this->sumberBerkas === 'unggah'
        ? [$this->berkasSekarang ? 'nullable' : 'required', 'file', "extensions:{$ekstensi}", "mimes:{$mimes}", 'max:' . BatasUnggah::berkasKb()]
        : ['nullable'],
    ];
  }

  /** Nilai kolom `link`: tautan, berkas baru yang diunggah ke `folder` (di bawah "dokumen/"), atau berkas tersimpan. */
  protected function linkAkhir(string $folder): ?string
  {
    if ($this->sumberBerkas === 'tautan') {
      return trim($this->tautan);
    }

    return $this->berkasBaru ? $this->simpanDokumen($this->berkasBaru, $folder) : $this->berkasSekarang;
  }
}
