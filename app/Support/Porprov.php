<?php

namespace App\Support;

use App\Models\Pengaturan;
use App\Models\PorprovJadwal;
use App\Models\PorprovKontingen;
use App\Models\PorprovMedaliCabor;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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

  /**
   * Key di tabel pengaturan => label. `porprov_tampil_kontingen_lain` (Des 2026): rekap kab/kota lain sering terlambat,
   * jadi admin bisa menyembunyikannya dari web; yang tampil tinggal Kota Kendari (lihat untukWeb()). Barisnya baru ada
   * setelah pengaturan pertama kali disimpan; selama belum ada, dianggap tampil.
   */
  public const PENGATURAN = [
    'porprov_tampil_beranda'        => 'Porprov: Tampil di Beranda',
    'porprov_status'                => 'Porprov: Status Klasemen',
    'porprov_tampil_kontingen_lain' => 'Porprov: Tampil Kab/Kota Selain Kendari',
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

  /** Ringkasan seluruh kontingen untuk panel admin (peringkat Kendari selalu dihitung dari semua kab/kota). */
  public static function ringkasan(): array
  {
    return self::susunRingkasan(self::klasemen(), self::pengaturan(), self::kontingen()->max('updated_at'));
  }

  /**
   * Ringkasan + klasemen untuk web (beranda dan /porprov2026). Bila admin menyembunyikan kab/kota lain, yang ikut hanya
   * Kota Kendari: klasemen satu baris tanpa peringkat (peringkat bergantung angka kab/kota lain), waktu "diperbarui"
   * milik Kendari sendiri, dan statusnya disebut "Perolehan" karena klasemennya tidak tampil.
   *
   * @return array{klasemen: Collection, tampilKontingenLain: bool, ...}
   */
  public static function untukWeb(): array
  {
    $pengaturan = self::pengaturan();
    $kontingen = self::kontingen();
    $klasemen = self::klasemen();

    if (($pengaturan['porprov_tampil_kontingen_lain'] ?? '1') === '1') {
      return [...self::susunRingkasan($klasemen, $pengaturan, $kontingen->max('updated_at')), 'klasemen' => $klasemen];
    }

    $klasemen = $klasemen->where('is_kendari', true)->map(fn (array $b) => [...$b, 'peringkat' => null])->values();
    $ringkasan = self::susunRingkasan($klasemen, $pengaturan, $kontingen->where('slug', self::SLUG_KENDARI)->max('updated_at'));

    return [...$ringkasan, 'statusLabel' => str_replace('Klasemen', 'Perolehan', $ringkasan['statusLabel']), 'klasemen' => $klasemen];
  }

  /**
   * Rincian medali Kota Kendari per cabor untuk jendela detail di klasemen: hanya cabor yang sudah meraih medali,
   * urut emas, perak, perunggu (terbanyak dulu), lalu urutan rekap. `hasil` = pertandingan cabor itu di Jadwal & hasil
   * yang sudah ada hasilnya (tampil saat baris cabor diklik), lihat hasilPerCabor().
   *
   * @return Collection<int, array{cabor:string, emas:int, perak:int, perunggu:int, total:int, hasil:Collection}>
   */
  public static function caborKendari(): Collection
  {
    $semua = PorprovMedaliCabor::query()
      ->orderByDesc('emas')->orderByDesc('perak')->orderByDesc('perunggu')->orderBy('urutan')
      ->get();
    $hasil = self::hasilPerCabor($semua->pluck('cabor')->all());

    return $semua
      ->filter(fn (PorprovMedaliCabor $c) => $c->emas + $c->perak + $c->perunggu > 0)
      ->values()
      ->map(fn (PorprovMedaliCabor $c) => [
        ...$c->only(['cabor', 'emas', 'perak', 'perunggu']),
        'total' => $c->emas + $c->perak + $c->perunggu,
        'hasil' => $hasil->get($c->cabor, collect()),
      ]);
  }

  /**
   * Pertandingan Kendari yang sudah ada hasilnya (teks hasil atau medali), dikelompokkan per cabor rekap medali.
   * Rekap medali dan Jadwal & hasil tidak terhubung di database, dan nama cabor di jadwal diketik bebas ("Tinju
   * (Boxing)" untuk "Tinju"), jadi tiap nama cabor jadwal dicocokkan ke cabor rekap yang paling mirip (cocokkanCabor).
   * Urut: peraih medali dulu (emas, perak, perunggu), lalu tanggal terbaru.
   *
   * @param  list<string>  $daftarCabor  nama cabor rekap medali
   * @return Collection<string, Collection<int, array{tanggal:string, waktu:?string, nomor:?string, peserta:string, lawan:?string, hasil:?string, medali:?string, kelompok:?string}>>
   */
  public static function hasilPerCabor(array $daftarCabor): Collection
  {
    $urutMedali = array_flip(array_keys(self::MEDALI));
    $padanan = [];

    return PorprovJadwal::query()
      ->where(fn ($q) => $q->where(fn ($q) => $q->whereNotNull('hasil')->where('hasil', '!=', ''))->orWhereNotNull('medali'))
      ->orderByDesc('tanggal')
      ->orderByRaw('waktu IS NULL, waktu')
      ->get()
      ->groupBy(function (PorprovJadwal $j) use (&$padanan, $daftarCabor) {
        return $padanan[$j->cabor] ??= self::cocokkanCabor($j->cabor, $daftarCabor) ?? '';
      })
      ->forget('')
      ->map(fn (Collection $baris) => $baris
        ->sortBy(fn (PorprovJadwal $j) => $urutMedali[$j->medali] ?? count($urutMedali), SORT_NUMERIC)
        ->values()
        ->map(fn (PorprovJadwal $j) => [
          'tanggal'  => $j->tanggal->locale('id')->translatedFormat('D, j M'),
          'waktu'    => $j->waktu ? str_replace(':', '.', substr($j->waktu, 0, 5)) : null,
          'nomor'    => $j->nomor,
          'peserta'  => self::singkatPeserta($j->atlet),
          'lawan'    => $j->lawan,
          'hasil'    => filled($j->hasil) ? $j->hasil : null,
          'medali'   => $j->medali,
          'kelompok' => self::jenisHasil($j->hasil),
        ]));
  }

  /**
   * Nama lain cabor rekap medali yang mungkin diketik di jadwal (nama Inggris, singkatan, ejaan lain).
   * Ejaan yang hanya beda spasi/tanda baca ("Muaythai", "Bulutangkis", "Minifootball") tidak perlu didaftar.
   */
  private const ALIAS_CABOR = [
    'Tinju'                => ['Boxing'],
    'IBCA-MMA'             => ['MMA', 'Mixed Martial Arts'],
    'Akuatik'              => ['Renang', 'Polo Air', 'Loncat Indah'],
    'Bulu Tangkis'         => ['Badminton'],
    'Bola Voli'            => ['Voli', 'Volly', 'Voly', 'Volley'],
    'Bola Basket'          => ['Basket'],
    'Bola Tangan'          => ['Handball'],
    'Sepak Bola'           => ['Football', 'Soccer'],
    'Mini Football'        => ['Mini Soccer'],
    'Tenis Lapangan'       => ['Tenis', 'Tennis'],
    'Tenis Meja'           => ['Pingpong', 'Table Tennis'],
    'Balap Sepeda'         => ['Sepeda', 'Cycling'],
    'Balap Motor'          => ['Motor', 'Road Race', 'Motocross'],
    'Angkat Besi'          => ['Weightlifting'],
    'Angkat Berat'         => ['Powerlifting'],
    'Panjat Tebing'        => ['Climbing'],
    'E-Sport'              => ['Esports'],
    'Billiard'             => ['Biliar', 'Bilyar'],
    'Binaraga'             => ['Bodybuilding'],
    'Petanque'             => ['Pentaque'],
    'Pentatlon (eksebisi)' => ['Pentathlon'],
    'Tarung Derajat'       => ['Tarung Drajat'],
    'Sepak Takraw'         => ['Takraw'],
    'Dayung'               => ['Rowing', 'Kano', 'Canoe', 'Perahu Naga'],
    'Menembak'             => ['Shooting'],
    'Panahan'              => ['Archery'],
    'Catur'                => ['Chess'],
    'Gulat'                => ['Wrestling'],
    'Atletik'              => ['Athletics'],
  ];

  /**
   * Cabor rekap yang paling cocok dengan nama cabor yang diketik di jadwal; null bila tidak ada yang mirip.
   * Nama dibandingkan tanpa spasi/tanda baca/huruf besar. Nilai: sama persis (dengan nama atau aliasnya) 100; salah
   * ketik kecil 85; satu nama termuat di nama lain ("Karate Kumite" memuat "Karate") 50–90 menurut porsi yang cocok,
   * sehingga "Kick Boxing" tetap ke Kick Boxing (bukan Tinju lewat alias Boxing) dan "Tenis Meja" tidak ke Tenis
   * Lapangan. Isi dalam kurung pada nama jadwal ikut dicoba sendiri: "Tinju (Boxing)" -> tinjuboxing, tinju, boxing.
   *
   * @param  iterable<string>  $daftarCabor
   */
  public static function cocokkanCabor(string $caborJadwal, iterable $daftarCabor): ?string
  {
    $padat = fn (string $teks): string => preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii($teks)));
    $tanpaKurung = preg_replace('/\([^)]*\)/', ' ', $caborJadwal);
    preg_match_all('/\(([^)]*)\)/', $caborJadwal, $dalamKurung);
    $bentuk = array_filter(array_unique(array_map($padat, [$caborJadwal, $tanpaKurung, ...$dalamKurung[1]])));

    $terbaik = null;
    $nilaiTerbaik = 0;

    foreach ($daftarCabor as $cabor) {
      $kunci = array_filter(array_map($padat, [preg_replace('/\([^)]*\)/', ' ', $cabor), ...(self::ALIAS_CABOR[$cabor] ?? [])]));

      foreach ($bentuk as $b) {
        foreach ($kunci as $k) {
          [$pendek, $panjang] = strlen($b) <= strlen($k) ? [$b, $k] : [$k, $b];
          $nilai = match (true) {
            $b === $k => 100,
            strlen($pendek) >= 6 && levenshtein($b, $k) <= (strlen($pendek) >= 10 ? 2 : 1) => 85,
            strlen($pendek) >= 3 && str_contains($panjang, $pendek) => 50 + (int) round(40 * strlen($pendek) / strlen($panjang)),
            default => 0,
          };

          if ($nilai > $nilaiTerbaik) {
            [$terbaik, $nilaiTerbaik] = [$cabor, $nilai];
          }
        }
      }
    }

    return $nilaiTerbaik >= 55 ? $terbaik : null;
  }

  /**
   * Venue cabor menurut daftar panitia (VENUE), pengisi venue pertandingan yang belum diisi di Jadwal & hasil. Nama
   * cabor jadwal diketik bebas, jadi dicocokkan seperti rekap medali (cocokkanCabor); bila tidak langsung cocok, dicoba
   * lewat nama lain cabor itu (ALIAS_CABOR), mis. "Bola Tangan" -> "Handball". Null bila cabornya tidak dikenali.
   */
  public static function venueCabor(string $cabor): ?string
  {
    $venue = array_column(self::VENUE, 1, 0);
    $cocok = self::cocokkanCabor($cabor, array_keys($venue));

    if (! $cocok && ($baku = self::cocokkanCabor($cabor, array_keys(self::ALIAS_CABOR)))) {
      foreach ([$baku, ...self::ALIAS_CABOR[$baku]] as $namaLain) {
        if ($cocok = self::cocokkanCabor($namaLain, array_keys($venue))) {
          break;
        }
      }
    }

    return $cocok ? $venue[$cocok] : null;
  }

  /**
   * Peraih medali Kota Kendari terbaru dari Jadwal & hasil (pertandingan yang medalinya sudah diisi), terbaru dulu,
   * untuk kartu Kota Kendari di beranda dan /porprov2026. Jadwal tidak terhubung dengan rekap medali, jadi daftar ini
   * bukan sumber angka medali.
   *
   * @return Collection<int, array{peserta:string, cabor:string, nomor:?string, medali:string, tanggal:string}>
   */
  public static function medaliTerbaru(int $batas = 12): Collection
  {
    return PorprovJadwal::query()
      ->whereIn('medali', array_keys(self::MEDALI))
      ->orderByDesc('tanggal')->orderByDesc('waktu')->orderByDesc('id')
      ->limit($batas)
      ->get()
      ->map(fn (PorprovJadwal $j) => [
        'peserta' => self::singkatPeserta($j->atlet),
        'cabor'   => $j->cabor,
        'nomor'   => $j->nomor,
        'medali'  => $j->medali,
        'tanggal' => $j->tanggal->locale('id')->translatedFormat('j M'),
      ]);
  }

  /** "Tim Bola Voli Putri Kota Kendari" -> "Tim Bola Voli Putri" (halaman Porprov sudah tentang kontingen Kendari). */
  public static function singkatPeserta(string $atlet): string
  {
    return str_starts_with($atlet, 'Tim ') ? preg_replace('/\s+Kota Kendari$/u', '', $atlet) : $atlet;
  }

  /** menang | kalah | imbang | null, dari awal teks hasil ("Menang 3-0", "Kalah 8-12", "Imbang 1-1"). */
  public static function jenisHasil(?string $hasil): ?string
  {
    $awal = mb_strtolower(strtok(trim((string) $hasil), ' ') ?: '');

    return match ($awal) {
      'menang' => 'menang',
      'kalah' => 'kalah',
      'imbang', 'seri' => 'imbang',
      default => null,
    };
  }

  /**
   * Medali Kota Kendari di klasemen = jumlah medali per cabor. Dipanggil setiap per cabor disimpan; updated_at selalu
   * diperbarui (jadi waktu "Diperbarui" di web), walau jumlahnya tetap.
   */
  public static function sinkronkanKendari(): void
  {
    $jumlah = PorprovMedaliCabor::query()
      ->selectRaw('COALESCE(SUM(emas), 0) emas, COALESCE(SUM(perak), 0) perak, COALESCE(SUM(perunggu), 0) perunggu')
      ->first();

    PorprovKontingen::where('slug', self::SLUG_KENDARI)->update([
      'emas' => (int) $jumlah->emas,
      'perak' => (int) $jumlah->perak,
      'perunggu' => (int) $jumlah->perunggu,
      'updated_at' => now(),
    ]);
  }

  /** Jadwal & hasil kontingen Kendari untuk halaman /porprov2026: tanggal terbaru dulu, dalam sehari urut jam. */
  public static function jadwal(): array
  {
    return PorprovJadwal::query()
      ->orderByDesc('tanggal')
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
      'kendari'             => $klasemen->firstWhere('slug', self::SLUG_KENDARI),
      'jumlahKontingen'     => $klasemen->count(),
      'sudahDimulai'        => $klasemen->sum('total') > 0,
      'statusLabel'         => $akhir ? 'Klasemen Akhir' : 'Klasemen Sementara',
      'diperbarui'          => self::formatWaktu($diperbarui),
      'jadwalEvent'         => self::JADWAL_EVENT,
      'tampilBeranda'       => ($pengaturan['porprov_tampil_beranda'] ?? '1') === '1',
      'tampilKontingenLain' => ($pengaturan['porprov_tampil_kontingen_lain'] ?? '1') === '1',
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

  /** @return array<string, string> slug pengaturan Porprov => nilai */
  private static function pengaturan(): array
  {
    return Pengaturan::query()->whereIn('slug', array_keys(self::PENGATURAN))->pluck('value', 'slug')->all();
  }

  /** @return Collection<int, PorprovKontingen> */
  private static function kontingen(): Collection
  {
    return once(fn () => PorprovKontingen::query()->get());
  }
}
