<?php

namespace App\Support;

use App\Models\Pengaturan;
use App\Models\PorprovJadwal;
use App\Models\PorprovKontingen;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Porprov XV Sulawesi Tenggara 2026: klasemen perolehan medali dan ringkasan
 * kontingen Kota Kendari. Dipakai beranda, halaman /porprov2026 dan panel
 * /admin-porprov.
 */
final class Porprov
{
  public const SLUG_KENDARI = 'kota-kendari';
  public const JADWAL_EVENT = '6–12 Desember 2026';
  public const TZ           = 'Asia/Makassar';
  public const MULAI        = '2026-12-06';
  public const SELESAI      = '2026-12-12';

  /**
   * Palet medali bersama (beranda, halaman /porprov2026, klasemen). Teks lencana gelap supaya terbaca di atas gradien
   * (kontras ±5:1); `warna` untuk bar komposisi.
   */
  public const MEDALI = [
    'emas'     => ['label' => 'Emas', 'warna' => '#E4B43F', 'gradien' => 'from-[#F8DA80] to-[#D29B1F]', 'teks' => 'text-[#5E4300]'],
    'perak'    => ['label' => 'Perak', 'warna' => '#A7B1BF', 'gradien' => 'from-[#E8ECF1] to-[#98A4B4]', 'teks' => 'text-[#33404F]'],
    'perunggu' => ['label' => 'Perunggu', 'warna' => '#C27A45', 'gradien' => 'from-[#F0B98C] to-[#B2652D]', 'teks' => 'text-[#542A0B]'],
  ];

  /**
   * Venue pertandingan per cabang olahraga untuk halaman /porprov2026: [cabor, venue], 46 cabor. Sumber: daftar panitia
   * "Venue dan Jadwal Pertandingan Porprov XV Sulawesi Tenggara Tahun 2026" (Des 2026). Diurutkan abjad supaya mudah
   * dicari; huruf kapital dan singkatan dirapikan ("LAP." jadi "Lapangan", "PENTANTLON" jadi "Pentatlon"), isi tetap.
   */
  public const VENUE = [
    ['Akuatik', 'Pantai Nambo & Gelanggang Renang Brimob'],
    ['Angkat Berat', 'Aula UPTD Balai Pelatihan Koperasi (Balatkop)'],
    ['Angkat Besi', 'Aula UPTD Balai Pelatihan Koperasi (Balatkop)'],
    ['Atletik', 'Lapangan UHO 1 & 2 / Lapangan Benu-Benua'],
    ['Balap Motor', 'Lanud / MTQ'],
    ['Berkuda', 'Lapangan Berkuda Agrowisata Cialam'],
    ['Billiard', 'Kraken Billiard'],
    ['Binaraga', 'Space The Park'],
    ['Bola Basket', 'GOR RPM'],
    ['Bola Voli', 'Bombana'],
    ['Bridge', 'Aula Diknas'],
    ['Bulu Tangkis', 'GOR Apriyani'],
    ['Catur', 'Aula BPMP Sulawesi Tenggara'],
    ['Dayung', 'SOR Muna'],
    ['E-Sport', 'K-TOZ'],
    ['Futsal', 'ASR Sport Center'],
    ['Gateball', 'Lapangan Bina Marga & SDA'],
    ['Golf', 'Kolaka'],
    ['Gulat', 'Lapangan Futsal Hotel Plaza Kubra'],
    ['Handball', 'ASR Sport Center'],
    ['Hapkido', 'Space Lippo Plaza'],
    ['Karate', 'Poltekkes'],
    ['Kempo', 'GOR Lapangan Benu-Benua'],
    ['Kick Boxing', 'Aula Dalas Polda Sultra'],
    ['Menembak', 'Lapangan Tembak Brimob'],
    ['Minifootball', 'Konawe'],
    ['MMA', 'GOR Pemuda'],
    ['Muay Thai', 'GOR Pemuda'],
    ['Panahan', 'Lapangan UHO'],
    ['Panjat Tebing', 'Kolaka'],
    ['Pencak Silat', 'Poltekkes (2 arena)'],
    ['Pentatlon (eksebisi)', 'Lanud'],
    ['Petanque', 'Taman Kota Walikota Kendari'],
    ['Sambo', 'Lapangan Futsal Hotel Plaza Kubra'],
    ['Selam', 'Pantai Nambo & Gelanggang Renang Brimob'],
    ['Sepak Bola', 'Konawe Selatan'],
    ['Sepak Takraw', 'Sport Center UHO'],
    ['Sepatu Roda', 'MTQ / Baruga'],
    ['Sepeda', 'Ruas Jalan Gerbang Wisata Toronipa'],
    ['Softball', 'Kawasan Olahraga Sultra'],
    ['Taekwondo', 'Aula Manunggal Korem'],
    ['Tarung Derajat', 'Aula Bapelkes'],
    ['Tenis Lapangan', 'Lapangan Tenis Korem'],
    ['Tenis Meja', 'Aula Bahteramas'],
    ['Tinju', 'Aula Dalas Polda Sultra'],
    ['Wushu', 'GOR Lapangan Benu-Benua'],
  ];

  /** Key di tabel pengaturan => label. */
  public const PENGATURAN = [
    'porprov_tampil_beranda' => 'Porprov: Tampil di Beranda',
    'porprov_status'         => 'Porprov: Status Klasemen',
  ];

  /**
   * Klasemen semua kontingen yang sudah diberi peringkat (1 query per request).
   *
   * @return Collection<int, array{id:int, nama:string, slug:string, emas:int, perak:int, perunggu:int, total:int, peringkat:int|null, is_kendari:bool}>
   */
  public static function klasemen(): Collection
  {
    return once(fn () => self::beriPeringkat(
      self::kontingen()->map(fn (PorprovKontingen $k) => $k->only([
        'id', 'nama', 'slug', 'emas', 'perak', 'perunggu',
      ]))
    ));
  }

  /** Ringkasan untuk beranda dan halaman kontingen. */
  public static function ringkasan(): array
  {
    return self::susunRingkasan(
      self::klasemen(),
      Pengaturan::query()
        ->whereIn('slug', array_keys(self::PENGATURAN))
        ->pluck('value', 'slug')
        ->all(),
      self::kontingen()->max('updated_at'),
    );
  }

  /** Jadwal & hasil kontingen Kendari untuk halaman /porprov2026 (urut tanggal lalu jam). */
  public static function jadwal(): array
  {
    return PorprovJadwal::query()
      ->orderBy('tanggal')
      ->orderByRaw('waktu IS NULL, waktu')
      ->get()
      ->map(fn (PorprovJadwal $j) => [
        'id'            => $j->id,
        'tanggal'       => $j->tanggal->toDateString(),
        'tanggal_label' => $j->tanggal->locale('id')->translatedFormat('l, j F Y'),
        'waktu'         => $j->waktu ? str_replace(':', '.', substr($j->waktu, 0, 5)) : null,
        'cabor'         => $j->cabor,
        'nomor'         => $j->nomor,
        'atlet'         => $j->atlet,
        'lawan'         => $j->lawan,
        'venue'         => $j->venue,
        'hasil'         => $j->hasil,
        'medali'        => $j->medali,
        'selesai'       => filled($j->hasil),
      ])
      ->all();
  }

  /** @return array<int, int|null> id kontingen => peringkat */
  public static function peringkatPerId(): array
  {
    return self::klasemen()->pluck('peringkat', 'id')->all();
  }

  /**
   * Urutkan berdasarkan emas, perak, lalu perunggu (terbanyak dulu), lalu nama.
   * Kontingen dengan perolehan sama persis berbagi peringkat (1, 2, 2, 4).
   * Selama belum ada satu medali pun, peringkat bernilai null (tampil "–").
   */
  public static function beriPeringkat(iterable $baris): Collection
  {
    $urut = collect($baris)
      ->map(fn (array $b) => [
        ...$b,
        'total' => $b['emas'] + $b['perak'] + $b['perunggu'],
      ])
      ->sortBy([
        ['emas', 'desc'],
        ['perak', 'desc'],
        ['perunggu', 'desc'],
        ['nama', 'asc'],
      ])
      ->values();

    $adaMedali  = $urut->sum('total') > 0;
    $peringkat  = 0;
    $sebelumnya = null;

    return $urut->map(function (array $b, int $i) use ($adaMedali, &$peringkat, &$sebelumnya) {
      $perolehan = [$b['emas'], $b['perak'], $b['perunggu']];

      if ($perolehan !== $sebelumnya) {
        $peringkat  = $i + 1;
        $sebelumnya = $perolehan;
      }

      return [
        ...$b,
        'peringkat'  => $adaMedali ? $peringkat : null,
        'is_kendari' => $b['slug'] === self::SLUG_KENDARI,
      ];
    });
  }

  public static function susunRingkasan(
    Collection $klasemen,
    array $pengaturan,
    DateTimeInterface|string|null $diperbarui,
  ): array {
    $akhir = ($pengaturan['porprov_status'] ?? 'sementara') === 'akhir';

    return [
      'kendari'         => $klasemen->firstWhere('slug', self::SLUG_KENDARI),
      'jumlahKontingen' => $klasemen->count(),
      'sudahDimulai'    => $klasemen->sum('total') > 0,
      'statusLabel'     => $akhir ? 'Klasemen Akhir' : 'Klasemen Sementara',
      'diperbarui'      => self::formatWaktu($diperbarui),
      'jadwalEvent'     => self::JADWAL_EVENT,
      'tampilBeranda'   => ($pengaturan['porprov_tampil_beranda'] ?? '1') === '1',
    ];
  }

  /**
   * Fase acara menurut tanggal WITA: `pra` (dengan `hariLagi`), `berlangsung` (dengan `hariKe` dari `jumlahHari`), atau
   * `selesai`.
   *
   * @return array{fase: string, hariLagi: int|null, hariKe: int|null, jumlahHari: int}
   */
  public static function fase(?DateTimeInterface $sekarang = null): array
  {
    $hari       = Carbon::parse(($sekarang ? Carbon::instance($sekarang) : now())->timezone(self::TZ)->toDateString());
    $mulai      = Carbon::parse(self::MULAI);
    $selesai    = Carbon::parse(self::SELESAI);
    $jumlahHari = (int) $mulai->diffInDays($selesai) + 1;

    return match (true) {
      $hari->lt($mulai) => ['fase' => 'pra', 'hariLagi' => (int) $hari->diffInDays($mulai), 'hariKe' => null, 'jumlahHari' => $jumlahHari],
      $hari->gt($selesai) => ['fase' => 'selesai', 'hariLagi' => null, 'hariKe' => null, 'jumlahHari' => $jumlahHari],
      default => ['fase' => 'berlangsung', 'hariLagi' => null, 'hariKe' => (int) $mulai->diffInDays($hari) + 1, 'jumlahHari' => $jumlahHari],
    };
  }

  /** Contoh: "8 Desember 2026, 19.30 WITA". */
  public static function formatWaktu(DateTimeInterface|string|null $waktu): ?string
  {
    if (blank($waktu)) {
      return null;
    }

    $waktu = $waktu instanceof DateTimeInterface ? Carbon::instance($waktu) : Carbon::parse($waktu);

    return $waktu->timezone(self::TZ)->locale('id')->translatedFormat('j F Y, H.i') . ' WITA';
  }

  /** @return Collection<int, PorprovKontingen> */
  private static function kontingen(): Collection
  {
    return once(fn () => PorprovKontingen::query()->get());
  }
}
