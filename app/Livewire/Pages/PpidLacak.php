<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithBatasPercobaan;
use App\Models\PengajuanKeberatan;
use App\Models\PermohonanInformasi;
use App\Support\Ppid;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use App\Support\Samaran;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Lacak status permohonan informasi & pengajuan keberatan cukup dengan NIK pemohon: semua pengajuan atas NIK itu tampil
 * sebagai daftar, lalu pemohon membuka satu per satu untuk melihat linimasa, tenggat, catatan, dan jawaban petugas.
 * Demi pelindungan data pribadi (UU 27/2022) nama disamarkan; alamat, no. HP, pekerjaan, email, dan foto KTP tidak pernah
 * dikirim ke browser; percobaan dibatasi per sesi & per IP.
 */
class PpidLacak extends Component
{
  use WithBatasPercobaan;

  public const BATAS_PER_MENIT = 10;
  public const MAKS_HASIL = 50;

  /** Tab hasil yang dibuka: permohonan | keberatan. */
  #[Url(except: 'permohonan')]
  public string $jenis = 'permohonan';

  public string $nik = '';

  /** null = belum mencari; selain itu ['nikAkhir', 'nama', 'permohonan' => [...], 'keberatan' => [...]] yang aman ditampilkan. */
  public ?array $hasil = null;

  public function mount(): void
  {
    if (! in_array($this->jenis, ['permohonan', 'keberatan'], true)) {
      $this->jenis = 'permohonan';
    }
  }

  public function updatedJenis(): void
  {
    if (! in_array($this->jenis, ['permohonan', 'keberatan'], true)) {
      $this->jenis = 'permohonan';
    }
  }

  public function lacak(): void
  {
    $this->nik = preg_replace('/\D/', '', $this->nik);

    $this->validate(['nik' => 'required|digits:16'], ['nik.digits' => 'NIK terdiri dari 16 angka.'], ['nik' => 'NIK']);

    if ($tunggu = $this->lewatiBatas('lacak-ppid', self::BATAS_PER_MENIT, self::BATAS_PER_MENIT * 6, 60)) {
      $this->addError('nik', "Terlalu banyak percobaan. Coba lagi dalam $tunggu detik.");
      return;
    }

    $permohonan = PermohonanInformasi::where('nomor_ktp', $this->nik)
      ->orderByDesc('tanggal_diajukan')->orderByDesc('id')->limit(self::MAKS_HASIL)->get();
    $keberatan = PengajuanKeberatan::where('nomor_ktp', $this->nik)
      ->orderByDesc('tanggal_diajukan')->orderByDesc('id')->limit(self::MAKS_HASIL)->get();
    $keberatanPerNomor = $keberatan->unique('nomor_registrasi')->keyBy('nomor_registrasi');

    $this->hasil = [
      'nikAkhir'   => substr($this->nik, -4),
      'nama'       => Ppid::samarkanNama($permohonan->first()?->nama_pemohon ?? $keberatan->first()?->nama_pemohon ?? ''),
      'permohonan' => $permohonan->map(fn ($p) => $this->ringkasPermohonan($p, $keberatanPerNomor))->all(),
      'keberatan'  => $keberatan->map(fn ($k) => $this->ringkasKeberatan($k))->all(),
    ];

    // Buka tab yang berisi bila tab aktif kosong.
    $lain = $this->jenis === 'permohonan' ? 'keberatan' : 'permohonan';
    if (! $this->hasil[$this->jenis] && $this->hasil[$lain]) {
      $this->jenis = $lain;
    }

    $this->dispatch('lacak-selesai');
  }

  private function ringkasPermohonan(PermohonanInformasi $p, Collection $keberatanPerNomor): array
  {
    $diajukan = $p->tanggal_diajukan ? Carbon::parse($p->tanggal_diajukan)->locale('id') : null;
    $status = in_array($p->status, ['Disetujui', 'Ditolak'], true) ? $p->status : 'Pending';
    $batas = $diajukan ? Ppid::tambahHariKerja($diajukan, Ppid::HARI_KERJA_BATAS) : null;
    $keberatan = $keberatanPerNomor->get($p->nomor_registrasi);

    return [
      'kunci'      => 'p' . Samaran::kode($p->id, PermohonanInformasi::class),
      'nomor'      => $p->nomor_registrasi,
      'diajukan'   => $diajukan?->translatedFormat('j F Y'),
      'tanggal'    => $diajukan?->translatedFormat('j M Y'),
      'target'     => $diajukan?->copy()->addDays(Ppid::HARI_TARGET)->translatedFormat('j F Y'),
      'batas'      => $batas?->locale('id')->translatedFormat('j F Y'),
      'status'     => $status,
      'ringkas'    => Str::limit(preg_replace('/\s+/', ' ', trim((string) $p->rincian_informasi)), 120),
      'rincian'    => (string) $p->rincian_informasi,
      'catatan'    => $status !== 'Pending' ? (string) $p->catatan : '',
      'jawaban'    => $status !== 'Pending' && $p->lampiran ? (str_starts_with($p->lampiran, 'http') ? $p->lampiran : asset('storage/' . ltrim($p->lampiran, '/'))) : null,
      'lewatBatas' => $status === 'Pending' && $batas && now()->startOfDay()->gt($batas),
      'keberatan'  => $keberatan ? ($keberatan->status === 'Selesai' ? 'Selesai' : 'Diproses') : null,
    ];
  }

  private function ringkasKeberatan(PengajuanKeberatan $k): array
  {
    $diajukan = $k->tanggal_diajukan ? Carbon::parse($k->tanggal_diajukan)->locale('id') : null;
    $status = $k->status === 'Selesai' ? 'Selesai' : 'Pending';

    return [
      'kunci'    => 'k' . Samaran::kode($k->id, PengajuanKeberatan::class),
      'nomor'    => $k->nomor_registrasi,
      'diajukan' => $diajukan?->translatedFormat('j F Y'),
      'tanggal'  => $diajukan?->translatedFormat('j M Y'),
      'status'   => $status,
      'ringkas'  => (string) $k->alasan,
      'alasan'   => (string) $k->alasan,
      'catatan'  => $status === 'Selesai' ? (string) $k->catatan : '',
    ];
  }

  public function render()
  {
    return view('livewire.pages.ppid-lacak')
      ->title('Lacak Status Permohonan · PPID Kota Kendari')
      ->layoutData(['description' => 'Lacak status permohonan informasi publik dan pengajuan keberatan di PPID Pemerintah Kota Kendari dengan NIK pemohon.']);
  }
}
