<?php

namespace App\Livewire\Admin\Concerns;

use App\Support\KompresGambar;
use App\Support\NamaBerkas;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Upload berkas panel admin ke disk "public". Gambar JPEG/PNG/WebP dikompres ke WebP (KompresGambar), berkas lain
 * disimpan apa adanya. Nama berkas: nama asli + "_" + unix timestamp (NamaBerkas::dariAsli), kecuali $acak.
 *
 * Setiap simpan diperiksa (pastikanTersimpan): disk "public" tidak melempar galat saat gagal menulis ('throw' => false),
 * dan TemporaryUploadedFile::storeAs maupun KompresGambar tetap mengembalikan path walau penulisan gagal (mis. folder
 * milik root). Tanpa pemeriksaan itu data tersimpan dengan berkas yang tidak pernah ada, tanpa pesan apa pun.
 */
trait SimpanBerkas
{
  use WithFileUploads;

  /** $acak: nama acak penuh untuk berkas yang tidak boleh bisa ditebak lewat URL (foto KTP). */
  protected function simpanGambar(TemporaryUploadedFile $berkas, string $folder, bool $acak = false): string
  {
    $disk = Storage::disk('public');
    $nama = fn (string $ekstensi) => $acak ? NamaBerkas::acak($ekstensi) : NamaBerkas::dariAsli($berkas->getClientOriginalName(), $ekstensi, $disk, $folder);

    return $this->pastikanTersimpan(
      KompresGambar::simpanWebp($berkas, $disk, $folder, nama: $nama('webp'))
        ?? $berkas->storeAs($folder, $nama($berkas->guessExtension() ?: $berkas->getClientOriginalExtension()), 'public'),
      $berkas,
      $folder,
    );
  }

  /** Simpan berkas apa adanya (tanpa kompres). $tanda: penanda di nama berkas, mis. "HD" untuk bingkai twibbon asli. */
  protected function simpanDokumen(TemporaryUploadedFile $berkas, string $folder, ?string $tanda = null): string
  {
    $nama = NamaBerkas::dariAsli($berkas->getClientOriginalName(), $berkas->getClientOriginalExtension(), Storage::disk('public'), $folder, $tanda);

    return $this->pastikanTersimpan($berkas->storeAs($folder, $nama, 'public'), $berkas, $folder);
  }

  /**
   * Path hanya dikembalikan bila berkasnya benar-benar ada di disk. Bila tidak: catat di log untuk pengelola server, lalu
   * hentikan simpan dengan pesan di isian unggahnya (properti yang memegang $berkas), sehingga data tidak tersimpan.
   */
  private function pastikanTersimpan(string|false|null $path, TemporaryUploadedFile $berkas, string $folder): string
  {
    if (filled($path) && Storage::disk('public')->exists($path)) {
      return $path;
    }

    $tujuan = Storage::disk('public')->path($folder);
    report(new \RuntimeException("Unggahan \"{$berkas->getClientOriginalName()}\" gagal ditulis ke {$tujuan}; periksa pemilik/izin folder (harus bisa ditulis pengguna web server)."));
    $kunci = collect(get_object_vars($this))->search(fn ($nilai) => $nilai === $berkas) ?: 'berkas';

    throw ValidationException::withMessages([
      $kunci => "Berkas gagal disimpan di server (folder “{$folder}” tidak bisa ditulis). Data belum disimpan; hubungi pengelola server.",
    ]);
  }

  /** Path gambar setelah form disimpan: unggahan baru, dikosongkan, atau tetap yang lama. */
  protected function gambarAkhir(?string $lama, ?TemporaryUploadedFile $baru, bool $kosongkan, string $folder): ?string
  {
    return match (true) {
      $baru !== null => $this->simpanGambar($baru, $folder),
      $kosongkan => null,
      default => $lama,
    };
  }

  /** URL publik berkas di disk "public", atau null. */
  protected function urlBerkas(?string $path): ?string
  {
    return filled($path) ? Storage::disk('public')->url($path) : null;
  }
}
