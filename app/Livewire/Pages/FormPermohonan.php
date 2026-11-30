<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\WithBatasPercobaan;
use App\Livewire\Concerns\WithCaptcha;
use App\Models\PermohonanInformasi;
use App\Support\BatasUnggah;
use App\Support\KompresGambar;
use App\Support\NamaBerkas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Form permohonan informasi publik (pengganti POST /ppid/form-permohonan). */
class FormPermohonan extends Component
{
  use WithBatasPercobaan, WithCaptcha, WithFileUploads;

  public const CARA_MEMPEROLEH = ['Melihat', 'Membaca', 'Mendengarkan', 'Mencatat'];
  public const SALINAN         = ['Hardcopy', 'Softcopy'];
  public const CARA_SALINAN    = ['Mengambil Langsung', 'Kurir', 'POS', 'Fax', 'Email', 'WhatsApp'];

  /** Batas kirim per sesi per 10 menit (per IP: 6x lipat). */
  public const BATAS_KIRIM = 5;

  public string $nama_pemohon = '';
  public string $nomor_ktp = '';
  public $foto_ktp = null;
  public string $nomor_pengesahan = '';
  public string $alamat = '';
  public string $pekerjaan = '';
  public string $no_hp = '';
  public string $email = '';
  public string $rincian_informasi = '';
  public string $tujuan_permohonan = '';
  public string $cara_memperoleh_informasi = '';
  public string $mendapatkan_salinan = '';
  public string $cara_mendapatkan_salinan = '';

  /** Nomor registrasi permohonan yang baru saja terkirim (untuk pesan sukses). */
  public ?string $terkirim = null;

  /** Dinaikkan setelah kirim agar input file dirender ulang (kosong). */
  public int $iterasiUnggah = 0;

  public function mount(): void
  {
    $this->muatUlangCaptcha();
  }

  protected function rules(): array
  {
    return [
      'nama_pemohon'              => 'required|string|max:255',
      'nomor_ktp'                 => 'required|string|min:16|max:16',
      'foto_ktp'                  => 'required|image|mimes:jpg,jpeg,png|max:' . BatasUnggah::gambarKb(),
      'nomor_pengesahan'          => 'nullable|string|max:100',
      'alamat'                    => 'required|string',
      'pekerjaan'                 => 'required|string|max:100',
      'no_hp'                     => 'required|string|max:20',
      'email'                     => 'required|email|max:100',
      'rincian_informasi'         => 'required|string',
      'tujuan_permohonan'         => 'required|string',
      'cara_memperoleh_informasi' => 'required|in:' . implode(',', self::CARA_MEMPEROLEH),
      'mendapatkan_salinan'       => 'required|in:' . implode(',', self::SALINAN),
      'cara_mendapatkan_salinan'  => 'required|in:' . implode(',', self::CARA_SALINAN),
      'captcha'                   => 'required|string',
    ];
  }

  protected function validationAttributes(): array
  {
    return [
      'nama_pemohon'              => 'nama pemohon',
      'nomor_ktp'                 => 'nomor KTP',
      'foto_ktp'                  => 'foto KTP',
      'nomor_pengesahan'          => 'nomor pengesahan',
      'no_hp'                     => 'no. HP',
      'rincian_informasi'         => 'rincian informasi',
      'tujuan_permohonan'         => 'tujuan permohonan',
      'cara_memperoleh_informasi' => 'cara memperoleh informasi',
      'mendapatkan_salinan'       => 'salinan informasi',
      'cara_mendapatkan_salinan'  => 'cara mendapatkan salinan',
      'captcha'                   => 'kode',
    ];
  }

  public function kirim(): void
  {
    $this->terkirim = null;
    $data = $this->validate();

    if ($tunggu = $this->lewatiBatas('ppid-permohonan', self::BATAS_KIRIM, self::BATAS_KIRIM * 6, 600)) {
      $this->addError('captcha', 'Terlalu banyak pengiriman. Coba lagi dalam ' . ceil($tunggu / 60) . ' menit.');
      return;
    }

    if (! $this->captchaCocok()) {
      $this->addError('captcha', 'Kode salah, silakan coba lagi.');
      return;
    }

    unset($data['captcha']);
    // Foto KTP disimpan sebagai WebP terkompres (KompresGambar); bila tidak bisa, berkas aslinya.
    // Nama acak penuh (bukan nama asli): folder foto-ktp ada di disk publik, URL-nya tidak boleh bisa ditebak.
    $data['foto_ktp'] = KompresGambar::simpanWebp($this->foto_ktp, Storage::disk('public'), 'foto-ktp', nama: NamaBerkas::acak('webp'))
      ?? $this->foto_ktp->store('foto-ktp', 'public');

    $this->terkirim = DB::transaction(function () use ($data) {
      // Nomor berikutnya di tahun berjalan, format PPID-2025001 (logika sama dengan sebelumnya;
      // dikunci agar dua pengiriman bersamaan tidak mendapat nomor yang sama).
      $tahun = now()->format('Y');
      $akhir = PermohonanInformasi::whereYear('tanggal_diajukan', $tahun)->orderByDesc('id')->lockForUpdate()->first();
      $berikut = ($akhir && preg_match('/PPID-' . $tahun . '(\d+)/', $akhir->nomor_registrasi, $m)) ? (int) $m[1] + 1 : 1;

      $data['nomor_registrasi'] = "PPID-{$tahun}" . str_pad($berikut, 3, '0', STR_PAD_LEFT);
      $data['tanggal_diajukan'] = now();
      $data['nomor_pengesahan'] = $data['nomor_pengesahan'] ?: null;

      return PermohonanInformasi::create($data)->nomor_registrasi;
    });

    $this->resetExcept('terkirim', 'iterasiUnggah', 'versiCaptcha');
    $this->iterasiUnggah++;
    $this->resetValidation();
    $this->js("window.scrollTo({ top: 0, behavior: 'smooth' })");
  }

  public function render()
  {
    return view('livewire.pages.form-permohonan', ['gambarCaptcha' => $this->gambarCaptcha()])
      ->title('Form Permohonan Informasi Publik')
      ->layoutData(['description' => 'Ajukan permohonan informasi publik kepada PPID Pemerintah Kota Kendari']);
  }
}
