<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithPublicPagination;
use App\Models\Arsip;
use App\Models\Download;
use App\Models\Perda;
use App\Support\Menu;
use App\Support\Samaran;
use App\Support\Tautan;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman dokumen dalam dunia beranda: Arsip, Peraturan Daerah, Statistik. Tiap jenis menormalkan barisnya ke satu
 * bentuk (ubin, judul, tautan, meta, grup) untuk daftar bersama di view. Pencarian per kata di server, tersimpan di URL.
 *
 * - Arsip: urut tanggal penetapan (bila ada) atau unggah, dikelompokkan per tahun, bisa disaring per sumber.
 * - Peraturan Daerah: urut tahun lalu nomor, per tahun; perda tanpa naskah menaut ke JDIH Kota Kendari.
 * - Statistik: urut tahun edisi dari judul; penghitung unduhan (1x per dokumen per pengunjung tiap 10 menit).
 * Teks dirapikan saat tampil (spasi, kata tugas, perda ganda); isi database tidak diubah.
 */
class TabelInformasi extends Component
{
  use WithPublicPagination;

  public const JDIH = 'https://jdih.kendarikota.go.id/id/dokumen/peraturan';
  public const BPK_PERDA = 'https://peraturan.bpk.go.id/Search?keywords=peraturan+daerah+kota+kendari';

  private const JENIS = [
    'arsip' => [
      'judul'       => 'Arsip',
      'aksen'       => 'Dokumen',
      'satuan'      => 'dokumen',
      'href'        => '/arsip',
      'placeholder' => 'Cari judul atau perangkat daerah',
      'cari'        => ['judul', 'sumber'],
      'perHalaman'  => 15,
    ],
    'peraturan-daerah' => [
      'judul'       => 'Peraturan',
      'aksen'       => 'Daerah',
      'satuan'      => 'perda',
      'href'        => '/peraturan-daerah',
      'placeholder' => 'Cari nomor, tahun, atau judul perda',
      'cari'        => ['no_perda', 'tentang'],
      'perHalaman'  => 50,
    ],
    'statistik' => [
      'judul'       => 'Statistik',
      'aksen'       => 'Kota Kendari',
      'satuan'      => 'publikasi',
      'href'        => '/statistik',
      'placeholder' => 'Cari judul atau tahun',
      'cari'        => ['judul', 'deskripsi'],
      'perHalaman'  => 15,
      'hitung'      => true,
    ],
  ];

  /** Sumber Arsip yang sama (BPKAD berganti nama menjadi BKAD) ditampilkan sebagai satu chip. */
  private const GABUNG_SUMBER = [
    'BKAD/BPKAD Kota Kendari' => ['BKAD Kota Kendari', 'BPKAD Kota Kendari'],
  ];

  /** Kata yang tidak membantu pencarian perda ("perda 16" mencari "16"), dan singkatan yang lazim dicari. */
  private const KATA_ABAIKAN = ['perda', 'peraturan', 'nomor', 'no', 'no.', 'tahun', 'thn'];
  private const SINONIM = ['kda' => 'dalam angka'];

  #[Locked]
  public string $jenis;

  #[Url(as: 'cari', except: '')]
  public string $cari = '';

  #[Url(except: '')]
  public string $sumber = '';

  public function mount(string $jenis): void
  {
    abort_unless(isset(self::JENIS[$jenis]), 404);
    $this->jenis = $jenis;
  }

  public function updatedCari(): void
  {
    $this->resetPage();
  }

  public function updatedSumber(): void
  {
    $this->resetPage();
  }

  public function hapusSaringan(): void
  {
    $this->reset('cari', 'sumber');
    $this->resetPage();
  }

  /**
   * Penghitung unduhan Statistik: 1 hitungan per dokumen per pengunjung tiap 10 menit (cookie), seperti sebelumnya.
   * Dokumen dikenali lewat kode samaran (App\Support\Samaran), bukan ID database, supaya ID tidak tercetak di HTML.
   */
  public function hitungUnduhan(string $kode): void
  {
    $id = Samaran::id($kode, Download::class);
    if (! $id || empty(self::JENIS[$this->jenis]['hitung'])) {
      return;
    }

    $kunci = 'diunduh_' . $kode;
    if (Cookie::get($kunci)) {
      return;
    }

    if (Download::whereKey($id)->whereNotNull('link')->increment('download')) {
      Cookie::queue($kunci, true, 10);
    }
  }

  /** Tautan dokumen yang bisa dibuka (dipertahankan untuk pemanggil lama). */
  public static function tautan(?string $link): ?string
  {
    return Tautan::dokumen($link);
  }

  public function render()
  {
    $konfig = self::JENIS[$this->jenis];
    $kata = $this->kataKunci();
    $daftarSumber = collect();
    $sumberAktif = null;

    if ($this->jenis === 'arsip') {
      $daftarSumber = $this->daftarSumber($kata);
      $sumberAktif = $daftarSumber->has($this->sumber) ? $this->sumber : null;
      $hasil = Arsip::query()
        ->tap(fn ($q) => $this->saring($q, $konfig['cari'], $kata))
        ->when($sumberAktif, fn ($q) => $q->whereIn('sumber', self::GABUNG_SUMBER[$sumberAktif] ?? [$sumberAktif]))
        ->orderByRaw('COALESCE(penetapan, `release`) DESC')
        ->orderByDesc('id')
        ->paginate($konfig['perHalaman']);
      $hasil->setCollection($hasil->getCollection()->map(fn (Arsip $a) => $this->barisArsip($a)));
    } else {
      $semua = ($this->jenis === 'peraturan-daerah' ? Perda::query() : Download::query())
        ->tap(fn ($q) => $this->saring($q, $konfig['cari'], $kata))
        ->get();
      $baris = $this->jenis === 'peraturan-daerah' ? $this->barisPerda($semua) : $this->barisStatistik($semua);
      $halaman = $this->getPage();
      $hasil = new LengthAwarePaginator($baris->forPage($halaman, $konfig['perHalaman'])->values(), $baris->count(), $konfig['perHalaman'], $halaman);
    }

    $deskripsi = Menu::deskripsi($konfig['href']);

    return view('livewire.pages.tabel-informasi', [
      'konfig'       => $konfig,
      'hasil'        => $hasil,
      // Statistik diurutkan per edisi tanpa judul grup; Arsip & Perda per tahun.
      'grup'         => $this->jenis === 'statistik' ? collect(['' => $hasil->getCollection()]) : $hasil->getCollection()->groupBy('grup'),
      'daftarSumber' => $daftarSumber,
      'sumberAktif'  => $sumberAktif,
      'kata'         => trim($this->cari),
      'deskripsi'    => $deskripsi,
      'menu'         => collect(['arsip', 'peraturan-daerah', 'statistik'])->map(fn ($k) => ['title' => config("menu.tunggal.$k.label"), 'href' => config("menu.tunggal.$k.url")])->all(),
      'tanpaNaskah'  => $this->jenis === 'peraturan-daerah' ? Perda::query()->where(fn ($q) => $q->whereNull('link')->orWhere('link', ''))->count() : 0,
    ])->title(config('menu.tunggal.' . $this->jenis . '.label'))->layoutData(['description' => $deskripsi]);
  }

  /** @return array<int, string> kata kunci (huruf kecil), tanpa kata yang diabaikan, dengan sinonim. */
  private function kataKunci(): array
  {
    $kata = preg_split('/\s+/', mb_strtolower(trim($this->cari)), -1, PREG_SPLIT_NO_EMPTY);

    if ($this->jenis === 'peraturan-daerah') {
      $kata = array_values(array_diff($kata, self::KATA_ABAIKAN));
    }

    return array_map(fn ($k) => self::SINONIM[$k] ?? $k, $kata);
  }

  /** Tiap kata harus ada di salah satu kolom pencarian. */
  private function saring(Builder $q, array $kolom, array $kata): void
  {
    foreach ($kata as $k) {
      $pola = '%' . addcslashes($k, '%_\\') . '%';
      $q->where(function ($w) use ($kolom, $pola) {
        foreach ($kolom as $c) {
          $w->orWhere($c, 'like', $pola);
        }
      });
    }
  }

  /** Sumber Arsip dengan jumlahnya (ikut pencarian); BPKAD & BKAD digabung. */
  private function daftarSumber(array $kata): Collection
  {
    $label = fn (string $nama) => collect(self::GABUNG_SUMBER)->search(fn ($anggota) => in_array($nama, $anggota, true)) ?: $nama;

    return Arsip::query()
      ->tap(fn ($q) => $this->saring($q, self::JENIS['arsip']['cari'], $kata))
      ->selectRaw('sumber, COUNT(*) AS jumlah')->groupBy('sumber')
      ->pluck('jumlah', 'sumber')
      ->reduce(function (Collection $c, $n, $nama) use ($label) {
        $kunci = $label(trim($nama));

        return $c->put($kunci, ($c[$kunci] ?? 0) + $n);
      }, collect())
      ->sortDesc();
  }

  private function barisArsip(Arsip $a): array
  {
    $tanggal = $a->penetapan ?: $a->release;
    $tautan = Tautan::dokumen($a->link);
    $t = $tanggal ? Carbon::parse($tanggal)->locale('id') : null;

    return [
      'id'      => $a->id,
      'kode'    => Samaran::kode($a->id, Arsip::class),
      'judul'   => Teks::judul($a->judul),
      'tautan'  => $tautan,
      'jenis'   => $tautan ? Tautan::jenis($tautan) : null,
      'tanggal' => $t,
      'ubin'    => $t ? ['atas' => $t->translatedFormat('M'), 'angka' => $t->format('j'), 'bawah' => $t->format('Y')] : null,
      'meta'    => array_filter([
        ['building-2', Teks::judul($a->sumber)],
        $t ? ['calendar-days', ($a->penetapan ? 'Ditetapkan ' : 'Diunggah ') . $t->translatedFormat('j F Y')] : null,
      ]),
      'grup'    => $t ? $t->format('Y') : 'Tanpa tanggal',
    ];
  }

  private function barisPerda(Collection $semua): Collection
  {
    return $semua
      ->map(function (Perda $p) {
        preg_match('/(\d+)\D+(\d{4})/', (string) $p->no_perda, $m);
        $tautan = Tautan::dokumen($p->link);
        $nomor = isset($m[1]) ? (int) $m[1] : null;
        $tahun = isset($m[2]) ? (int) $m[2] : null;

        return [
          'id'      => $p->id,
          'kode'    => Samaran::kode($p->id, Perda::class),
          'judul'   => Teks::judulResmi($p->tentang),
          'tautan'  => $tautan,
          'jenis'   => $tautan ? Tautan::jenis($tautan) : null,
          'nomor'   => $nomor,
          'tahun'   => $tahun,
          'ubin'    => $nomor && $tahun ? ['atas' => 'No.', 'angka' => (string) $nomor, 'bawah' => (string) $tahun] : null,
          'meta'    => [['scale', $nomor && $tahun ? "Peraturan Daerah Kota Kendari Nomor $nomor Tahun $tahun" : Teks::judul($p->no_perda)]],
          'grup'    => $tahun ? (string) $tahun : 'Tanpa tahun',
          // Perda yang tercatat dua kali (nomor, tahun, dan judul sama) cukup tampil sekali.
          'kunci'   => mb_strtolower($nomor . '|' . $tahun . '|' . Teks::judulResmi($p->tentang)),
        ];
      })
      ->sortBy([['tahun', 'desc'], ['nomor', 'desc'], ['id', 'desc']])
      ->unique('kunci')
      ->values();
  }

  private function barisStatistik(Collection $semua): Collection
  {
    return $semua
      ->map(function (Download $d) {
        preg_match_all('/\b(19|20)\d{2}\b/', (string) $d->judul, $m);
        $tahun = $m[0] ? (int) end($m[0]) : null;
        $tautan = Tautan::dokumen($d->link);
        $judul = Teks::judul($d->judul);
        $polos = fn ($s) => preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $s));
        // Keterangan hanya bila menambah informasi (banyak yang mengulang judul, mis. "2010 - 2013").
        $keterangan = Teks::judul($d->deskripsi);
        $tambahan = $keterangan !== '' && ! str_contains($polos($judul), $polos($keterangan)) ? $keterangan : null;

        return [
          'id'      => $d->id,
          'kode'    => Samaran::kode($d->id, Download::class),
          'judul'   => $judul,
          'tautan'  => $tautan,
          'jenis'   => $tautan ? Tautan::jenis($tautan) : null,
          'tahun'   => $tahun,
          'ubin'    => $tahun ? ['atas' => 'Tahun', 'angka' => (string) $tahun, 'bawah' => null] : null,
          'meta'    => array_filter([
            $tambahan ? ['file-text', $tambahan] : null,
            ['download', number_format((int) $d->download, 0, ',', '.') . '× diunduh'],
          ]),
          'grup'    => '',
        ];
      })
      ->sortBy([['tahun', 'desc'], ['id', 'desc']])
      ->values();
  }
}
