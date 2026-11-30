<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithBatasPercobaan;
use App\Livewire\Concerns\WithCaptcha;
use App\Models\PengajuanKeberatan;
use App\Models\PermohonanInformasi;
use App\Support\Ppid;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Form pengajuan keberatan berbasis NIK:
 * 1) pemohon memasukkan NIK → semua permohonannya tampil (ringkas, nama tersamar),
 * 2) pemohon memilih satu permohonan → isian keberatan tampil & bisa dikirim (kecuali keberatannya sudah selesai).
 * Daftar & pilihan dikunci di server (NIK terverifikasi, Locked) dan diperiksa ulang saat mengirim. Alamat, no. HP, dan
 * pekerjaan tidak diisi otomatis dari data permohonan; nama pemohon diambil di server saat menyimpan.
 */
class FormKeberatan extends Component
{
  use WithBatasPercobaan, WithCaptcha;

  public const ALASAN = [
    'Permohonan informasi ditolak',
    'Informasi berkala tidak disediakan',
    'Permintaan informasi tidak ditanggapi',
    'Permintaan informasi ditanggapi tidak sebagaimana yang diminta',
    'Permintaan informasi tidak dipenuhi',
    'Biaya yang dikenakan tidak wajar',
    'Informasi disampaikan melebihi jangka waktu yang ditentukan',
  ];

  public const BATAS_CEK_PER_MENIT = 10;
  public const BATAS_KIRIM = 5;
  public const MAKS_PERMOHONAN = 50;

  public string $nik = '';

  /** Nomor registrasi permohonan yang dipilih pemohon dari daftar. */
  public string $pilihan = '';

  public string $tujuan_penggunaan = '';
  public string $alamat_pemohon = '';
  public string $pekerjaan = '';
  public string $no_hp_pemohon = '';
  public string $kasus_posisi = '';
  public string $nama_kuasa_pemohon = '';
  public string $alamat_kuasa_pemohon = '';
  public string $no_hp_kuasa_pemohon = '';
  public string $alasan = '';

  /** Nomor dari tautan "Ajukan keberatan" (?no_registrasi=), dipilih otomatis bila ada di daftar NIK. */
  #[Locked]
  public string $nomorAwal = '';

  /** NIK yang daftarnya sedang ditampilkan; hanya permohonan atas NIK ini yang bisa dipilih. */
  #[Locked]
  public string $nikTerverifikasi = '';

  /** Ringkasan permohonan atas NIK (aman ditampilkan). */
  #[Locked]
  public array $daftar = [];

  /** Nama pemohon tersamar (dari permohonan terbaru). */
  #[Locked]
  public string $namaSamar = '';

  /** Nomor registrasi yang lolos pemilihan; hanya nomor ini yang boleh dikirim. */
  #[Locked]
  public string $nomorTerverifikasi = '';

  public bool $terkirim = false;

  /** Nomor registrasi yang keberatannya baru saja terkirim (untuk pesan sukses). */
  public string $nomorTerkirim = '';

  public function mount(): void
  {
    $this->nomorAwal = strtoupper(substr(trim((string) request()->query('no_registrasi', '')), 0, 30));
    $this->muatUlangCaptcha();
  }

  public function cariPermohonan(): void
  {
    $this->terkirim = false;
    $this->nik = preg_replace('/\D/', '', $this->nik);
    $this->validate(['nik' => 'required|digits:16'], ['nik.digits' => 'NIK terdiri dari 16 angka.'], ['nik' => 'NIK']);

    if ($tunggu = $this->lewatiBatas('cek-ppid', self::BATAS_CEK_PER_MENIT, self::BATAS_CEK_PER_MENIT * 6, 60)) {
      $this->addError('nik', "Terlalu banyak percobaan. Coba lagi dalam $tunggu detik.");
      return;
    }

    $permohonan = PermohonanInformasi::where('nomor_ktp', $this->nik)
      ->orderByDesc('tanggal_diajukan')->orderByDesc('id')->limit(self::MAKS_PERMOHONAN)->get();
    $keberatan = PengajuanKeberatan::whereIn('nomor_registrasi', $permohonan->pluck('nomor_registrasi'))
      ->get()->groupBy('nomor_registrasi')
      ->map(fn ($k) => $k->contains('status', 'Selesai') ? 'Selesai' : 'Diproses');

    $this->nikTerverifikasi = $this->nik;
    $this->namaSamar = Ppid::samarkanNama($permohonan->first()?->nama_pemohon ?? '');
    $this->daftar = $permohonan->map(function (PermohonanInformasi $p) use ($keberatan) {
      $status = in_array($p->status, ['Disetujui', 'Ditolak'], true) ? $p->status : 'Pending';

      return [
        'nomor'     => $p->nomor_registrasi,
        'tanggal'   => $p->tanggal_diajukan ? Carbon::parse($p->tanggal_diajukan)->locale('id')->translatedFormat('j F Y') : '',
        'status'    => $status,
        'ringkas'   => Str::limit(preg_replace('/\s+/', ' ', trim((string) $p->rincian_informasi)), 110),
        'keberatan' => $keberatan->get($p->nomor_registrasi),
      ];
    })->all();

    $this->batalkanPilihan();
    // Datang dari tautan "Ajukan keberatan": pilih nomornya bila memang milik NIK ini.
    if ($this->nomorAwal !== '' && collect($this->daftar)->contains(fn ($d) => $d['nomor'] === $this->nomorAwal && $d['keberatan'] !== 'Selesai')) {
      $this->pilihan = $this->nomorAwal;
      $this->updatedPilihan();
    }
  }

  /** Pemohon memilih permohonan dari daftar: hanya nomor di daftar NIK terverifikasi yang keberatannya belum selesai. */
  public function updatedPilihan(): void
  {
    $item = collect($this->daftar)->firstWhere('nomor', $this->pilihan);
    if (! $item || $item['keberatan'] === 'Selesai') {
      $this->batalkanPilihan();
      return;
    }

    $this->nomorTerverifikasi = $item['nomor'];
    if ($this->tujuan_penggunaan === '') {
      $this->tujuan_penggunaan = (string) PermohonanInformasi::where('nomor_registrasi', $item['nomor'])->where('nomor_ktp', $this->nikTerverifikasi)->value('tujuan_permohonan');
    }
  }

  /** Tombol "Ganti NIK": kosongkan daftar & isian. */
  public function ulang(): void
  {
    $this->resetExcept('versiCaptcha', 'nomorAwal');
    $this->resetValidation();
  }

  private function batalkanPilihan(): void
  {
    $this->reset('pilihan', 'nomorTerverifikasi');
  }

  public function kirim(): void
  {
    // Kunci sisi server: isian hanya bisa dikirim untuk nomor yang lolos pengecekan.
    if ($this->nomorTerverifikasi === '' || $this->nikTerverifikasi === '') {
      $this->addError('pilihan', 'Pilih permohonan yang diajukan keberatan terlebih dahulu.');
      return;
    }

    $data = $this->validate([
      'tujuan_penggunaan'    => 'required|string',
      'alamat_pemohon'       => 'required|string',
      'pekerjaan'            => 'required|string|max:150',
      'no_hp_pemohon'        => 'required|string|max:20',
      'kasus_posisi'         => 'required|string',
      'nama_kuasa_pemohon'   => 'nullable|string|max:255',
      'alamat_kuasa_pemohon' => 'nullable|string',
      'no_hp_kuasa_pemohon'  => 'nullable|string|max:20',
      'alasan'               => 'required|in:' . implode(',', self::ALASAN),
      'captcha'              => 'required|string',
    ], [], [
      'tujuan_penggunaan'    => 'tujuan penggunaan informasi',
      'alamat_pemohon'       => 'alamat',
      'no_hp_pemohon'        => 'no. telp/HP',
      'kasus_posisi'         => 'kasus posisi',
      'nama_kuasa_pemohon'   => 'nama kuasa pemohon',
      'alamat_kuasa_pemohon' => 'alamat kuasa pemohon',
      'no_hp_kuasa_pemohon'  => 'no. telp/HP kuasa pemohon',
      'alasan'               => 'alasan pengajuan keberatan',
      'captcha'              => 'kode',
    ]);

    if ($tunggu = $this->lewatiBatas('ppid-keberatan', self::BATAS_KIRIM, self::BATAS_KIRIM * 6, 600)) {
      $this->addError('captcha', 'Terlalu banyak pengiriman. Coba lagi dalam ' . ceil($tunggu / 60) . ' menit.');
      return;
    }

    if (! $this->captchaCocok()) {
      $this->addError('captcha', 'Kode salah, silakan coba lagi.');
      return;
    }

    // Periksa ulang: permohonan bisa saja dihapus / keberatan selesai sejak dicek.
    $permohonan = PermohonanInformasi::where('nomor_registrasi', $this->nomorTerverifikasi)->where('nomor_ktp', $this->nikTerverifikasi)->first();
    $selesai = PengajuanKeberatan::where('nomor_registrasi', $this->nomorTerverifikasi)->where('status', 'Selesai')->exists();
    if (! $permohonan || $selesai) {
      $this->batalkanPilihan();
      $this->addError('pilihan', 'Permohonan ini tidak dapat diajukan keberatan lagi. Pilih permohonan lain atau cari ulang dengan NIK Anda.');
      return;
    }

    unset($data['captcha']);
    foreach (['nama_kuasa_pemohon', 'alamat_kuasa_pemohon', 'no_hp_kuasa_pemohon'] as $opsional) {
      $data[$opsional] = $data[$opsional] ?: null;
    }

    PengajuanKeberatan::updateOrCreate(
      ['nomor_registrasi' => $this->nomorTerverifikasi],
      $data + ['nama_pemohon' => $permohonan->nama_pemohon, 'nomor_ktp' => $permohonan->nomor_ktp, 'tanggal_diajukan' => now()],
    );

    $nomor = $this->nomorTerverifikasi;
    $this->resetExcept('versiCaptcha');
    $this->resetValidation();
    $this->terkirim = true;
    $this->nomorTerkirim = $nomor;
    $this->js("window.scrollTo({ top: 0, behavior: 'smooth' })");
  }

  public function render()
  {
    return view('livewire.pages.form-keberatan', [
      'gambarCaptcha' => $this->gambarCaptcha(),
      'dipilih'       => collect($this->daftar)->firstWhere('nomor', $this->nomorTerverifikasi),
    ])->title('Form Pengajuan Keberatan')
      ->layoutData(['description' => 'Ajukan keberatan atas tanggapan permohonan informasi publik PPID Pemerintah Kota Kendari']);
  }
}
