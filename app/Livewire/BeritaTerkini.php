<?php

namespace App\Livewire;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Lazy;
use Livewire\Component;

/**
 * "Kendari Kini": 5 berita terbaru dari portal WordPress berita.kendarikota.go.id.
 * Diambil di server (cache 5 menit). Jika portal berita gagal dihubungi, dipakai
 * salinan terakhir yang berhasil; jika belum pernah berhasil, tampil pesan + tombol muat ulang.
 */
#[Lazy]
class BeritaTerkini extends Component
{
  public const SUMBER   = 'https://berita.kendarikota.go.id/wp-json/wp/v2/posts';

  // URL ditulis utuh (koma tidak di-encode): portal berita meng-cache respons per query string,
  // dan versi "%2C" sempat basi (gambar null). Ukuran medium (240px) dan medium_large (768px) dipakai
  // untuk srcset, supaya ponsel tidak mengunduh poster ukuran penuh (±230 KB per berita).
  private const URL_TERBARU = self::SUMBER . '?per_page=5&_fields=id,title,date,link,featured_media,better_featured_image.source_url,better_featured_image.media_details.sizes.medium_large.source_url,better_featured_image.media_details.sizes.medium.source_url';
  private const KUNCI    = 'berita_terkini';
  private const CADANGAN = 'berita_terkini_cadangan';

  public function muatUlang(): void
  {
    Cache::forget(self::KUNCI);
  }

  public function placeholder()
  {
    return view('livewire.berita-terkini', ['berita' => null, 'memuat' => true]);
  }

  public function render()
  {
    $berita = Cache::get(self::KUNCI) ?? rescue(function () {
      $posts = Http::timeout(6)->acceptJson()->get(self::URL_TERBARU)->throw()->json();

      $hasil = collect($posts)->map(fn (array $post) => [
        'judul'   => html_entity_decode(strip_tags($post['title']['rendered'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'tanggal' => Carbon::parse($post['date'])->locale('id')->translatedFormat('d F Y'),
        'waktu'   => Carbon::parse($post['date'])->toIso8601String(),
        'link'    => $post['link'],
        'gambar'  => data_get($post, 'better_featured_image.media_details.sizes.medium_large.source_url')
          ?? data_get($post, 'better_featured_image.source_url'),
        'srcset'  => self::srcset(data_get($post, 'better_featured_image.media_details.sizes', [])),
      ])->all();

      Cache::put(self::KUNCI, $hasil, now()->addMinutes(5));
      Cache::forever(self::CADANGAN, $hasil);

      return $hasil;
    }, fn () => Cache::get(self::CADANGAN));

    // Waktu relatif ("2 jam yang lalu") dihitung tiap render, bukan disimpan di cache, supaya tidak basi.
    // Salinan cache lama yang belum punya 'waktu' tetap tampil dengan tanggal biasa.
    $berita = $berita ? array_map(fn (array $item) => $item + [
      'relatif' => isset($item['waktu'])
        ? Carbon::parse($item['waktu'])->locale('id')->diffForHumans()
        : $item['tanggal'],
    ], $berita) : $berita;

    return view('livewire.berita-terkini', ['berita' => $berita, 'memuat' => false]);
  }

  /** "url-240 240w, url-768 768w" dari ukuran gambar WordPress yang tersedia; null bila tidak ada. */
  private static function srcset(array $ukuran): ?string
  {
    $daftar = collect(['medium' => 240, 'medium_large' => 768])
      ->filter(fn (int $lebar, string $nama) => filled(data_get($ukuran, "$nama.source_url")))
      ->map(fn (int $lebar, string $nama) => data_get($ukuran, "$nama.source_url") . " {$lebar}w");

    return $daftar->isNotEmpty() ? $daftar->implode(', ') : null;
  }
}
