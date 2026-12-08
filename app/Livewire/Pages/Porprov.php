<?php

namespace App\Livewire\Pages;

use App\Models\Popup;
use App\Support\Gambar;
use App\Support\Porprov as DataPorprov;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman kontingen Kota Kendari di Porprov XV Sultra 2026: kartu Kota Kendari + klasemen kab/kota, lalu jadwal & hasil
 * pertandingan Kendari per hari (tanggal terbaru dulu). Saringan tersimpan di URL (bisa dibagikan): hari, cabor, kata kunci, peraih medali.
 * Tanpa pilihan hari: "Hari ini" selama acara bila ada pertandingan, selain itu semua hari.
 */
class Porprov extends Component
{
  #[Url(except: '')]
  public string $hari = '';

  #[Url(except: '')]
  public string $cabor = '';

  #[Url(except: '')]
  public string $cari = '';

  #[Url(except: false)]
  public bool $medali = false;

  /** Pencarian menjangkau semua hari, supaya mencari atlet tidak buntu di hari yang sedang dipilih. */
  public function updatedCari(): void
  {
    if (trim($this->cari) !== '') {
      $this->hari = 'semua';
    }
  }

  public function hapusSaringan(): void
  {
    $this->reset('cabor', 'cari', 'medali');
    $this->hari = 'semua';
  }

  public function render()
  {
    $sekarang = now(DataPorprov::TZ);
    $hariIni = $sekarang->toDateString();
    $jamKini = $sekarang->format('H.i');

    $venueCabor = [];
    $semua = collect(DataPorprov::jadwal())->map(function (array $j) use ($hariIni, $jamKini, &$venueCabor) {
      // Venue yang belum diisi di admin diisi venue cabor itu menurut daftar panitia (bisa di luar Kendari, mis. Muna).
      $dariDaftar = blank($j['venue']);
      $venue = $dariDaftar ? ($venueCabor[$j['cabor']] ??= (string) DataPorprov::venueCabor($j['cabor'])) : $j['venue'];

      return [
        ...$j,
        'venue'    => $venue ?: null,
        'peserta'  => self::singkatPeserta($j['atlet']),
        'kelompok' => self::jenisHasil($j['hasil']),
        // Belum ada hasil padahal tanggal (atau jam hari ini) sudah lewat.
        'menunggu' => ! $j['selesai'] && ($j['tanggal'] < $hariIni || ($j['tanggal'] === $hariIni && $j['waktu'] && $j['waktu'] < $jamKini)),
        'peta'     => $venue ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($venue . ($dariDaftar ? ', Sulawesi Tenggara' : ', Kendari')) : null,
      ];
    });

    $daftarCabor = $semua->pluck('cabor')->unique()->sort(fn ($a, $b) => strcoll($a, $b))->values();
    $cabor = $daftarCabor->contains($this->cabor) ? $this->cabor : '';
    $kata = preg_split('/\s+/', mb_strtolower(trim($this->cari)), -1, PREG_SPLIT_NO_EMPTY);

    $cocok = $semua->filter(function (array $j) use ($cabor, $kata) {
      if (($cabor && $j['cabor'] !== $cabor) || ($this->medali && ! $j['medali'])) {
        return false;
      }
      $teks = mb_strtolower(implode(' ', array_filter([$j['atlet'], $j['lawan'], $j['cabor'], $j['nomor'], $j['venue']])));

      return collect($kata)->every(fn ($k) => str_contains($teks, $k));
    });

    $daftarHari = $semua->groupBy('tanggal')->map(fn ($items, $t) => [
      'tanggal' => $t,
      'label'   => $t === $hariIni ? 'Hari ini' : Carbon::parse($t)->locale('id')->translatedFormat('D, j M'),
      'panjang' => ($t === $hariIni ? 'hari ini, ' : '') . Carbon::parse($t)->locale('id')->translatedFormat('l, j F'),
      'jumlah'  => $cocok->where('tanggal', $t)->count(),
    ])->values();

    $fase = DataPorprov::fase($sekarang);
    $hari = match (true) {
      $this->hari === 'semua' => 'semua',
      $daftarHari->contains('tanggal', $this->hari) => $this->hari,
      $this->hari === '' && $fase['fase'] === 'berlangsung' && $daftarHari->contains('tanggal', $hariIni) => $hariIni,
      default => 'semua',
    };

    $tampil = $hari === 'semua' ? $cocok : $cocok->where('tanggal', $hari);
    $grup = $tampil->groupBy('tanggal')->map(function ($items, $t) use ($semua, $hariIni) {
      $sehari = $semua->where('tanggal', $t);

      return [
        'tanggal' => $t,
        'label'   => $items->first()['tanggal_label'],
        'hariIni' => $t === $hariIni,
        'items'   => $items->values(),
        // Medali Kendari pada hari itu (seluruh pertandingan hari itu, bukan hanya yang tersaring).
        'medali'  => collect(array_keys(DataPorprov::MEDALI))->mapWithKeys(fn ($m) => [$m => $sehari->where('medali', $m)->count()])->filter(),
      ];
    })->values();

    // Ringkasan + klasemen untuk web: tanpa kab/kota lain bila admin menyembunyikannya.
    $ringkasan = DataPorprov::untukWeb();

    // Thumbnail saat tautan halaman ini dibagikan (WhatsApp dll.): poster popup beranda yang menautkan ke /porprov2026
    // (permintaan Kabid Kominfo), ikut berganti bila poster diganti di /admin/popup. Tanpa popup: logo Pemkot (layout).
    $popup = Popup::where('tautan', 'like', '%/porprov2026%')->latest('updated_at')->first();

    return view('livewire.pages.porprov', [
      'ringkasan'   => [...$ringkasan, 'caborKendari' => DataPorprov::caborKendari(), 'medaliTerbaru' => DataPorprov::medaliTerbaru()],
      'fase'        => $fase,
      'semua'       => $semua,
      'cocok'       => $cocok,
      'grup'        => $grup,
      'daftarHari'  => $daftarHari,
      'daftarCabor' => $daftarCabor,
      'hariAktif'   => $hari,
      'caborAktif'  => $cabor,
      'kata'        => trim($this->cari),
      'tersaring'   => $cabor !== '' || $kata !== [] || $this->medali,
      'venue'       => DataPorprov::VENUE,
    ])
      ->title('Kontingen Kota Kendari · Porprov XV Sultra 2026')
      ->layoutData([
        'description' => ($ringkasan['tampilKontingenLain'] ? 'Klasemen perolehan medali' : 'Perolehan medali') . ', jadwal & hasil pertandingan Kontingen Kota Kendari, serta venue tiap cabang olahraga Porprov XV Sulawesi Tenggara 2026.',
        'image'       => Gambar::pratinjauTautan($popup?->gambar),
      ]);
  }

  /** Diteruskan ke App\Support\Porprov (dipakai juga oleh jendela medali per cabor di beranda). */
  public static function singkatPeserta(string $atlet): string
  {
    return DataPorprov::singkatPeserta($atlet);
  }

  public static function jenisHasil(?string $hasil): ?string
  {
    return DataPorprov::jenisHasil($hasil);
  }
}
